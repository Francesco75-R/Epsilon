<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Virement vendeur TogoTroc') }}</title>
</head>
<body style="font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f8fafc;margin:0;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;">
        <div style="background:#0A1128;padding:24px;text-align:center;">
            <div style="display:inline-block;background:#ffffff;border-radius:12px;padding:7px 14px;margin-bottom:10px;">
                <span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:#00704f;margin-right:6px;vertical-align:middle;"></span><span style="font-size:18px;font-weight:800;color:#0A1128;vertical-align:middle;">Togo</span><span style="display:inline-block;background:#00704f;color:#ffffff;font-size:16px;font-weight:800;padding:2px 8px;border-radius:999px;margin-left:3px;vertical-align:middle;">Troc</span>
                <div style="font-size:9px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#475569;margin-top:3px;">MARKETPLACE</div>
            </div>
            <h1 style="color:#ffffff;margin:0;font-size:20px;font-weight:800;">
                {{ $hasRib ? __('Virement en cours de traitement') : __('Fonds disponibles sur votre portefeuille') }}
            </h1>
            <p style="color:#10B981;margin:6px 0 0 0;font-size:12px;font-weight:700;text-transform:uppercase;">
                {{ $reference }} • {{ number_format($montant, 0, ',', ' ') }} FCFA
            </p>
        </div>

        <div style="padding:24px;">
            <p style="font-size:14px;color:#1e293b;margin-top:0;">
                {{ __('Bonjour') }} <strong>{{ $vendeurName }}</strong>,
            </p>

            @if($hasRib)
                <p style="font-size:14px;color:#334155;line-height:1.6;">
                    {{ __('Livraison validée pour :buyer / commande :ref. :amount FCFA vont être virés sur votre compte :rib. Le virement est traité par l\'équipe TogoTroc.', [
                        'buyer' => $buyerName,
                        'ref' => $reference,
                        'amount' => number_format($montant, 0, ',', ' '),
                        'rib' => $maskedRib,
                    ]) }}
                </p>
            @else
                <p style="font-size:14px;color:#334155;line-height:1.6;">
                    {{ __('Livraison validée pour :buyer / commande :ref. :amount FCFA sont disponibles. Ajoutez votre RIB dans Mes infos pour recevoir le virement.', [
                        'buyer' => $buyerName,
                        'ref' => $reference,
                        'amount' => number_format($montant, 0, ',', ' '),
                    ]) }}
                </p>

                <div style="text-align:center;margin:22px 0;">
                    <a href="{{ $mesInfosUrl }}"
                       style="display:inline-block;padding:13px 24px;background:#047857;color:#ffffff;text-decoration:none;font-weight:800;font-size:13.5px;border-radius:12px;">
                        {{ __('Ajouter mon RIB dans Mes infos') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
