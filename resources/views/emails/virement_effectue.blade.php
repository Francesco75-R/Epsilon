<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Virement effectué') }}</title>
</head>
<body style="font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f8fafc;margin:0;padding:24px;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;">
        <div style="background:#047857;padding:24px;text-align:center;">
            <h1 style="color:#ffffff;margin:0;font-size:20px;font-weight:800;">
                {{ __('Virement bancaire effectué') }}
            </h1>
            <p style="color:#d1fae5;margin:6px 0 0 0;font-size:12px;font-weight:700;text-transform:uppercase;">
                {{ number_format((int) $payout->montant, 0, ',', ' ') }} FCFA
            </p>
        </div>

        <div style="padding:24px;">
            <p style="font-size:14px;color:#1e293b;margin-top:0;">
                {{ __('Bonjour') }} <strong>{{ $vendeurName }}</strong>,
            </p>
            <p style="font-size:14px;color:#334155;line-height:1.6;">
                {{ __(':amount FCFA ont été versés sur votre compte :rib. Référence du virement : :ref.', [
                    'amount' => number_format((int) $payout->montant, 0, ',', ' '),
                    'rib' => $maskedRib,
                    'ref' => $payout->reference_virement,
                ]) }}
            </p>
        </div>
    </div>
</body>
</html>
