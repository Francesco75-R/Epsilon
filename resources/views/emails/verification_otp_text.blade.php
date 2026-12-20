TogoTroc Marketplace — {!! __("Vérification de votre compte") !!}

{!! __("Bonjour :prenom,", ['prenom' => $prenom]) !!}

@if($contexte === 'activation')
{!! __("Voici votre code pour activer votre compte TogoTroc Marketplace :") !!}
@elseif($contexte === 'renvoi')
{!! __("Voici votre nouveau code de vérification pour votre compte TogoTroc Marketplace :") !!}
@else
{!! __("Voici votre code pour confirmer votre adresse e-mail sur TogoTroc Marketplace :") !!}
@endif

{!! __("Code de vérification : :code", ['code' => $otp]) !!}

{!! __("Ce code est valable pendant 15 minutes.") !!}

{!! __("Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail.") !!}
