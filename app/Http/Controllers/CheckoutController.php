<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Panier;
use App\Models\SousCommande;
use App\Models\User;
use App\Services\FedaPayService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckoutController extends Controller
{
    /**
     * Affiche la liste des commandes du client (et les ventes reçues si l'utilisateur est vendeur).
     */
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $commandes = Commande::with([
            'sousCommandes.vendeur',
            'sousCommandes.items.annonce',
            'sousCommandes.remboursements',
        ])
            ->where('client_id', $user->id)
            ->latest()
            ->get();

        $ventesVendeur = collect();
        if (($user->profil ?? 'client') === 'vendeur') {
            $ventesVendeur = SousCommande::with([
                'commande.client',
                'items.annonce',
            ])
                ->where('vendeur_id', $user->id)
                ->whereHas('commande', fn ($q) => $q->where('statut_paiement', 'payee'))
                ->latest()
                ->get();
        }

        return view('commandes.index', compact('user', 'commandes', 'ventesVendeur'));
    }

    /**
     * Valide le panier, protège contre le double paiement, crée la Commande + SousCommandes
     * et redirige directement vers FedaPay (sans imposer de mode ou de sélecteur pays).
     */
    public function checkout(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        // 1. Protection anti-double paiement par session / paramètre commande_id (bouton Retour navigateur)
        $requestedCommandeId = $request->input('commande_id') ?: session('last_checkout_commande_id');
        if ($requestedCommandeId) {
            $existingPaid = Commande::where('id', $requestedCommandeId)
                ->where('client_id', $user->id)
                ->where('statut_paiement', 'payee')
                ->first();

            if ($existingPaid) {
                $paniersCount = Panier::where('user_id', $user->id)->whereHas('annonce')->count();
                if ($paniersCount === 0 || $request->filled('commande_id') || $request->input('cart_hash') === $existingPaid->cart_hash) {
                    return $this->alreadyPaidResponse($request);
                }
            }
        }

        // Nettoyage des lignes orphelines
        Panier::where('user_id', $user->id)->doesntHave('annonce')->delete();

        $paniers = Panier::with('annonce.user')
            ->where('user_id', $user->id)
            ->whereHas('annonce')
            ->orderBy('annonce_id')
            ->get();

        if ($paniers->isEmpty()) {
            $recentPaid = Commande::where('client_id', $user->id)
                ->where('statut_paiement', 'payee')
                ->where('paid_at', '>=', now()->subMinutes(30))
                ->latest('paid_at')
                ->first();

            if ($recentPaid) {
                return $this->alreadyPaidResponse($request);
            }

            return redirect()->route('panier.index')
                ->with('error', __('Votre panier est vide. Ajoutez des articles avant de procéder au paiement.'));
        }

        // 2. Calcul du cart_hash et vérification d'un double clic sur une commande déjà payée
        $hashParts = $paniers->map(function (Panier $item) {
            return $item->annonce_id . ':' . (int) $item->quantite . ':' . (int) $item->annonce->prix;
        })->implode('|');
        $cartHash = hash('sha256', $user->id . '|' . $hashParts);

        if ($request->filled('checkout_token')) {
            $tokenPaid = Commande::where('client_id', $user->id)
                ->where('cart_hash', $cartHash)
                ->where('statut_paiement', 'payee')
                ->where('paid_at', '>=', now()->subMinutes(5))
                ->first();

            if ($tokenPaid && session('last_paid_checkout_token') === $request->input('checkout_token')) {
                return $this->alreadyPaidResponse($request);
            }
        }

        // 3. Vérification stricte du stock disponible sur chaque annonce
        foreach ($paniers as $item) {
            $ad = $item->annonce;
            $stockDispo = max(0, (int) ($ad->stock ?? 0));
            if ($stockDispo < (int) $item->quantite) {
                return redirect()->route('panier.index')
                    ->with('error', __('Stock insuffisant pour l\'article « :title » (demandé : :qty, disponible : :stock).', [
                        'title' => $ad->titre,
                        'qty' => $item->quantite,
                        'stock' => $stockDispo,
                    ]));
            }
        }

        try {
            $commande = DB::transaction(function () use ($user, $paniers, $cartHash) {
                // Réutiliser une commande en_attente ou echouee identique récente si elle existe pour éviter les doublons
                $existingPending = Commande::where('client_id', $user->id)
                    ->where('cart_hash', $cartHash)
                    ->whereIn('statut_paiement', ['en_attente', 'echouee'])
                    ->where('created_at', '>=', now()->subMinutes(30))
                    ->latest()
                    ->first();

                if ($existingPending) {
                    return $existingPending;
                }

                $montantTotal = (float) $paniers->sum(fn (Panier $item) => (int) $item->quantite * (float) $item->annonce->prix);

                $newCommande = Commande::create([
                    'reference' => Commande::generateUniqueReference(),
                    'client_id' => $user->id,
                    'montant_total' => $montantTotal,
                    'statut_paiement' => 'en_attente',
                    'email_envoye' => false,
                    'cart_hash' => $cartHash,
                ]);

                // Découpage par vendeur : 1 sous_commande par vendeur présent dans le panier
                $groupedBySeller = $paniers->groupBy(fn (Panier $item) => (int) $item->annonce->user_id);

                foreach ($groupedBySeller as $vendeurId => $sellerItems) {
                    $montantVendeur = (float) $sellerItems->sum(fn (Panier $i) => (int) $i->quantite * (float) $i->annonce->prix);

                    $sousCommande = SousCommande::create([
                        'commande_id' => $newCommande->id,
                        'vendeur_id' => $vendeurId,
                        'montant_vendeur' => $montantVendeur,
                        'statut' => 'payee',
                        'delivery_code' => SousCommande::generateUniqueDeliveryCode(),
                        'delivery_token' => SousCommande::generateUniqueDeliveryToken(),
                        'code_attempts' => 0,
                    ]);

                    foreach ($sellerItems as $cartItem) {
                        CommandeItem::create([
                            'sous_commande_id' => $sousCommande->id,
                            'annonce_id' => $cartItem->annonce_id,
                            'quantite' => (int) $cartItem->quantite,
                            'prix_unitaire' => (float) $cartItem->annonce->prix,
                        ]);
                    }
                }

                return $newCommande;
            });

            if ($commande->statut_paiement === 'payee') {
                return $this->alreadyPaidResponse($request);
            }

            // Appel standard FedaPay sans aucun paramètre 'mode' ni sélecteur pays
            $fedaResult = FedaPayService::createTransaction($commande, $user);

            $commande->fedapay_transaction_id = $fedaResult['transaction_id'];
            $commande->transaction_id = $fedaResult['transaction_id'];
            $commande->save();

            session([
                'last_checkout_commande_id' => $commande->id,
                'last_checkout_cart_hash' => $cartHash,
                'active_checkout_token' => $request->input('checkout_token'),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'commande_id' => $commande->id,
                    'reference' => $commande->reference,
                    'transaction_id' => $fedaResult['transaction_id'],
                    'redirect_url' => $fedaResult['payment_url'],
                ]);
            }

            return redirect()->away($fedaResult['payment_url']);
        } catch (\Throwable $e) {
            Log::error('Erreur initialisation checkout FedaPay : ' . $e->getMessage(), ['exception' => $e]);

            return redirect()->route('panier.index')
                ->with('error', __('Impossible d\'initialiser la transaction FedaPay pour le moment. Veuillez réessayer.'));
        }
    }

    /**
     * Écran de simulation FedaPay Sandbox local (fallback uniquement lorsque l'API FedaPay est inaccessible).
     */
    public function simulateSandbox(Request $request, $commandeId)
    {
        /** @var User $user */
        $user = Auth::user();
        $commande = Commande::with('sousCommandes.items.annonce', 'sousCommandes.vendeur')
            ->where('client_id', $user->id)
            ->findOrFail($commandeId);

        if ($commande->statut_paiement === 'payee') {
            return $this->alreadyPaidResponse($request);
        }

        return view('commandes.sandbox_checkout', compact('commande', 'user'));
    }

    /**
     * Callback de retour client après paiement FedaPay Sandbox.
     */
    public function callback(Request $request, $commandeId = null)
    {
        $resolvedId = $commandeId ?: $request->query('commande') ?: session('last_checkout_commande_id');
        $txId = (string) ($request->query('id') ?: $request->query('transaction_id') ?: '');
        $status = (string) ($request->query('status') ?: 'approved');

        $commande = null;
        if ($resolvedId) {
            $commande = Commande::find($resolvedId);
        } elseif ($txId !== '') {
            $commande = Commande::where('fedapay_transaction_id', $txId)
                ->orWhere('transaction_id', $txId)
                ->first();
        }

        if (!$commande) {
            return redirect()->route('commandes.index')
                ->with('error', __('Transaction ou commande introuvable.'));
        }

        if (in_array(strtolower($status), ['canceled', 'cancelled', 'declined', 'failed', 'echouee'], true)) {
            if ($commande->statut_paiement !== 'payee') {
                $commande->statut_paiement = 'echouee';
                $commande->save();
            }

            return redirect()->route('panier.index')
                ->with('error', __('Le paiement FedaPay a été annulé ou refusé. Aucun montant n\'a été débité.'));
        }

        if (!FedaPayService::verifyTransactionApproved($commande, $txId ?: $commande->fedapay_transaction_id, $status)) {
            return redirect()->route('panier.index')
                ->with('error', __('La transaction FedaPay n\'a pas pu être confirmée comme approuvée.'));
        }

        $result = $this->finalizeApprovedOrder($commande->id, $txId ?: $commande->fedapay_transaction_id);

        if ($result['state'] === 'already_paid') {
            return $this->alreadyPaidResponse($request);
        }

        if ($result['state'] === 'out_of_stock') {
            return redirect()->route('panier.index')
                ->with('error', $result['message']);
        }

        if (session('active_checkout_token')) {
            session(['last_paid_checkout_token' => session('active_checkout_token')]);
        }

        return redirect()->route('commandes.index')
            ->with('success', __('Paiement FedaPay validé avec succès ! Vos fonds sont sécurisés sous séquestre et l\'e-mail contenant votre QR Code et code de livraison à 6 chiffres vous a été envoyé.'));
    }

    /**
     * Webhook FedaPay asynchrone (idempotent via DB::transaction + lockForUpdate).
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();
        $entity = $payload['entity'] ?? $payload['object'] ?? $payload;
        $txId = (string) ($entity['id'] ?? $payload['transaction_id'] ?? '');
        $status = strtolower((string) ($entity['status'] ?? $payload['status'] ?? ''));

        if ($txId === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'missing_transaction_id'], 200);
        }

        $commande = Commande::where('fedapay_transaction_id', $txId)
            ->orWhere('transaction_id', $txId)
            ->first();

        if (!$commande) {
            return response()->json(['status' => 'ignored', 'reason' => 'order_not_found'], 200);
        }

        if (in_array($status, ['approved', 'transferred', 'paid', 'payee'], true)) {
            $result = $this->finalizeApprovedOrder($commande->id, $txId);
            return response()->json([
                'status' => 'ok',
                'result' => $result['state'],
                'reference' => $commande->reference,
            ], 200);
        }

        if (in_array($status, ['declined', 'canceled', 'cancelled', 'failed'], true) && $commande->statut_paiement !== 'payee') {
            $commande->statut_paiement = 'echouee';
            $commande->save();
        }

        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * Finalise de manière atomique et idempotente une commande approuvée :
     * - lockForUpdate() sur la commande
     * - décrémentation du stock des annonces
     * - vidage du panier
     * - crédit de solde_en_attente de chaque vendeur
     * - envoi d'UN SEUL e-mail (si email_envoye === false) avec QR Code en haut et code 6 chiffres en bas
     */
    public function finalizeApprovedOrder(int $commandeId, ?string $transactionId = null): array
    {
        $shouldSendEmail = false;

        $txResult = DB::transaction(function () use ($commandeId, $transactionId, &$shouldSendEmail) {
            /** @var Commande|null $lockedCommande */
            $lockedCommande = Commande::where('id', $commandeId)->lockForUpdate()->first();

            if (!$lockedCommande) {
                return ['state' => 'not_found'];
            }

            if ($lockedCommande->statut_paiement === 'payee') {
                return ['state' => 'already_paid', 'commande' => $lockedCommande];
            }

            $sousCommandes = SousCommande::with('items')
                ->where('commande_id', $lockedCommande->id)
                ->lockForUpdate()
                ->get();

            // Vérification et décrémentation atomique des stocks
            foreach ($sousCommandes as $sc) {
                foreach ($sc->items as $item) {
                    if ($item->annonce_id) {
                        /** @var Annonce|null $annonce */
                        $annonce = Annonce::where('id', $item->annonce_id)->lockForUpdate()->first();
                        if ($annonce) {
                            if ((int) $annonce->stock < (int) $item->quantite) {
                                return [
                                    'state' => 'out_of_stock',
                                    'message' => __('Stock épuisé pour l\'article « :title » pendant la transaction.', ['title' => $annonce->titre]),
                                ];
                            }
                            $annonce->stock = max(0, (int) $annonce->stock - (int) $item->quantite);
                            $annonce->save();
                        }
                    }
                }
            }

            // Créditer solde_en_attente de chaque vendeur et activer les sous-commandes
            foreach ($sousCommandes as $sc) {
                $sc->statut = 'payee';
                $sc->save();

                /** @var User|null $vendeur */
                $vendeur = User::where('id', $sc->vendeur_id)->lockForUpdate()->first();
                if ($vendeur) {
                    $vendeur->solde_en_attente = (float) ($vendeur->solde_en_attente ?? 0) + (float) $sc->montant_vendeur;
                    $vendeur->saveQuietly();
                }
            }

            // Vider le panier du client
            Panier::where('user_id', $lockedCommande->client_id)->delete();

            // Marquer la commande comme payée et verrouiller email_envoye = true en une seule fois
            if ($transactionId && empty($lockedCommande->fedapay_transaction_id)) {
                $lockedCommande->fedapay_transaction_id = $transactionId;
                $lockedCommande->transaction_id = $transactionId;
            }
            $lockedCommande->statut_paiement = 'payee';
            $lockedCommande->paid_at = now();

            if (!$lockedCommande->email_envoye) {
                $lockedCommande->email_envoye = true;
                $shouldSendEmail = true;
            }

            $lockedCommande->save();

            return ['state' => 'paid', 'commande' => $lockedCommande];
        });

        if ($shouldSendEmail && isset($txResult['commande'])) {
            $this->sendEscrowDeliveryEmail($txResult['commande']);
        }

        return $txResult;
    }

    /**
     * Envoie l'unique e-mail récapitulatif contenant pour chaque sous-commande :
     * - En haut : le QR Code (embarqué en base64 PNG)
     * - En bas : le code de confirmation à 6 chiffres en gros caractères
     */
    private function sendEscrowDeliveryEmail(Commande $commande): void
    {
        try {
            $commande->loadMissing(['client', 'sousCommandes.vendeur', 'sousCommandes.items.annonce']);
            $client = $commande->client;
            if (!$client || empty($client->email)) {
                return;
            }

            $blocsVendeurs = '';
            foreach ($commande->sousCommandes as $sc) {
                $vendeurName = $sc->vendeur ? htmlspecialchars(trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}")) : 'Vendeur Epsilon';
                $qrPayload = QrCodeService::makePayload($commande->reference, (int) $sc->id, (string) $sc->delivery_code);
                $qrBase64 = QrCodeService::generatePngBase64($qrPayload, 6, 3);
                $montantFmt = number_format((float) $sc->montant_vendeur, 0, ',', ' ');

                $lignesHtml = '';
                foreach ($sc->items as $item) {
                    $titre = htmlspecialchars($item->annonce?->titre ?? ('Article #' . $item->annonce_id));
                    $prixLigne = number_format((float) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ');
                    $lignesHtml .= "
                        <tr>
                            <td style=\"padding:8px 0;font-size:13px;color:#334155;border-bottom:1px solid #e2e8f0;\">{$titre} <strong>(x{$item->quantite})</strong></td>
                            <td style=\"padding:8px 0;font-size:13px;font-weight:700;color:#0f172a;text-align:right;border-bottom:1px solid #e2e8f0;\">{$prixLigne} FCFA</td>
                        </tr>";
                }

                $blocsVendeurs .= "
                <div style=\"margin:24px 0;padding:24px;border:1px solid #cbd5e1;border-radius:18px;background:#f8fafc;\">
                    <div style=\"text-align:center;padding-bottom:16px;border-bottom:1px dashed #cbd5e1;\">
                        <span style=\"display:inline-block;padding:4px 12px;border-radius:999px;background:#d1fae5;color:#065f46;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.6px;\">
                            Colis Vendeur : {$vendeurName}
                        </span>
                        <h3 style=\"margin:12px 0 6px 0;font-size:16px;color:#0A1128;font-weight:800;\">1. QR Code de réception (à faire scanner au livreur)</h3>
                        <div style=\"margin:12px auto;display:inline-block;padding:12px;background:#ffffff;border-radius:16px;border:2px solid #10B981;\">
                            <img src=\"{$qrBase64}\" alt=\"QR Code {$sc->delivery_code}\" width=\"180\" height=\"180\" style=\"display:block;margin:0 auto;\" />
                        </div>
                        <p style=\"margin:4px 0 0 0;font-size:11px;color:#64748b;\">Réf. Sous-commande : #{$sc->id} • Montant sous séquestre : <strong>{$montantFmt} FCFA</strong></p>
                    </div>

                    <table style=\"width:100%;border-collapse:collapse;margin:16px 0;\">
                        {$lignesHtml}
                    </table>

                    <div style=\"margin-top:18px;padding:18px;background:#0A1128;border-radius:14px;text-align:center;color:#ffffff;\">
                        <div style=\"font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:#10B981;font-weight:800;margin-bottom:6px;\">
                            2. Code de confirmation à 6 chiffres
                        </div>
                        <div style=\"font-size:32px;font-weight:900;letter-spacing:8px;color:#ffffff;font-family:monospace;\">
                            {$sc->delivery_code}
                        </div>
                        <p style=\"margin:10px 0 0 0;font-size:12px;color:#cbd5e1;line-height:1.5;\">
                            ⚠️ <strong>Consigne de sécurité :</strong> Ne communiquez ce code (et ne présentez le QR Code) au livreur <strong>qu'au moment exact où vous recevez votre colis en main propre</strong>. Ce code débloque les fonds au vendeur.
                        </p>
                    </div>
                </div>";
            }

            $totalFmt = number_format((float) $commande->montant_total, 0, ',', ' ');
            $clientName = htmlspecialchars(trim("{$client->prenom} {$client->nom}"));

            $html = "
            <div style=\"font-family:'Plus Jakarta Sans',Arial,sans-serif;max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;overflow:hidden;\">
                <div style=\"background:#0A1128;padding:28px 24px;text-align:center;\">
                    <h1 style=\"color:#ffffff;margin:0;font-size:22px;font-weight:800;\">Epsilon Marketplace • Paiement Séquestre Confirmé</h1>
                    <p style=\"color:#10B981;margin:6px 0 0 0;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;\">Commande {$commande->reference} • {$totalFmt} FCFA</p>
                </div>
                <div style=\"padding:28px 24px;\">
                    <p style=\"font-size:14px;color:#1e293b;line-height:1.6;\">Bonjour <strong>{$clientName}</strong>,</p>
                    <p style=\"font-size:13.5px;color:#475569;line-height:1.6;\">
                        Votre paiement de <strong>{$totalFmt} FCFA</strong> a été validé et placé <strong>sous séquestre sécurisé Epsilon</strong>. Vous trouverez ci-dessous, pour chaque vendeur, le <strong>QR Code en haut</strong> et le <strong>code à 6 chiffres en bas</strong> nécessaires à la réception de votre livraison :
                    </p>
                    {$blocsVendeurs}
                </div>
            </div>";

            Mail::html($html, function ($message) use ($client, $clientName, $commande) {
                $message->to($client->email, $clientName)
                    ->subject("🔒 Code & QR de livraison Epsilon • Commande {$commande->reference}");
            });
        } catch (\Throwable $e) {
            Log::error('Erreur SMTP envoi email QR code commande ' . $commande->reference . ' : ' . $e->getMessage());
        }
    }

    private function alreadyPaidResponse(Request $request)
    {
        $msg = __('Cette commande a déjà été payée');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'code' => 409,
                'message' => $msg,
                'redirect_url' => route('commandes.index'),
            ], 409);
        }

        return redirect()->route('commandes.index')
            ->with('info', $msg);
    }
}
