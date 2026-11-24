<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Commande;
use App\Models\Litige;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Services\LedgerService;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RemboursementController extends Controller
{
    /**
     * Espace Remboursements & Litiges du client.
     * Remboursement exclusif sur la carte bancaire utilisée lors du paiement Stripe.
     */
    public function index()
    {
        $user = Auth::user();

        $sousCommandes = SousCommande::with(['commande', 'vendeur', 'items.annonce', 'remboursements', 'litiges'])
            ->nonLegacy()
            ->whereHas('commande', function ($q) use ($user) {
                $q->where('client_id', $user->id)
                    ->where('legacy', false)
                    ->whereIn('statut', ['payee', 'remboursee']);
            })
            ->latest()
            ->get();

        $remboursements = Remboursement::with(['sousCommande.commande', 'sousCommande.vendeur', 'sousCommande.items.annonce'])
            ->where('user_id', $user->id)
            ->nonLegacy()
            ->latest()
            ->get();

        $litiges = Litige::with(['sousCommande.commande', 'sousCommande.vendeur', 'sousCommande.items.annonce'])
            ->whereHas('sousCommande.commande', fn ($q) => $q->where('client_id', $user->id)->where('legacy', false))
            ->latest()
            ->get();

        return view('remboursements.index', compact('sousCommandes', 'remboursements', 'litiges', 'user'));
    }

    /**
     * Traite une demande de remboursement client via saisie du code à 6 chiffres :
     * - livree → refusé ("Ce code a déjà été validé lors de la livraison. Aucun remboursement possible.")
     * - en_preparation ou en_livraison >= 72h → remboursement carte Stripe + stock réincrémenté + Ledger
     * - en_livraison < 72h → ouverture automatique d'un Litige Admin + gel sous séquestre
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'sous_commande_id' => ['required', 'integer'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'motif' => ['nullable', 'string', 'max:500'],
        ], [
            'sous_commande_id.required' => __('Veuillez sélectionner le colis concerné.'),
            'code.required' => __('Veuillez saisir votre code secret à 6 chiffres.'),
            'code.regex' => __('Le code doit comporter exactement 6 chiffres.'),
        ]);

        $user = Auth::user();
        $submittedCode = trim((string) $validated['code']);
        $motifInput = trim((string) ($validated['motif'] ?? ''));
        $maxAttempts = max(1, (int) config('epsilon.max_tentatives_code', 5));

        try {
            $outcome = DB::transaction(function () use ($validated, $user, $submittedCode, $motifInput, $maxAttempts) {
                /** @var SousCommande|null $sc */
                $sc = SousCommande::with(['commande', 'items', 'vendeur'])
                    ->where('id', (int) $validated['sous_commande_id'])
                    ->nonLegacy()
                    ->lockForUpdate()
                    ->first();

                if (!$sc || !$sc->commande || (int) $sc->commande->client_id !== (int) $user->id) {
                    return ['type' => 'forbidden', 'message' => __('Sous-commande introuvable ou accès refusé.')];
                }

                if ($sc->statut === 'livree') {
                    return [
                        'type' => 'error',
                        'message' => __('Ce code a déjà été validé lors de la livraison. Aucun remboursement possible.'),
                    ];
                }

                if ($sc->statut === 'remboursee') {
                    return [
                        'type' => 'error',
                        'message' => __('Ce colis a déjà fait l\'objet d\'un remboursement sur votre carte bancaire.'),
                    ];
                }

                if ($sc->statut === 'litige') {
                    return [
                        'type' => 'warning',
                        'message' => __('Un litige est déjà ouvert sur ce colis. Les fonds sont gelés sous séquestre en attente de décision.'),
                    ];
                }

                if (empty($sc->delivery_code) || !hash_equals((string) $sc->delivery_code, $submittedCode)) {
                    $sc->tentatives_code = (int) $sc->tentatives_code + 1;
                    if ($sc->tentatives_code >= $maxAttempts) {
                        $sc->statut = 'litige';
                        $sc->delivery_token = null;
                        $sc->save();

                        $litige = Litige::create([
                            'sous_commande_id' => $sc->id,
                            'ouvert_par_user_id' => $user->id,
                            'ouvert_par' => 'systeme',
                            'motif' => __("Blocage automatique : :max codes erronés saisis lors d'une demande de remboursement.", ['max' => $maxAttempts]),
                            'statut' => 'ouvert',
                        ]);

                        LedgerService::enregistrerLitigeOuvert($sc, $litige);

                        return [
                            'type' => 'error',
                            'message' => __('Code incorrect (:max échecs). Un litige a été ouvert et les fonds sont gelés sous séquestre.', ['max' => $maxAttempts]),
                        ];
                    }

                    $sc->save();

                    return [
                        'type' => 'error',
                        'message' => __('Le code de livraison saisi est incorrect.'),
                    ];
                }

                $eligibility = $sc->refundEligibility();

                // Cas < 72h en cours de livraison : ouverture automatique d'un Litige Admin (aucun remboursement immédiat)
                if (!empty($eligibility['opens_dispute'])) {
                    $sc->statut = 'litige';
                    $sc->delivery_token = null;
                    $sc->save();

                    $litige = Litige::create([
                        'sous_commande_id' => $sc->id,
                        'ouvert_par_user_id' => $user->id,
                        'ouvert_par' => 'client',
                        'motif' => $motifInput !== ''
                            ? $motifInput
                            : __('Demande de remboursement avant expiration du délai de 72h en cours de livraison.'),
                        'statut' => 'ouvert',
                    ]);

                    LedgerService::enregistrerLitigeOuvert($sc, $litige);

                    return [
                        'type' => 'dispute',
                        'message' => __('Ce colis étant en cours de livraison depuis moins de 72h, un Litige Admin (# :id) a été ouvert et les fonds sont gelés sous séquestre pour examen.', ['id' => $litige->id]),
                    ];
                }

                if (empty($eligibility['eligible'])) {
                    return [
                        'type' => 'error',
                        'message' => $eligibility['reason'] ?? __('Cette sous-commande n\'est pas éligible au remboursement.'),
                    ];
                }

                // Remboursement Stripe vers la carte d'origine (zero-decimal XOF)
                $stripeRefund = StripeService::refund(
                    $sc->commande,
                    (int) $sc->montant,
                    "refund_sc_{$sc->id}_cmd_{$sc->commande_id}",
                    'requested_by_customer'
                );

                $remb = Remboursement::create([
                    'sous_commande_id' => $sc->id,
                    'user_id' => $user->id,
                    'montant' => (int) $sc->montant,
                    'stripe_refund_id' => $stripeRefund['refund_id'],
                    'motif' => $motifInput !== '' ? $motifInput : __('Remboursement demandé par le client avec code de sécurité.'),
                    'statut' => 'traite',
                    'legacy' => false,
                ]);

                $sc->statut = 'remboursee';
                $sc->delivery_token = null;
                $sc->save();

                foreach ($sc->items as $item) {
                    if ($item->annonce_id) {
                        Annonce::where('id', $item->annonce_id)->increment('stock', max(1, (int) $item->quantite));
                    }
                }

                LedgerService::enregistrerRemboursement($sc, $remb, false);

                $remainingActive = SousCommande::where('commande_id', $sc->commande_id)
                    ->whereNotIn('statut', ['remboursee', 'annulee'])
                    ->exists();
                if (!$remainingActive) {
                    Commande::where('id', $sc->commande_id)->update(['statut' => 'remboursee']);
                }

                return [
                    'type' => 'refunded',
                    'message' => __('Remboursement de :amount FCFA effectué sur votre carte bancaire (Réf. Stripe : :ref). Le stock a été restauré.', [
                        'amount' => number_format((int) $sc->montant, 0, ',', ' '),
                        'ref' => $stripeRefund['refund_id'],
                    ]),
                ];
            });
        } catch (\Throwable $e) {
            Log::error('Erreur remboursement Stripe : ' . $e->getMessage());

            return redirect()->route('remboursements.index')
                ->with('error', __('Le remboursement Stripe n\'a pas pu être finalisé : :err', ['err' => $e->getMessage()]));
        }

        if ($outcome['type'] === 'forbidden') {
            abort(403);
        }

        $flashKey = match ($outcome['type']) {
            'refunded' => 'success',
            'dispute', 'warning' => 'warning',
            default => 'error',
        };

        return redirect()->route('remboursements.index')->with($flashKey, $outcome['message']);
    }
}
