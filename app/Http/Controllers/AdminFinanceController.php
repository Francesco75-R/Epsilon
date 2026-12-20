<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Commande;
use App\Models\Litige;
use App\Models\Payout;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\CommandeService;
use App\Services\LedgerService;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

class AdminFinanceController extends Controller
{
    private function resolveAdminId(): int
    {
        return (int) (Auth::guard('admin')->id() ?? Auth::id() ?? 0);
    }

    /**
     * Portefeuille Plateforme TogoTroc : séquestre total, commissions, retraits à verser & santé du grand livre.
     */
    public function portefeuille()
    {
        $platformWallet = Wallet::where('type', 'plateforme')->first() ?? Wallet::create([
            'type' => 'plateforme',
            'user_id' => null,
            'fonds_sequestre' => 0,
            'commissions' => 0,
            'retraits_a_verser' => 0,
        ]);

        $reconcile = LedgerService::reconcileReport();

        $sellerAggregate = Wallet::where('type', 'vendeur')->selectRaw(
            'COALESCE(SUM(solde_sequestre),0) as total_sequestre, COALESCE(SUM(solde_disponible),0) as total_disponible, COALESCE(SUM(solde_retrait_en_cours),0) as total_retrait'
        )->first();

        $counts = [
            'retraits_demande' => Payout::where('statut', 'demande')->count(),
            'retraits_approuve' => Payout::where('statut', 'approuve')->count(),
            'litiges_ouverts' => Litige::whereIn('statut', ['ouvert', 'en_cours'])->count(),
            'commandes_payees' => Commande::nonLegacy()->where('statut', 'payee')->count(),
        ];

        $recentTransactions = Transaction::with(['user', 'commande'])
            ->where('partie', 'plateforme')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('admin.portefeuille', compact(
            'platformWallet',
            'reconcile',
            'sellerAggregate',
            'counts',
            'recentTransactions'
        ));
    }

