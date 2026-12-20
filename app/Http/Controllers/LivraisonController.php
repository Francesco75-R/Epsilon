<?php

namespace App\Http\Controllers;

use App\Models\Litige;
use App\Models\SousCommande;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LivraisonController extends Controller
{
    /**
     * Affiche l'interface mobile dédiée au livreur (saisie du code à 6 chiffres + scanner QR).
     */
    public function show(Request $request, string $delivery_token)
    {
        $justConfirmed = session('livraison_just_confirmed');

        $sousCommande = SousCommande::with(['commande.client', 'vendeur', 'items.annonce', 'litiges'])
            ->where('delivery_token', $delivery_token)
            ->nonLegacy()
            ->first();

        return view('livraison.valider', [
            'sousCommande' => $sousCommande,
            'deliveryToken' => $delivery_token,
            'justConfirmed' => $justConfirmed,
        ]);
    }

    /**
     * Valide le code de livraison à 6 chiffres (comparaison constant-time) :
     * - Libère les fonds du séquestre vers le solde disponible vendeur via LedgerService
     * - Invalide immédiatement delivery_token pour empêcher toute soumission ultérieure
     * - Verrouille automatiquement la sous-commande en litige après 5 tentatives erronées
     */
    public function validateCode(Request $request, string $delivery_token)
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'regex:/^\d{6}$/'],
        ]);
        if ($validator->fails()) {
            throw (ValidationException::withMessages([
                'code' => $validator->errors()->has('code')
                    ? ($request->input('code') === null || $request->input('code') === ''
                        ? __('Saisissez les 6 chiffres du code, ou scannez le QR Code du client.')
                        : __('Le code doit contenir exactement 6 chiffres.'))
                    : __('Saisissez les 6 chiffres du code, ou scannez le QR Code du client.')
            ]))->redirectTo(route('livraison.show', ['delivery_token' => $delivery_token]));
        }
        $validated = $validator->validated();

        $submittedCode = trim((string) $validated['code']);
        $maxAttempts = max(1, (int) config('epsilon.max_tentatives_code', 5));

        $outcome = DB::transaction(function () use ($delivery_token, $submittedCode, $maxAttempts) {
            /** @var SousCommande|null $sc */
            $sc = SousCommande::with(['commande.client', 'vendeur'])
                ->where('delivery_token', $delivery_token)
                ->nonLegacy()
                ->lockForUpdate()
                ->first();

            if (!$sc || empty($sc->delivery_code)) {
                return [
                    'status' => 'invalid_token',
                    'message' => __('Ce lien de livraison est invalide, expiré ou a déjà été utilisé.'),
                ];
            }

            if (!in_array($sc->statut, ['en_preparation', 'en_livraison'], true)) {
                return [
                    'status' => 'not_validatable',
                    'message' => __('Cette livraison ne peut plus être validée (statut actuel : :statut).', ['statut' => $sc->statut]),
                ];
            }

            if (hash_equals((string) $sc->delivery_code, $submittedCode)) {
                $sc->statut = 'livree';
                $sc->livree_at = now();
                $sc->delivery_token = null;
                $sc->save();

                LedgerService::enregistrerLivraisonConfirmee($sc);

                return [
                    'status' => 'confirmed',
                    'payload' => [
                        'reference' => $sc->commande?->reference,
                        'buyer_masked' => $sc->maskedBuyerName(),
                        'montant_vendeur' => (int) $sc->montant_vendeur,
                        'vendeur_nom' => $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : 'Vendeur TogoTroc',
                    ],
                ];
            }

            // Code erroné : incrémentation et mise en litige automatique au bout de 5 échecs
            $sc->tentatives_code = (int) $sc->tentatives_code + 1;

            if ($sc->tentatives_code >= $maxAttempts) {
                $sc->statut = 'litige';
                $sc->delivery_token = null;
                $sc->save();

                $litige = Litige::create([
                    'sous_commande_id' => $sc->id,
                    'ouvert_par_user_id' => $sc->commande?->client_id,
                    'ouvert_par' => 'systeme',
                    'motif' => __("Blocage automatique : :max tentatives de code erronées par le livreur.", ['max' => $maxAttempts]),
                    'statut' => 'ouvert',
                ]);

                LedgerService::enregistrerLitigeOuvert($sc, $litige);

                return [
                    'status' => 'locked_dispute',
                    'message' => __('Code incorrect. Nombre maximal de :max tentatives atteint : la sous-commande a été verrouillée en litige et ce lien est désormais désactivé.', ['max' => $maxAttempts]),
                ];
            }

            $sc->save();
            $remaining = $maxAttempts - (int) $sc->tentatives_code;

            return [
                'status' => 'wrong_code',
                'message' => __('Code à 6 chiffres incorrect. Il reste :rem tentative(s) avant mise en litige automatique.', ['rem' => $remaining]),
            ];
        });

        if ($outcome['status'] === 'confirmed') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'confirmed' => $outcome['payload']], 200);
            }

            if ($request->input('return_to') === 'validation' && Auth::check()) {
                return redirect()->route('validation.index', ['onglet' => 'valide'])
                    ->with('success', __('Livraison confirmée avec succès ! Les fonds ont été libérés vers le solde disponible du vendeur.'));
            }

            return redirect()->route('livraison.show', $delivery_token)
                ->with('livraison_just_confirmed', $outcome['payload'])
                ->with('success', __('Livraison confirmée avec succès ! Les fonds ont été libérés vers le solde disponible du vendeur.'));
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $outcome['message']], 422);
        }

        if ($request->input('return_to') === 'validation' && Auth::check()) {
            return redirect()->route('validation.index', ['onglet' => 'nouveau'])
                ->with('warning', $outcome['message']);
        }

        return redirect()->route('livraison.show', $delivery_token)
            ->with('error', $outcome['message']);
    }

    /**
     * Permet au vendeur de marquer sa sous-commande « En cours de livraison ».
     */
    public function markInDelivery(int $id)
    {
        $sousCommande = SousCommande::with('commande.client')->nonLegacy()->findOrFail($id);
        Gate::authorize('markInDelivery', $sousCommande);

        $updated = DB::transaction(function () use ($sousCommande) {
            $locked = SousCommande::where('id', $sousCommande->id)->lockForUpdate()->firstOrFail();
            if ($locked->statut !== 'en_preparation') {
                return false;
            }

            $locked->statut = 'en_livraison';
            $locked->en_livraison_at = now();
            $locked->save();

            return true;
        });

        if (!$updated) {
            return redirect()->back(fallback: route('validation.index'))
                ->with('warning', __('Cette commande ne peut pas passer en cours de livraison depuis son statut actuel.'));
        }

        return redirect()->back(fallback: route('validation.index'))
            ->with('success', __('La livraison pour :buyer (:ref) est maintenant marquée « En cours de livraison ».', [
                'buyer' => $sousCommande->fullBuyerName(),
                'ref' => $sousCommande->commande?->reference ?? '-',
            ]));
    }

    /**
     * Permet à l'acheteur ou au vendeur d'ouvrir manuellement un litige sur une sous-commande active.
     */
    public function openDispute(Request $request, int $id)
    {
        $sousCommande = SousCommande::with('commande.client')->nonLegacy()->findOrFail($id);
        Gate::authorize('openDispute', $sousCommande);

        $validated = $request->validate([
            'motif' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'motif.required' => __('Veuillez décrire le motif du litige.'),
            'motif.min' => __('Veuillez détailler votre motif (au moins 10 caractères).'),
        ]);

        $user = Auth::user();
        $role = ((int) $sousCommande->vendeur_id === (int) $user->id) ? 'vendeur' : 'client';

        $created = DB::transaction(function () use ($sousCommande, $user, $role, $validated) {
            $locked = SousCommande::where('id', $sousCommande->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->statut, ['en_preparation', 'en_livraison'], true)) {
                return null;
            }

            $locked->statut = 'litige';
            $locked->delivery_token = null;
            $locked->save();

            $litige = Litige::create([
                'sous_commande_id' => $locked->id,
                'ouvert_par_user_id' => $user->id,
                'ouvert_par' => $role,
                'motif' => trim($validated['motif']),
                'statut' => 'ouvert',
            ]);

            LedgerService::enregistrerLitigeOuvert($locked, $litige);

            return $litige;
        });

        if (!$created) {
            return redirect()->back(fallback: route('commandes.index'))
                ->with('warning', __('Un litige ne peut être ouvert que sur une commande en préparation ou en cours de livraison.'));
        }

        return redirect()->back(fallback: route('commandes.index'))
            ->with('success', __('Litige ouvert pour :ref. Les fonds restent gelés sous séquestre TogoTroc jusqu\'à décision de l\'administration.', [
                'ref' => $sousCommande->commande?->reference ?? '-',
            ]));
    }
}
