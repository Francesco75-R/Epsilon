<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#00704f">
    <meta property="og:site_name" content="TogoTroc">
    <title>@yield('title', __('TogoTroc Togo - Petites Annonces en Ligne'))</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- CSS TogoTroc -->
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <script>
        window.T = Object.assign(window.T || {}, {
            'Attention': @js(__('Attention')),
            'Succès': @js(__('Succès')),
            'Erreur': @js(__('Erreur')),
            'Information': @js(__('Information')),
            'Fermer': @js(__('Fermer'))
        });
        window.t = window.t || function (cle, params) {
            var texte = (window.T && window.T[cle]) || cle;
            if (params) {
                Object.keys(params).forEach(function (k) {
                    texte = texte.split(':' + k).join(params[k]);
                });
            }
            return texte;
        };
    </script>
</head>
<body>

    <!-- Sélecteur de langue compact -->
    @php
        $authLoc = app()->getLocale();
        $authLangs = [
            'fr' => '🇫🇷 FR',
            'en' => '🇬🇧 EN',
            'de' => '🇩🇪 DE',
            'es' => '🇪🇸 ES',
            'zh' => '🇨🇳 ZH',
        ];
    @endphp
    <div style="position: fixed; top: 18px; right: 20px; z-index: 60;">
        <select aria-label="{{ __('Changer de langue') }}"
                onchange="window.location.href=this.value"
                style="appearance: none; background: rgba(255,255,255,0.92); backdrop-filter: blur(8px); border: 1px solid #cbd5e1; color: #0f172a; font-family: inherit; font-size: 12px; font-weight: 700; padding: 7px 14px; border-radius: 9999px; cursor: pointer; box-shadow: 0 4px 12px rgba(10,17,40,0.08);">
            @foreach($authLangs as $locCode => $locLabel)
                <option value="{{ route('lang.switch', ['locale' => $locCode]) }}" {{ $authLoc === $locCode ? 'selected' : '' }}>
                    {{ $locLabel }}
                </option>
            @endforeach
        </select>
    </div>

    <!-- Conteneur pour notifications Toast -->
    <div class="toast-container" id="toast-container"></div>

    <!-- Zone principale -->
    <main>
        @yield('content')
    </main>

    <!-- JS TogoTroc -->
    <script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>