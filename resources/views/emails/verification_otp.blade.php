<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __("Vérification de votre compte") }}</title>
</head>
<body style="font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f8fafc;margin:0;padding:24px;color:#0f172a;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
        <div style="background:#0A1128;padding:24px;text-align:center;">
            <div style="display:inline-block;background:#ffffff;border-radius:12px;padding:8px 16px;margin-bottom:8px;">
                <span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:#00704f;margin-right:6px;vertical-align:middle;"></span><span style="font-size:20px;font-weight:800;color:#0A1128;vertical-align:middle;">Togo</span><span style="display:inline-block;background:#00704f;color:#ffffff;font-size:18px;font-weight:800;padding:2px 9px;border-radius:999px;margin-left:3px;vertical-align:middle;">Troc</span>
                <div style="font-size:9px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#475569;margin-top:4px;">MARKETPLACE</div>
            </div>
            <p style="color:#10B981;margin:6px 0 0 0;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;">
                {{ __("Vérification de votre compte") }}
            </p>
        </div>

        <div style="padding:28px;">
            <p style="font-size:15px;color:#1e293b;margin-top:0;">
                {{ __("Bonjour :prenom,", ['prenom' => $prenom]) }}
            </p>

            <p style="font-size:14px;color:#475569;line-height:1.6;">
                @if($contexte === 'activation')
                    {{ __("Voici votre code pour activer votre compte TogoTroc Marketplace :") }}
                @elseif($contexte === 'renvoi')
                    {{ __("Voici votre nouveau code de vérification pour votre compte TogoTroc Marketplace :") }}
                @else
                    {{ __("Voici votre code pour confirmer votre adresse e-mail sur TogoTroc Marketplace :") }}
                @endif
            </p>

            <div style="text-align:center;margin:26px 0;">
                <span style="display:inline-block;font-size:30px;font-weight:800;letter-spacing:8px;color:#006c4a;background:#ecfdf5;border:2px dashed #10b981;padding:14px 28px;border-radius:12px;">{{ $otp }}</span>
            </div>

            <p style="font-size:13px;color:#64748b;line-height:1.5;margin-bottom:8px;">
                {{ __("Ce code est valable pendant 15 minutes.") }}
            </p>

            <p style="font-size:12.5px;color:#94a3b8;line-height:1.5;margin:0;">
                {{ __("Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail.") }}
            </p>
        </div>
    </div>
</body>
</html>
