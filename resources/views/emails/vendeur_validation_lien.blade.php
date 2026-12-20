<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Nouvelle vente sous séquestre • :ref', ['ref' => $commande->reference]) }}</title>
</head>
<body style="font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f8fafc;margin:0;padding:24px;color:#0f172a;">
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;">
        <div style="background:#0A1128;padding:24px;text-align:center;">
            <div style="display:inline-block;background:#ffffff;border-radius:12px;padding:7px 14px;margin-bottom:10px;">
                <span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:#00704f;margin-right:6px;vertical-align:middle;"></span><span style="font-size:18px;font-weight:800;color:#0A1128;vertical-align:middle;">Togo</span><span style="display:inline-block;background:#00704f;color:#ffffff;font-size:16px;font-weight:800;padding:2px 8px;border-radius:999px;margin-left:3px;vertical-align:middle;">Troc</span>
                <div style="font-size:9px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#475569;margin-top:3px;">MARKETPLACE</div>
            </div>
            <h1 style="color:#ffffff;margin:0;font-size:20px;font-weight:800;">
                {{ __('Nouvelle commande à expédier') }}
            </h1>
            <p style="color:#10B981;margin:6px 0 0 0;font-size:12px;font-weight:700;letter-spacing:0.6px;text-transform:uppercase;">
                {{ $commande->reference }} • {{ number_format((int) $sousCommande->montant_vendeur, 0, ',', ' ') }} FCFA
            </p>
        </div>

        <div style="padding:24px;">
            <p style="font-size:14px;color:#1e293b;margin-top:0;">
                {{ __('Bonjour') }} <strong>{{ $vendeurName }}</strong>,
            </p>
            <p style="font-size:13.5px;color:#334155;line-height:1.6;">
                {{ __('L\'acheteur :buyer vient de régler la commande :ref par carte bancaire. Les fonds sont sécurisés sous séquestre TogoTroc.', [
                    'buyer' => $buyerName,
                    'ref' => $commande->reference,
                ]) }}
            </p>

            <div style="margin:18px 0;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                <div style="font-size:11px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:8px;">
                    {{ __('Articles concernés') }}
                </div>
                <table style="width:100%;border-collapse:collapse;">
                    @foreach($sousCommande->items as $item)
                        <tr>
                            <td style="padding:6px 0;font-size:13px;color:#0f172a;border-bottom:1px solid #e2e8f0;">
                                {{ $item->annonce?->titre ?? __('Article') }} <strong>(x{{ $item->quantite }})</strong>
                            </td>
                            <td style="padding:6px 0;font-size:13px;font-weight:700;color:#0f172a;text-align:right;border-bottom:1px solid #e2e8f0;">
                                {{ number_format((int) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                    @endforeach
                </table>
                <div style="margin-top:10px;text-align:right;font-size:13.5px;font-weight:800;color:#047857;">
                    {{ __('Montant vendeur sous séquestre :') }} {{ number_format((int) $sousCommande->montant_vendeur, 0, ',', ' ') }} FCFA
                </div>
            </div>

            <div style="text-align:center;margin:24px 0 14px 0;">
                <a href="{{ $validationUrl }}"
                   style="display:inline-block;padding:14px 26px;background:#047857;color:#ffffff;text-decoration:none;font-weight:800;font-size:14px;border-radius:12px;">
                    {{ __('Lien de validation livreur') }}
                </a>
            </div>

            <div style="margin:0 0 16px 0;padding:10px 12px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;text-align:center;word-break:break-all;">
                <span style="display:block;font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;margin-bottom:4px;">{{ __('Lien direct') }}</span>
                <span style="font-size:12px;font-family:monospace;color:#0f172a;">{{ $validationUrl }}</span>
            </div>

            <p style="font-size:12.5px;color:#475569;line-height:1.5;background:#ecfdf5;border:1px solid #a7f3d0;padding:12px 14px;border-radius:10px;margin-bottom:0;">
                {{ __('Transmettez ce lien à votre livreur. Il scannera le QR Code du client à la remise.') }}
            </p>
        </div>
    </div>
</body>
</html>
