<?php

namespace App\Services;

use App\Models\Commande;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptPdfService
{
    /**
     * Génère les octets du reçu PDF pour une commande payée.
     * Police DejaVu Sans (gestion complète des accents français) et montants entiers en FCFA sans décimales.
     */
    public static function renderBinary(Commande $commande): string
    {
        $commande->loadMissing(['client', 'sousCommandes.vendeur', 'sousCommandes.items.annonce']);

        $client = $commande->client;
        $clientName = htmlspecialchars(trim(($client?->prenom ?? '') . ' ' . ($client?->nom ?? '')));
        $clientEmail = htmlspecialchars((string) ($client?->email ?? ''));
        $cardLabel = htmlspecialchars($commande->maskedCardLabel());
        $totalFmt = number_format((int) $commande->montant_total, 0, ',', ' ');
        $payeeDate = $commande->payee_at?->format('d/m/Y à H:i') ?? now()->format('d/m/Y à H:i');

        $rowsHtml = '';
        foreach ($commande->sousCommandes as $sc) {
            $vendeurName = $sc->vendeur
                ? htmlspecialchars(trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}"))
                : ('Vendeur #' . $sc->vendeur_id);
            $scTotal = number_format((int) $sc->montant, 0, ',', ' ');

            foreach ($sc->items as $item) {
                $titre = htmlspecialchars((string) ($item->annonce?->titre ?? ('Article #' . $item->annonce_id)));
                $qty = (int) $item->quantite;
                $unit = number_format((int) $item->prix_unitaire, 0, ',', ' ');
                $sub = number_format((int) $item->prix_unitaire * $qty, 0, ',', ' ');

                $rowsHtml .= "
                <tr>
                    <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;font-size:11px;\">
                        <strong>{$titre}</strong><br/>
                        <span style=\"color:#64748b;font-size:10px;\">Vendeur : {$vendeurName} • {$commande->reference}</span>
                    </td>
                    <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;text-align:center;font-size:11px;\">{$qty}</td>
                    <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;text-align:right;font-size:11px;\">{$unit} FCFA</td>
                    <td style=\"padding:8px 10px;border-bottom:1px solid #e2e8f0;text-align:right;font-size:11px;font-weight:bold;\">{$sub} FCFA</td>
                </tr>";
            }

            $rowsHtml .= "
            <tr style=\"background:#f8fafc;\">
                <td colspan=\"3\" style=\"padding:6px 10px;border-bottom:1px solid #cbd5e1;font-size:10px;color:#475569;text-align:right;\">
                    Sous-total vendeur {$vendeurName} ({$commande->reference}) :
                </td>
                <td style=\"padding:6px 10px;border-bottom:1px solid #cbd5e1;font-size:10.5px;font-weight:bold;color:#065f46;text-align:right;\">
                    {$scTotal} FCFA
                </td>
            </tr>";
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    body {
        font-family: "DejaVu Sans", sans-serif;
        color: #0f172a;
        margin: 0;
        padding: 24px;
        font-size: 12px;
    }
    .header {
        background-color: #0A1128;
        color: #ffffff;
        padding: 20px 24px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .badge {
        display: inline-block;
        background-color: #10B981;
        color: #0A1128;
        font-weight: bold;
        font-size: 10px;
        padding: 3px 10px;
        border-radius: 99px;
        text-transform: uppercase;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 14px;
    }
    th {
        background-color: #f1f5f9;
        color: #334155;
        text-align: left;
        padding: 9px 10px;
        font-size: 10px;
        text-transform: uppercase;
        border-bottom: 2px solid #cbd5e1;
    }
</style>
</head>
<body>
    <div class="header">
        <span class="badge">Paiement sécurisé sous séquestre Stripe</span>
        <h1 style="margin:10px 0 4px 0;font-size:20px;">Reçu de Paiement • Epsilon Marketplace</h1>
        <p style="margin:0;font-size:11px;color:#cbd5e1;">Référence commande : <strong>{$commande->reference}</strong> • Date : {$payeeDate}</p>
    </div>

    <table style="margin-bottom:16px;">
        <tr>
            <td style="width:50%;vertical-align:top;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                <strong style="font-size:10px;color:#64748b;text-transform:uppercase;">Client</strong><br/>
                <span style="font-size:12px;font-weight:bold;">{$clientName}</span><br/>
                <span style="font-size:11px;color:#475569;">{$clientEmail}</span>
            </td>
            <td style="width:50%;vertical-align:top;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                <strong style="font-size:10px;color:#64748b;text-transform:uppercase;">Moyen de paiement</strong><br/>
                <span style="font-size:12px;font-weight:bold;">{$cardLabel}</span><br/>
                <span style="font-size:10px;color:#047857;">Protection séquestre active jusqu'à livraison signée</span>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Article & Vendeur</th>
                <th style="text-align:center;">Qté</th>
                <th style="text-align:right;">Prix unitaire</th>
                <th style="text-align:right;">Total</th>
            </tr>
        </thead>
        <tbody>
            {$rowsHtml}
        </tbody>
    </table>

    <div style="margin-top:18px;padding:14px 18px;background:#0A1128;color:#ffffff;border-radius:8px;text-align:right;">
        <span style="font-size:11px;color:#cbd5e1;margin-right:12px;">MONTANT TOTAL PAYÉ :</span>
        <span style="font-size:18px;font-weight:bold;color:#10B981;">{$totalFmt} FCFA</span>
    </div>

    <p style="margin-top:20px;font-size:10px;color:#64748b;text-align:center;">
        Epsilon Marketplace • Les codes de livraison à 6 chiffres et QR Codes figurent dans votre e-mail et dans votre espace « Mes commandes ».
    </p>
</body>
</html>
HTML;

        $pdf = Pdf::loadHTML($html);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->output();
    }
}
