<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Models\SousCommande;
use App\Models\Transaction;
use App\Models\VendeurCompteBancaire;
use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class VendeurWalletController extends Controller
{
    /**
     * Portefeuille Vendeur : soldes (séquestre / disponible / retrait en cours),
     * gestion des comptes bancaires (RIB chiffré, affiché masqué) et demandes de virement.
     */
    public function index()
    {
        $user = Auth::user();
        if (($user->profil ?? 'client') !== 'vendeur') {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'type' => 'vendeur',
                'solde_sequestre' => 0,
                'solde_disponible' => 0,
                'solde_retrait_en_cours' => 0,
                'fonds_sequestre' => 0,
                'commissions' => 0,
                'retraits_a_verser' => 0,
            ]
        );
        Gate::authorize('view', $wallet);

        $comptes = VendeurCompteBancaire::where('user_id', $user->id)->latest()->get();
        $payouts = Payout::with('compteBancaire')->where('user_id', $user->id)->latest()->get();
        $hasPendingPayout = $payouts->contains(fn (Payout $p) => !$p->auto && in_array($p->statut, ['demande', 'approuve'], true));

        $escrowSousCommandes = SousCommande::with(['commande.client', 'items.annonce'])
            ->where('vendeur_id', $user->id)
            ->nonLegacy()
            ->whereIn('statut', ['en_preparation', 'en_livraison', 'litige'])
            ->latest()
            ->get();

        $retraitMinimum = max(500, (int) config('epsilon.retrait_minimum', 5000));

        return view('portefeuille.index', compact(
            'user',
            'wallet',
            'comptes',
            'payouts',
            'hasPendingPayout',
            'escrowSousCommandes',
            'retraitMinimum'
        ));
    }

    /**
     * Enregistre un nouveau compte bancaire (RIB/IBAN chiffré en base, masqué à l'écran).
     */
    public function storeBankAccount(Request $request)
    {
        $user = Auth::user();
        if (($user->profil ?? 'client') !== 'vendeur') {
            abort(403);
        }

        $validated = $request->validate([
            'titulaire' => ['required', 'string', 'min:2', 'max:120'],
            'nom_banque' => ['required', 'string', 'min:2', 'max:120'],
            'rib' => ['required', 'string', 'min:8', 'max:64'],
            'pays' => ['required', 'string', 'min:2', 'max:60'],
            'current_password' => ['required', 'string'],
        ], [
            'titulaire.required' => __('Le nom du titulaire du compte est requis.'),
            'nom_banque.required' => __('Le nom de la banque est requis.'),
            'rib.required' => __('Le numéro RIB / IBAN est requis.'),
            'rib.min' => __('Le RIB / IBAN doit comporter au moins 8 caractères.'),
            'current_password.required' => __('Veuillez confirmer votre mot de passe actuel.'),
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $cleanRib = strtoupper(preg_replace('/\s+/', '', trim($validated['rib'])));
        if (strlen($cleanRib) < 8 || !preg_match('/^[A-Z0-9\-]+$/', $cleanRib)) {
            return redirect()->route('portefeuille.index')
                ->withInput()
                ->with('error', __('Le RIB / IBAN ne doit contenir que des lettres et des chiffres (minimum 8 caractères).'));
        }

        $compte = VendeurCompteBancaire::create([
            'user_id' => $user->id,
            'titulaire' => trim($validated['titulaire']),
            'nom_banque' => trim($validated['nom_banque']),
            'rib' => $cleanRib,
            'rib_last4' => substr($cleanRib, -4),
            'pays' => trim($validated['pays']),
        ]);

        $this->sendRibAlertEmail($user->email, trim("{$user->prenom} {$user->nom}"), 'ajouté', $compte);

        return redirect()->route('portefeuille.index')
            ->with('success', __('Compte bancaire ajouté en toute sécurité (:masked).', ['masked' => $compte->maskedRib()]));
    }

    /**
     * Modifie un compte bancaire existant (bloqué tant qu'un retrait demande/approuve est actif).
     */
    public function updateBankAccount(Request $request, VendeurCompteBancaire $compte)
    {
        $user = Auth::user();
        if ((int) $compte->user_id !== (int) $user->id || ($user->profil ?? 'client') !== 'vendeur') {
            abort(403);
        }

        if (!Gate::allows('manage', $compte)) {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $validated = $request->validate([
            'titulaire' => ['required', 'string', 'min:2', 'max:120'],
            'nom_banque' => ['required', 'string', 'min:2', 'max:120'],
            'rib' => ['required', 'string', 'min:8', 'max:64'],
            'pays' => ['required', 'string', 'min:2', 'max:60'],
            'current_password' => ['required', 'string'],
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $cleanRib = strtoupper(preg_replace('/\s+/', '', trim($validated['rib'])));
        if (strlen($cleanRib) < 8 || !preg_match('/^[A-Z0-9\-]+$/', $cleanRib)) {
            return redirect()->route('portefeuille.index')
                ->with('error', __('Format de RIB / IBAN invalide.'));
        }

        $compte->update([
            'titulaire' => trim($validated['titulaire']),
            'nom_banque' => trim($validated['nom_banque']),
            'rib' => $cleanRib,
            'rib_last4' => substr($cleanRib, -4),
            'pays' => trim($validated['pays']),
        ]);

        $this->sendRibAlertEmail($user->email, trim("{$user->prenom} {$user->nom}"), 'modifié', $compte);

        return redirect()->route('portefeuille.index')
            ->with('success', __('Coordonnées bancaires mises à jour (:masked).', ['masked' => $compte->maskedRib()]));
    }

    /**
     * Supprime un compte bancaire (bloqué tant qu'un retrait demande/approuve est actif).
     */
    public function destroyBankAccount(Request $request, VendeurCompteBancaire $compte)
    {
        $user = Auth::user();
        if ((int) $compte->user_id !== (int) $user->id || ($user->profil ?? 'client') !== 'vendeur') {
            abort(403);
        }

        if (!Gate::allows('manage', $compte)) {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $compte->delete();

        return redirect()->route('portefeuille.index')
            ->with('success', __('Compte bancaire supprimé.'));
    }

    /**
     * Demande un virement bancaire depuis le solde disponible du vendeur (minimum configuré).
     */
    public function withdraw(Request $request)
    {
        $user = Auth::user();
        Gate::authorize('create', Payout::class);

        $retraitMinimum = max(500, (int) config('epsilon.retrait_minimum', 5000));

        $validated = $request->validate([
            'montant' => ['required', 'integer', 'min:' . $retraitMinimum],
            'compte_bancaire_id' => ['required', 'integer'],
        ], [
            'montant.min' => __('Le montant minimum d\'un retrait bancaire est de :min FCFA.', ['min' => number_format($retraitMinimum, 0, ',', ' ')]),
            'compte_bancaire_id.required' => __('Veuillez sélectionner un compte bancaire enregistré.'),
        ]);

        $montant = (int) $validated['montant'];

        $outcome = DB::transaction(function () use ($user, $validated, $montant) {
            $wallet = LedgerService::getOrCreateSellerWalletLocked($user->id);

            $hasActivePayout = Payout::where('user_id', $user->id)
                ->where('auto', false)
                ->whereIn('statut', ['demande', 'approuve'])
                ->lockForUpdate()
                ->exists();

            if ($hasActivePayout) {
                return [
                    'ok' => false,
                    'message' => __('Vous avez déjà une demande de retrait en cours. Attendez son traitement avant d\'en soumettre une nouvelle.'),
                ];
            }

            $compte = VendeurCompteBancaire::where('id', (int) $validated['compte_bancaire_id'])
                ->where('user_id', $user->id)
                ->first();

            if (!$compte) {
                return [
                    'ok' => false,
                    'message' => __('Compte bancaire introuvable pour ce vendeur.'),
                ];
            }

            if ($montant > (int) $wallet->solde_disponible) {
                return [
                    'ok' => false,
                    'message' => __('Solde disponible insuffisant (:dispo FCFA disponibles).', [
                        'dispo' => number_format((int) $wallet->solde_disponible, 0, ',', ' '),
                    ]),
                ];
            }

            $payout = Payout::create([
                'user_id' => $user->id,
                'montant' => $montant,
                'compte_bancaire_id' => $compte->id,
                'rib_snapshot' => (string) $compte->rib,
                'statut' => 'demande',
                'auto' => false,
            ]);

            LedgerService::enregistrerRetraitDemande($payout);

            return [
                'ok' => true,
                'payout' => $payout,
            ];
        });

        if (!$outcome['ok']) {
            return redirect()->route('portefeuille.index')
                ->with('error', $outcome['message']);
        }

        return redirect()->route('portefeuille.index')
            ->with('success', __('Demande de virement #:id (:amount FCFA) enregistrée. L\'administration TogoTroc effectuera le virement vers votre compte bancaire.', [
                'id' => $outcome['payout']->id,
                'amount' => number_format($montant, 0, ',', ' '),
            ]));
    }

    /**
     * Journal financier immuable personnel du vendeur (+ export CSV).
     */
    public function journal(Request $request)
    {
        $user = Auth::user();
        if (($user->profil ?? 'client') !== 'vendeur') {
            abort(403);
        }

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['type' => 'vendeur']
        );
        Gate::authorize('view', $wallet);

        $query = Transaction::with(['commande', 'sousCommande', 'payout', 'remboursement'])
            ->where('partie', 'vendeur')
            ->where('user_id', $user->id)
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('date_to'));
        }

        if ($request->query('export') === 'csv') {
            $rows = $query->limit(2000)->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Reference', 'Date', 'Type', 'Sens', 'Compartiment', 'Montant FCFA', 'Solde apres FCFA', 'Libelle'], ';');
                foreach ($rows as $tx) {
                    fputcsv($out, [
                        $tx->reference,
                        $tx->created_at?->format('Y-m-d H:i:s'),
                        $tx->type,
                        $tx->sens,
                        $tx->compartiment,
                        $tx->montant,
                        $tx->solde_apres ?? '',
                        $tx->libelle,
                    ], ';');
                }
                fclose($out);
            }, 'journal-vendeur-epsilon-' . now()->format('Ymd-His') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $transactions = $query->paginate(20)->withQueryString();
        $types = Transaction::TYPES;

        return view('portefeuille.journal', compact('user', 'wallet', 'transactions', 'types'));
    }

    private function sendRibAlertEmail(?string $email, string $name, string $action, VendeurCompteBancaire $compte): void
    {
        if (empty($email)) {
            return;
        }

        try {
            $body = "Bonjour {$name},\n\n"
                . "Un compte bancaire ({$compte->nom_banque} • {$compte->maskedRib()}) vient d'être {$action} sur votre Portefeuille Vendeur TogoTroc.\n"
                . "Si vous n'êtes pas à l'origine de cette modification, contactez immédiatement le support TogoTroc.\n";

            Mail::raw($body, function ($message) use ($email, $name) {
                $message->to($email, $name)
                    ->subject('🔐 Alerte sécurité RIB • Portefeuille Vendeur TogoTroc');
            });
        } catch (\Throwable $e) {
            Log::info('Alerte email RIB non envoyée : ' . $e->getMessage());
        }
    }
}
