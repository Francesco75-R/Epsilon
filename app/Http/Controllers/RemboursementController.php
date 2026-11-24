<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Remboursement;
use App\Models\SousCommande;
use App\Models\User;
use App\Services\FedaPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RemboursementController extends Controller
{
    /**
     * Affiche l'onglet "Remboursements" dans le dashboard client (Règle des 72h).
     */
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $sousCommandes = SousCommande::with([
            'commande',
            'vendeur',
            'items.annonce',
            'remboursements',
        ])
            ->whereHas('commande', function ($q) use ($user) {
                $q->where('client_id', $user->id)
                    ->where('statut_paiement', 'payee');
            })
            ->latest()
            ->get();

        $remboursements = Remboursement::with(['sousCommande.commande', 'sousCommande.vendeur'])
            ->where('client_id', $user->id)
            ->latest()
            ->get();

        return view('remboursements.index', compact('user', 'sousCommandes', 'remboursements'));
    }

    /**
     * Traite une demande de remboursement client selon les règles métier strictes :
     * - Refus immédiat si statut === 'livree' ou 'remboursee'
     * - Si statut === 'payee' : remboursement autorisé immédiatement
     * - Si statut === 'en_livraison' : bloqué tant que 72h ne se sont pas écoulées depuis paid_at
     */
    public function store(Request $request)
    {
        $request->validate([
            'sous_commande_id' => 'nullable|integer|exists:sous_commandes,id',
            'delivery_code' => 'nullable|string|max:20',
            'operateur' => 'required|in:flooz,tmoney',
            'numero_reception' => ['required', 'string', 'regex:/^\+228\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}\s?[0-9]{2}$/'],
        ], [
            'operateur.required' => __('Veuillez choisir votre opérateur Mobile Money (Flooz ou TMoney).'),
            'operateur.in' => __('L\'opérateur sélectionné est invalide.'),
            'numero_reception.required' => __('Veuillez saisir votre numéro de réception Mobile Money.'),
            'numero_reception.regex' => __('Le numéro de réception doit être au format togolais valide (+228XXXXXXXX).'),
        ]);

        /** @var User $user */
        $user = Auth::user();
        $cleanCode = preg_replace('/[^0-9]/', '', (string) $request->input('delivery_code', ''));
        $sousCommandeId = $request->filled('sous_commande_id') ? (int) $request->input('sous_commande_id') : null;

        if (!$sousCommandeId && strlen($cleanCode) !== 6) {
            return back()->withInput()->with('error', __('Veuillez sélectionner une sous-commande ou saisir votre code de livraison à 6 chiffres.'));
        }

        $cleanPhone = FedaPayService::normalizeTogoPhone($request->input('numero_reception'));
        $operateur = $request->input('operateur');

        $result = DB::transaction(function () use ($user, $sousCommandeId, $cleanCode, $operateur, $cleanPhone) {
            $query = SousCommande::with(['commande', 'items'])
                ->whereHas('commande', fn ($q) => $q->where('client_id', $user->id))
                ->lockForUpdate();

            if ($sousCommandeId) {
                $query->where('id', $sousCommandeId);
            } else {
                $query->where('delivery_code', $cleanCode);
            }

            /** @var SousCommande|null $sc */
            $sc = $query->first();

            if (!$sc) {
                return [
                    'ok' => false,
                    'message' => __('Aucune sous-commande correspondante n\'a été trouvée pour votre compte.'),
                ];
            }

            // Si l'utilisateur a à la fois sélectionné la sous-commande et saisi un code, vérifier la correspondance
            if ($sousCommandeId && $cleanCode !== '' && !hash_equals((string) $sc->delivery_code, $cleanCode)) {
                return [
                    'ok' => false,
                    'message' => __('Le code de livraison saisi ne correspond pas à la sous-commande sélectionnée.'),
                ];
            }

            // Règle 1 : Refus immédiat si déjà livrée ou déjà remboursée
            if ($sc->statut === 'livree') {
                return [
                    'ok' => false,
                    'message' => __('Remboursement refusé : le code de livraison a déjà été validé et la commande est marquée comme livrée.'),
                ];
            }

            if ($sc->statut === 'remboursee') {
                return [
                    'ok' => false,
                    'message' => __('Remboursement refusé : cette sous-commande a déjà été remboursée.'),
                ];
            }

            $eligibility = $sc->refundEligibility();
            if (!$eligibility['eligible']) {
                return [
                    'ok' => false,
                    'message' => $eligibility['reason'],
                ];
            }

            // Remboursement autorisé (statut === 'payee' ou 'en_livraison' >= 72h)
            // 1. Restauration du stock des annonces
            foreach ($sc->items as $item) {
                if ($item->annonce_id) {
                    /** @var Annonce|null $annonce */
                    $annonce = Annonce::where('id', $item->annonce_id)->lockForUpdate()->first();
                    if ($annonce) {
                        $annonce->stock = (int) $annonce->stock + (int) $item->quantite;
                        $annonce->save();
                    }
                }
            }

            // 2. Déduction du solde_en_attente du vendeur
            /** @var User|null $vendeur */
            $vendeur = User::where('id', $sc->vendeur_id)->lockForUpdate()->first();
            if ($vendeur) {
                $vendeur->solde_en_attente = max(0, (float) ($vendeur->solde_en_attente ?? 0) - (float) $sc->montant_vendeur);
                $vendeur->saveQuietly();
            }

            // 3. Passage de la sous-commande à 'remboursee'
            $sc->statut = 'remboursee';
            $sc->save();

            // 4. Déclenchement du Payout FedaPay Sandbox
            $payoutRes = FedaPayService::createAndSendPayout(
                $user,
                (float) $sc->montant_vendeur,
                $operateur,
                $cleanPhone,
                "Remboursement Sous-commande #{$sc->id}"
            );

            $remboursement = Remboursement::create([
                'sous_commande_id' => $sc->id,
                'client_id' => $user->id,
                'montant' => $sc->montant_vendeur,
                'operateur' => $operateur,
                'numero_reception' => $cleanPhone,
                'statut' => 'traite',
                'fedapay_payout_id' => $payoutRes['payout_id'],
                'payout_reference' => $payoutRes['payout_id'],
            ]);

            return [
                'ok' => true,
                'remboursement' => $remboursement,
                'message' => __('Remboursement de :amount FCFA validé et envoyé vers votre compte :op (:phone) ! Le stock a été restauré.', [
                    'amount' => number_format((float) $sc->montant_vendeur, 0, ',', ' '),
                    'op' => strtoupper($operateur),
                    'phone' => $cleanPhone,
                ]),
            ];
        });

        if (!$result['ok']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route('remboursements.index')
            ->with('success', $result['message']);
    }
}
