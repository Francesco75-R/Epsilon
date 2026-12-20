<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Commande;
use App\Models\Panier;
use App\Models\Remboursement;
use App\Models\SousCommande;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CommandeService
{
    /**
     * Finalise de manière atomique et idempotente le paiement d'une commande Stripe.
     * Appelée à la fois par checkout.stripe.success ET par le webhook POST /stripe/webhook.
     */
    public static function finaliserPaiement(
        int $commandeId,
        ?string $sessionId = null,
        ?string $paymentIntent = null,
        ?string $cardBrand = null,
        ?string $cardLast4 = null
    ): array {
        $shouldSendEmail = false;
        $outOfStockNotices = [];
        $refundQueue = [];

        $txResult = DB::transaction(function () use (
            $commandeId,
            $sessionId,
            $paymentIntent,
            $cardBrand,
            $cardLast4,
            &$shouldSendEmail,
            &$outOfStockNotices,
            &$refundQueue
        ) {
            /** @var Commande|null $lockedCommande */
            $lockedCommande = Commande::where('id', $commandeId)->lockForUpdate()->first();

            if (!$lockedCommande || $lockedCommande->legacy) {
                return ['state' => 'not_found'];
            }

            if ($lockedCommande->statut === 'payee') {
                return ['state' => 'already_paid', 'commande' => $lockedCommande];
            }

            if ($sessionId && empty($lockedCommande->stripe_session_id)) {
                $lockedCommande->stripe_session_id = $sessionId;
            }
            if ($paymentIntent && empty($lockedCommande->stripe_payment_intent)) {
                $lockedCommande->stripe_payment_intent = $paymentIntent;
            }
            if ($cardBrand && empty($lockedCommande->stripe_card_brand)) {
                $lockedCommande->stripe_card_brand = $cardBrand;
            }
            if ($cardLast4 && empty($lockedCommande->stripe_card_last4)) {
                $lockedCommande->stripe_card_last4 = $cardLast4;
            }

            $commissionRate = max(0.0, (float) config('epsilon.commission_rate', 0));

            $sousCommandes = SousCommande::with('items')
                ->where('commande_id', $lockedCommande->id)
                ->lockForUpdate()
                ->get();

            $activeSubOrders = collect();
            $totalEffectivePaid = 0;

            foreach ($sousCommandes as $sc) {
                $scValidAmount = 0;

                foreach ($sc->items as $item) {
                    $lineQty = max(1, (int) $item->quantite);
                    $lineTotal = (int) $item->prix_unitaire * $lineQty;
                    $stockDecremented = false;

                    if ($item->annonce_id) {
                        $affected = DB::update(
                            'UPDATE annonces SET stock = stock - ? WHERE id = ? AND stock >= ?',
                            [$lineQty, $item->annonce_id, $lineQty]
                        );
                        $stockDecremented = ($affected > 0);
                    }

                    if ($stockDecremented) {
                        $scValidAmount += $lineTotal;
                    } else {
                        $adTitle = Annonce::where('id', $item->annonce_id)->value('titre') ?? ('Article #' . $item->annonce_id);
                        $outOfStockNotices[] = __('Stock insuffisant pour « :title » : montant de :amount FCFA remboursé automatiquement sur votre carte.', [
                            'title' => $adTitle,
                            'amount' => number_format($lineTotal, 0, ',', ' '),
                        ]);

                        $refundQueue[] = [
                            'sous_commande_id' => $sc->id,
                            'item_id' => $item->id,
                            'amount' => $lineTotal,
                            'reason' => "Rupture de stock sur « {$adTitle} » lors de la finalisation.",
                        ];
                    }
                }

                if ($scValidAmount > 0) {
                    $commission = (int) round($scValidAmount * $commissionRate);
                    $montantVendeur = $scValidAmount - $commission;

                    $sc->montant = $scValidAmount;
                    $sc->commission_epsilon = $commission;
                    $sc->montant_vendeur = $montantVendeur;
                    $sc->delivery_code = SousCommande::generateDeliveryCode();
                    $sc->delivery_token = SousCommande::generateUniqueDeliveryToken();
                    $sc->tentatives_code = 0;
                    $sc->statut = 'en_preparation';
                    $sc->save();

                    $activeSubOrders->push($sc);
                    $totalEffectivePaid += $scValidAmount;
                } else {
                    $sc->montant = 0;
                    $sc->commission_epsilon = 0;
                    $sc->montant_vendeur = 0;
                    $sc->delivery_code = null;
                    $sc->delivery_token = null;
                    $sc->statut = 'remboursee';
                    $sc->save();
                }
            }

            // Vider le panier du client
            Panier::where('user_id', $lockedCommande->client_id)->delete();

            $lockedCommande->statut = $activeSubOrders->isEmpty() ? 'remboursee' : 'payee';
            $lockedCommande->payee_at = now();

            if (!$lockedCommande->email_envoye && $activeSubOrders->isNotEmpty()) {
                $lockedCommande->email_envoye = true;
                $shouldSendEmail = true;
            }

            $lockedCommande->save();

            // Enregistrer dans le journal les écritures des sous-commandes validées
            if ($activeSubOrders->isNotEmpty()) {
                LedgerService::enregistrerPaiementConfirme($lockedCommande, $activeSubOrders);
            }

            DB::afterCommit(function () use ($lockedCommande, $outOfStockNotices, $shouldSendEmail) {
                if ($shouldSendEmail) {
                    self::sendEscrowDeliveryEmail($lockedCommande, $outOfStockNotices);
                }
                self::sendSellerValidationEmails($lockedCommande);
            });

            return [
                'state' => $activeSubOrders->isEmpty() ? 'out_of_stock' : 'paid',
                'commande' => $lockedCommande,
                'out_of_stock_notices' => $outOfStockNotices,
            ];
        });

        // Exécuter d'éventuels remboursements Stripe pour lignes en rupture de stock
        if (!empty($refundQueue) && isset($txResult['commande'])) {
            /** @var Commande $cmd */
            $cmd = $txResult['commande'];
            foreach ($refundQueue as $itemRefund) {
                $refundId = 're_stock_' . $cmd->id . '_' . $itemRefund['item_id'];
                if (!empty($cmd->stripe_payment_intent) && str_starts_with((string) $cmd->stripe_payment_intent, 'pi_')) {
                    try {
                        $stripeRes = StripeService::refund(
                            $cmd,
                            (int) $itemRefund['amount'],
                            'stock_refund_cmd_' . $cmd->id . '_item_' . $itemRefund['item_id'],
                            'requested_by_customer'
                        );
                        $refundId = $stripeRes['refund_id'];
                    } catch (\Throwable $e) {
                        Log::error('Échec remboursement auto rupture stock commande #' . $cmd->id . ' : ' . $e->getMessage());
                    }
                }

                $remb = Remboursement::create([
                    'sous_commande_id' => $itemRefund['sous_commande_id'],
                    'user_id' => $cmd->client_id,
                    'montant' => (int) $itemRefund['amount'],
                    'stripe_refund_id' => $refundId,
                    'motif' => $itemRefund['reason'],
                    'statut' => 'traite',
                    'legacy' => false,
                ]);

                $scObj = SousCommande::with('commande')->find($itemRefund['sous_commande_id']);
                if ($scObj) {
                    DB::transaction(function () use ($scObj, $remb) {
                        LedgerService::enregistrerRemboursement($scObj, $remb, true);
                    });
                }
            }
        }

        if ($shouldSendEmail && isset($txResult['commande'])) {
            // Déjà planifié dans DB::afterCommit() ci-dessus après commit atomique.
        }

        return $txResult;
    }

    /**
     * Envoie à chaque vendeur concerné son propre e-mail contenant uniquement sa sous-commande
     * et son lien de validation livreur (sans code 6 chiffres, ni QR, ni contact client, ni autre vendeur).
     * vendeur_notifie_at n'est renseigné qu'après un envoi réussi (jusqu'à 3 tentatives).
     */
    public static function sendSellerValidationEmails(Commande $commande): void
    {
        if ($commande->legacy) {
            return;
        }

        $commande->loadMissing(['client', 'sousCommandes.vendeur', 'sousCommandes.items.annonce']);

        foreach ($commande->sousCommandes as $sc) {
            self::sendSellerValidationEmailForSubOrder($sc, false);
        }
    }

    /**
     * Envoie (avec 3 tentatives automatiques) l'e-mail de validation livreur pour une sous-commande.
     * Renseigne vendeur_notifie_at uniquement après confirmation de l'envoi SMTP/Mailer.
     */
    public static function sendSellerValidationEmailForSubOrder(SousCommande $sc, bool $forceResend = false): bool
    {
        if ($sc->legacy || !in_array($sc->statut, ['en_preparation', 'en_livraison'], true) || empty($sc->delivery_token)) {
            return false;
        }

        $sc->loadMissing(['commande.client', 'vendeur', 'items.annonce']);
        $commande = $sc->commande;
        $vendeur = $sc->vendeur;

        if (!$commande || $commande->legacy || !$vendeur || empty($vendeur->email)) {
            return false;
        }

        if (!$forceResend && SousCommande::where('id', $sc->id)->whereNotNull('vendeur_notifie_at')->exists()) {
            return false;
        }

        $buyerName = $sc->fullBuyerName();
        $vendeurName = trim(($vendeur->prenom ?? '') . ' ' . ($vendeur->nom ?? '')) ?: __('Vendeur TogoTroc');
        $validationUrl = $sc->validationUrl();
        if (!$validationUrl) {
            return false;
        }

        $lastError = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                Mail::to($vendeur->email, $vendeurName)->send(
                    new \App\Mail\LienValidationMail($commande, $sc, $vendeurName, $buyerName, $validationUrl)
                );

                SousCommande::where('id', $sc->id)->update(['vendeur_notifie_at' => now()]);

                return true;
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('Tentative ' . $attempt . '/3 échouée pour LienValidationMail', [
                    'reference' => $commande->reference,
                    'error' => $lastError,
                ]);
            }
        }

        Log::error('Échec définitif envoi LienValidationMail après 3 tentatives', [
            'reference' => $commande->reference,
            'error' => $lastError,
        ]);

        return false;
    }

    /**
     * Envoie au vendeur l'e-mail post-validation (« Virement en cours » si RIB présent, sinon invitation Mes infos).
     * Idempotent grâce à virement_en_cours_notifie_at (3 tentatives).
     */
    public static function sendVirementEnCoursEmail(int $sousCommandeId, ?int $payoutId = null): bool
    {
        $sc = SousCommande::with(['commande.client', 'vendeur'])->find($sousCommandeId);
        if (!$sc || $sc->legacy || !is_null($sc->virement_en_cours_notifie_at)) {
            return false;
        }

        $vendeur = $sc->vendeur;
        $commande = $sc->commande;
        if (!$vendeur || empty($vendeur->email) || !$commande) {
            return false;
        }

        $payout = $payoutId ? \App\Models\Payout::find($payoutId) : null;
        $hasRib = (bool) $payout;
        $maskedRib = $payout ? $payout->maskedRibSnapshot() : null;
        $vendeurName = trim(($vendeur->prenom ?? '') . ' ' . ($vendeur->nom ?? '')) ?: __('Vendeur TogoTroc');
        $buyerName = $sc->fullBuyerName();
        $appUrl = rtrim((string) config('app.url'), '/');
        $mesInfosUrl = ($appUrl !== '' ? $appUrl : url('/')) . '/dashboard/mes-infos';

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                Mail::to($vendeur->email, $vendeurName)->send(
                    new \App\Mail\VirementEnCoursMail(
                        $vendeurName,
                        $buyerName,
                        $commande->reference,
                        (int) $sc->montant_vendeur,
                        $hasRib,
                        $maskedRib,
                        $mesInfosUrl
                    )
                );

                SousCommande::where('id', $sc->id)->update(['virement_en_cours_notifie_at' => now()]);

                return true;
            } catch (\Throwable $e) {
                Log::warning('Tentative ' . $attempt . '/3 échouée pour VirementEnCoursMail', [
                    'reference' => $commande->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return false;
    }

    /**
     * Envoie au vendeur la confirmation que son virement bancaire a été marqué payé par l'admin.
     * Idempotent grâce à payouts.notification_payee_at (3 tentatives).
     */
    public static function sendVirementEffectueEmail(int $payoutId): bool
    {
        $payout = \App\Models\Payout::with('user')->find($payoutId);
        if (!$payout || $payout->statut !== 'paye' || !is_null($payout->notification_payee_at)) {
            return false;
        }

        $vendeur = $payout->user;
        if (!$vendeur || empty($vendeur->email)) {
            return false;
        }

        $vendeurName = trim(($vendeur->prenom ?? '') . ' ' . ($vendeur->nom ?? '')) ?: __('Vendeur TogoTroc');
        $maskedRib = $payout->maskedRibSnapshot();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                Mail::to($vendeur->email, $vendeurName)->send(
                    new \App\Mail\VirementEffectueMail($payout, $vendeurName, $maskedRib)
                );

                \App\Models\Payout::where('id', $payout->id)->update(['notification_payee_at' => now()]);

                return true;
            } catch (\Throwable $e) {
                Log::warning('Tentative ' . $attempt . '/3 échouée pour VirementEffectueMail', [
                    'payout_id' => $payout->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return false;
    }

    /**
     * Envoie l'unique e-mail récapitulatif :
     * - QR Code en pièce jointe inline (CID, encodant uniquement le code à 6 chiffres) en haut
     * - Code à 6 chiffres en bas
     * - Reçu PDF joint en pièce jointe
     */
    public static function sendEscrowDeliveryEmail(Commande $commande, array $outOfStockNotices = []): void
    {
        try {
            $commande->loadMissing(['client', 'sousCommandes.vendeur', 'sousCommandes.items.annonce']);
            $client = $commande->client;
            if (!$client || empty($client->email)) {
                return;
            }

            $activeSubOrders = $commande->sousCommandes->filter(
                fn (SousCommande $sc) => $sc->statut === 'en_preparation' && !empty($sc->delivery_code)
            );

            if ($activeSubOrders->isEmpty()) {
                return;
            }

            $pdfBinary = ReceiptPdfService::renderBinary($commande);
            $qrBinaries = [];
            foreach ($activeSubOrders as $sc) {
                $qrBinaries[$sc->id] = QrCodeService::generatePngBinary((string) $sc->delivery_code, 7, 3);
            }

            $totalFmt = number_format((int) $commande->montant_total, 0, ',', ' ');
            $clientName = htmlspecialchars(trim("{$client->prenom} {$client->nom}"));
            $noticesHtml = '';
            if (!empty($outOfStockNotices)) {
                $noticesItems = implode('', array_map(fn ($n) => '<li>' . htmlspecialchars($n) . '</li>', $outOfStockNotices));
                $noticesHtml = "<div style=\"margin:16px 0;padding:12px 16px;border-radius:12px;background:#fff7ed;border:1px solid #fdba74;color:#9a3412;font-size:12px;\"><strong>Information stock :</strong><ul style=\"margin:6px 0 0 18px;\">{$noticesItems}</ul></div>";
            }

            Mail::send([], [], function ($message) use ($client, $clientName, $commande, $activeSubOrders, $qrBinaries, $pdfBinary, $totalFmt, $noticesHtml) {
                $blocsVendeurs = '';

                foreach ($activeSubOrders as $sc) {
                    $vendeurName = $sc->vendeur
                        ? htmlspecialchars(trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}"))
                        : 'Vendeur TogoTroc';
                    $montantFmt = number_format((int) $sc->montant, 0, ',', ' ');
                    $cid = $message->embedData($qrBinaries[$sc->id], "qr-sc-{$sc->id}.png", 'image/png');

                    $lignesHtml = '';
                    foreach ($sc->items as $item) {
                        $titre = htmlspecialchars((string) ($item->annonce?->titre ?? ('Article #' . $item->annonce_id)));
                        $prixLigne = number_format((int) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ');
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
                                Vendeur : {$vendeurName}
                            </span>
                            <h3 style=\"margin:12px 0 6px 0;font-size:16px;color:#0A1128;font-weight:800;\">1. QR Code de réception (à faire scanner au livreur)</h3>
                            <div style=\"margin:12px auto;display:inline-block;padding:12px;background:#ffffff;border-radius:16px;border:2px solid #10B981;\">
                                <img src=\"{$cid}\" alt=\"QR Code de livraison\" width=\"180\" height=\"180\" style=\"display:block;margin:0 auto;\" />
                            </div>
                            <p style=\"margin:4px 0 0 0;font-size:11px;color:#64748b;\">{$commande->reference} • Montant sous séquestre : <strong>{$montantFmt} FCFA</strong></p>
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
                                ⚠️ <strong>Consigne de sécurité :</strong> Ne communiquez ce code (et ne présentez le QR Code) au livreur <strong>qu'au moment exact où vous recevez votre colis en main propre</strong>. Ce code libère les fonds au vendeur.
                            </p>
                        </div>
                    </div>";
                }

                $html = "
                <div style=\"font-family:'Plus Jakarta Sans',Arial,sans-serif;max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;overflow:hidden;\">
                    <div style=\"background:#0A1128;padding:28px 24px;text-align:center;\">
                        <h1 style=\"color:#ffffff;margin:0;font-size:22px;font-weight:800;\">TogoTroc Marketplace • Paiement Séquestre Confirmé</h1>
                        <p style=\"color:#10B981;margin:6px 0 0 0;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;\">Commande {$commande->reference} • {$totalFmt} FCFA</p>
                    </div>
                    <div style=\"padding:28px 24px;\">
                        <p style=\"font-size:14px;color:#1e293b;line-height:1.6;\">Bonjour <strong>{$clientName}</strong>,</p>
                        <p style=\"font-size:13.5px;color:#475569;line-height:1.6;\">
                            Votre paiement par carte bancaire de <strong>{$totalFmt} FCFA</strong> a été validé et placé <strong>sous séquestre sécurisé TogoTroc</strong>. Vous trouverez ci-dessous, pour chaque commande vendeur, le <strong>QR Code en haut</strong> et le <strong>code à 6 chiffres en bas</strong>, ainsi que votre reçu PDF en pièce jointe :
                        </p>
                        {$noticesHtml}
                        {$blocsVendeurs}
                    </div>
                </div>";

                $message->to($client->email, $clientName)
                    ->subject("🔒 Code, QR & Reçu PDF TogoTroc • Commande {$commande->reference}")
                    ->html($html)
                    ->attachData($pdfBinary, "Recu-TogoTroc-{$commande->reference}.pdf", [
                        'mime' => 'application/pdf',
                    ]);
            });
        } catch (\Throwable $e) {
            Log::error('Erreur envoi email QR code & PDF commande ' . $commande->reference . ' : ' . $e->getMessage());
        }
    }
}