    /**
     * Journal complet multi-parties des transactions TogoTroc (client / vendeur / plateforme) + CSV.
     */
    public function transactions(Request $request)
    {
        $query = Transaction::with(['user', 'commande', 'sousCommande', 'payout', 'remboursement'])
            ->orderByDesc('id');

        if ($request->filled('partie')) {
            $query->where('partie', (string) $request->query('partie'));
        }
        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }
        if ($request->filled('commande_id')) {
            $query->where('commande_id', (int) $request->query('commande_id'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('date_to'));
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('reference', 'like', "%{$s}%")
                    ->orWhere('libelle', 'like', "%{$s}%")
                    ->orWhere('stripe_ref', 'like', "%{$s}%");
            });
        }

        if ($request->query('export') === 'csv') {
            $rows = $query->limit(5000)->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['ID', 'Reference', 'Date', 'Partie', 'User', 'Type', 'Sens', 'Compartiment', 'Montant FCFA', 'Solde Apres FCFA', 'Commande ID', 'Stripe Ref', 'Libelle'], ';');
                foreach ($rows as $tx) {
                    fputcsv($out, [
                        $tx->id,
                        $tx->reference,
                        $tx->created_at?->format('Y-m-d H:i:s'),
                        $tx->partie,
                        $tx->user ? "{$tx->user->prenom} {$tx->user->nom} (#{$tx->user_id})" : 'Plateforme',
                        $tx->type,
                        $tx->sens,
                        $tx->compartiment,
                        $tx->montant,
                        $tx->solde_apres ?? '',
                        $tx->commande_id ?? '',
                        $tx->stripe_ref ?? '',
                        $tx->libelle,
                    ], ';');
                }
                fclose($out);
            }, 'journal-admin-epsilon-' . now()->format('Ymd-His') . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $transactions = $query->paginate(30)->withQueryString();
        $types = Transaction::TYPES;

        return view('admin.transactions', compact('transactions', 'types'));
    }

    /**
     * Cycle de vie financier complet d'une commande spécifique.
     */
    public function commandeDetail(Commande $commande)
    {
        $commande->load([
            'client',
            'sousCommandes.vendeur',
            'sousCommandes.items.annonce',
            'sousCommandes.remboursements',
            'sousCommandes.litiges',
            'transactions.user',
        ]);

        return view('admin.commande_detail', compact('commande'));
    }

    /**
     * Liste des retraits vendeurs (virement bancaire manuel).
     * Seul cet espace Admin affiche le RIB complet déchiffré pour l'exécution du virement.
     */
    public function retraits(Request $request)
    {
        $statutFilter = trim((string) $request->query('statut', ''));

        $query = Payout::with(['user', 'compteBancaire', 'traiteur', 'sousCommande.commande'])
            ->orderByRaw("CASE statut WHEN 'demande' THEN 1 WHEN 'approuve' THEN 2 WHEN 'paye' THEN 3 ELSE 4 END")
            ->orderByDesc('id');

        if ($statutFilter !== '') {
            $query->where('statut', $statutFilter);
        }

        $payouts = $query->paginate(25)->withQueryString();

        $stats = [
            'demande' => Payout::where('statut', 'demande')->count(),
            'approuve' => Payout::where('statut', 'approuve')->count(),
            'paye' => Payout::where('statut', 'paye')->count(),
            'rejete' => Payout::where('statut', 'rejete')->count(),
            'montant_en_attente' => (int) Payout::whereIn('statut', ['demande', 'approuve'])->sum('montant'),
        ];

        return view('admin.retraits', compact('payouts', 'stats', 'statutFilter'));
    }

    public function approveRetrait(Payout $payout)
    {
        $adminId = $this->resolveAdminId();

        $ok = DB::transaction(function () use ($payout, $adminId) {
            $locked = Payout::where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if ($locked->statut !== 'demande') {
                return false;
            }

            $locked->statut = 'approuve';
            $locked->traite_par = $adminId;
            $locked->traite_at = now();
            $locked->save();

            LedgerService::enregistrerRetraitApprouve($locked, $adminId);

            return true;
        });

        if (!$ok) {
            return redirect()->route('admin.retraits')
                ->with('warning', __('Ce retrait ne peut être approuvé que depuis le statut « Demande ».'));
        }

        return redirect()->route('admin.retraits')
            ->with('success', __('Retrait #:id approuvé. Vous pouvez désormais effectuer le virement bancaire et saisir sa référence.', ['id' => $payout->id]));
    }

    public function payRetrait(Request $request, Payout $payout)
    {
        $validated = $request->validate([
            'reference_virement' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'reference_virement.required' => __('La référence du virement bancaire est obligatoire.'),
        ]);

        $adminId = $this->resolveAdminId();
        $ref = trim($validated['reference_virement']);

        $ok = DB::transaction(function () use ($payout, $adminId, $ref) {
            $locked = Payout::with('user')->where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if ($locked->statut !== 'approuve') {
                return null;
            }

            $locked->statut = 'paye';
            $locked->reference_virement = $ref;
            $locked->traite_par = $adminId;
            $locked->traite_at = now();
            $locked->save();

            LedgerService::enregistrerRetraitPaye($locked, $adminId);

            return $locked;
        });

        if (!$ok) {
            return redirect()->route('admin.retraits')
                ->with('warning', __('Un retrait doit d\'abord être approuvé avant d\'être marqué payé.'));
        }

        CommandeService::sendVirementEffectueEmail((int) $ok->id);

        return redirect()->route('admin.retraits')
            ->with('success', __('Retrait #:id marqué comme payé (Réf. virement : :ref).', ['id' => $payout->id, 'ref' => $ref]));
    }

    public function rejectRetrait(Request $request, Payout $payout)
    {
        $validated = $request->validate([
            'motif_rejet' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motif_rejet.required' => __('Veuillez préciser le motif du rejet.'),
        ]);

        $adminId = $this->resolveAdminId();
        $motif = trim($validated['motif_rejet']);

        $ok = DB::transaction(function () use ($payout, $adminId, $motif) {
            $locked = Payout::with('user')->where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->statut, ['demande', 'approuve'], true)) {
                return null;
            }

            $previousStatut = $locked->statut;
            $locked->statut = 'rejete';
            $locked->motif_rejet = $motif;
            $locked->traite_par = $adminId;
            $locked->traite_at = now();
            $locked->save();

            LedgerService::enregistrerRetraitRejete($locked, $previousStatut, $adminId, $motif);

            return $locked;
        });

        if (!$ok) {
            return redirect()->route('admin.retraits')
                ->with('warning', __('Ce retrait ne peut plus être rejeté.'));
        }

        if ($ok->user && !empty($ok->user->email)) {
            try {
                $nom = trim("{$ok->user->prenom} {$ok->user->nom}");
                $montantStr = number_format((int) $ok->montant, 0, ',', ' ');
                $mesInfosUrl = Route::has('mes-infos.index') ? route('mes-infos.index') : route('portefeuille.index');
                Mail::raw(
                    "Bonjour {$nom},\n\nVotre virement bancaire de {$montantStr} FCFA (retrait #{$ok->id}) a été rejeté pour le motif suivant :\n{$motif}\n\nLe montant a été restitué sur votre solde disponible TogoTroc. Vous pouvez vérifier ou mettre à jour votre RIB depuis « Mes infos » : {$mesInfosUrl}\n\n— TogoTroc",
                    fn($m) => $m->to($ok->user->email, $nom)->subject("⚠️ Virement rejeté • Retrait #{$ok->id}")
                );
            } catch (\Throwable $e) {
                Log::warning('Notification email retrait rejeté non envoyée : ' . $e->getMessage(), [
                    'payout_id' => $ok->id,
                ]);
            }
        }

        return redirect()->route('admin.retraits')
            ->with('success', __('Retrait #:id rejeté. Les fonds ont été restitués au solde disponible du vendeur.', ['id' => $payout->id]));
    }

    /**
     * Liste et résolution des litiges (remboursement carte Stripe OU libération vendeur).
     */
    public function litiges(Request $request)
    {
        $statutFilter = trim((string) $request->query('statut', ''));

        $query = Litige::with([
            'sousCommande.commande.client',
            'sousCommande.vendeur',
            'sousCommande.items.annonce',
            'auteur',
            'adminResoluteur',
        ])
            ->orderByRaw("CASE WHEN statut IN ('ouvert', 'en_cours') THEN 0 ELSE 1 END")
            ->orderByDesc('id');

        if ($statutFilter !== '') {
            $query->where('statut', $statutFilter);
        }

        $litiges = $query->paginate(20)->withQueryString();

        $stats = [
            'ouverts' => Litige::whereIn('statut', ['ouvert', 'en_cours'])->count(),
            'resolus_remboursement' => Litige::where('statut', 'resolu_remboursement')->count(),
            'resolus_liberation' => Litige::where('statut', 'resolu_liberation')->count(),
        ];

        return view('admin.litiges', compact('litiges', 'stats', 'statutFilter'));
    }

    public function resolveLitige(Request $request, Litige $litige)
    {
        $validated = $request->validate([
            'issue' => ['required', 'in:resolu_remboursement,resolu_liberation'],
            'resolution' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'issue.required' => __('Veuillez choisir la décision de résolution.'),
            'resolution.required' => __('Veuillez rédiger la note explicative de résolution.'),
        ]);

        $adminId = $this->resolveAdminId();
        $issue = (string) $validated['issue'];
        $note = trim((string) $validated['resolution']);

        try {
            $done = DB::transaction(function () use ($litige, $issue, $note, $adminId) {
                $lockedLitige = Litige::where('id', $litige->id)->lockForUpdate()->firstOrFail();
                if (!in_array($lockedLitige->statut, ['ouvert', 'en_cours'], true)) {
                    return false;
                }

                $sc = SousCommande::with(['commande', 'items'])
                    ->where('id', $lockedLitige->sous_commande_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $remb = null;

                if ($issue === 'resolu_remboursement') {
                    $stripeRefund = StripeService::refund(
                        $sc->commande,
                        (int) $sc->montant,
                        "litige_{$lockedLitige->id}_sc_{$sc->id}",
                        'requested_by_customer'
                    );

                    $remb = Remboursement::create([
                        'sous_commande_id' => $sc->id,
                        'user_id' => $sc->commande->client_id,
                        'montant' => (int) $sc->montant,
                        'stripe_refund_id' => $stripeRefund['refund_id'],
                        'motif' => "Décision litige #{$lockedLitige->id} : {$note}",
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
                } else {
                    $sc->statut = 'livree';
                    $sc->livree_at = now();
                    $sc->delivery_token = null;
                    $sc->save();
                }

                $lockedLitige->statut = $issue;
                $lockedLitige->resolution = $note;
                $lockedLitige->resolu_par_admin_id = $adminId;
                $lockedLitige->resolu_at = now();
                $lockedLitige->save();

                LedgerService::enregistrerLitigeResolu($sc, $lockedLitige, $issue, $remb);

                if ($issue === 'resolu_remboursement') {
                    $remainingActive = SousCommande::where('commande_id', $sc->commande_id)
                        ->whereNotIn('statut', ['remboursee', 'annulee'])
                        ->exists();
                    if (!$remainingActive) {
                        Commande::where('id', $sc->commande_id)->update(['statut' => 'remboursee']);
                    }
                }

                return true;
            });
        } catch (\Throwable $e) {
            Log::error('Erreur résolution litige #' . $litige->id . ' : ' . $e->getMessage());

            return redirect()->route('admin.litiges')
                ->with('error', __('Impossible de résoudre le litige (erreur Stripe ou transactionnelle) : :err', ['err' => $e->getMessage()]));
        }

        if (!$done) {
            return redirect()->route('admin.litiges')
                ->with('warning', __('Ce litige a déjà été clôturé.'));
        }

        $msg = $issue === 'resolu_remboursement'
            ? __('Litige #:id clôturé par remboursement carte Stripe du client.', ['id' => $litige->id])
            : __('Litige #:id clôturé par libération des fonds vers le solde disponible du vendeur.', ['id' => $litige->id]);

        return redirect()->route('admin.litiges')->with('success', $msg);
    }
}
