@extends('layouts.acueil')

@section('title', __('À propos') . ' | TogoTroc Marketplace')

@push('styles')
<style>
    html { scroll-behavior: smooth; }
    .info-section { scroll-margin-top: 6.5rem; }
</style>
@endpush

@section('content')
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-12">

    {{-- En-tête & Sommaire rapide --}}
    <header class="rounded-3xl bg-primary text-white p-7 sm:p-10 shadow-lg border border-slate-800 space-y-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-bold uppercase tracking-wider">
            <span class="material-symbols-outlined text-[16px]">verified</span>
            <span>{{ __('À propos') }}</span>
        </div>
        <div class="space-y-3 max-w-3xl">
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                {{ __('Bâtir la confiance numérique pour le commerce au Togo et en Afrique de l\'Ouest') }}
            </h1>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                {{ __('Découvrez la mission de TogoTroc, son fondateur, nos opportunités de carrière, notre espace presse et nos engagements responsables.') }}
            </p>
        </div>

        <nav aria-label="{{ __('Accès rapide') }}" class="flex flex-wrap gap-2.5 pt-2">
            <a href="#qui-sommes-nous" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Qui sommes-nous ?') }}
            </a>
            <a href="#carrieres-recrutement" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Carrières & Recrutement') }}
            </a>
            <a href="#espace-presse" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Espace Presse') }}
            </a>
            <a href="#engagements-rse" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Engagements RSE & Éthique') }}
            </a>
        </nav>
    </header>

    {{-- 1. Qui sommes-nous ? --}}
    <section id="qui-sommes-nous" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">groups</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Qui sommes-nous ?') }}
            </h2>
        </div>

        <div class="space-y-4 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            <p>
                {{ __('TogoTroc est une marketplace et plateforme de petites annonces nouvelle génération conçue au Togo pour sécuriser les échanges commerciaux entre particuliers et professionnels au Togo et dans la sous-région ouest-africaine. Chaque transaction repose sur un cadre fiable : vérification préalable des vendeurs, messagerie intégrée, paiement sous séquestre et confirmation de remise par QR code ou code unique à 6 chiffres.') }}
            </p>
        </div>

        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[22px]">school</span>
                <h3 class="text-base sm:text-lg font-bold text-primary dark:text-white">
                    {{ __('Le fondateur : Gil Francesco AMENOUGLO') }}
                </h3>
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('TogoTroc a été fondée et développée par Gil Francesco AMENOUGLO, jeune ingénieur en développement d\'applications ayant achevé son parcours de Licence en Développement d\'Applications à l\'École Supérieure des Affaires (ESA) à Lomé.') }}
            </p>
            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('Sa vision technologique est claire : mettre le génie logiciel et le développement web et mobile au service de la confiance numérique, de l\'inclusion économique et de la modernisation durable du commerce local.') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[26px]">verified_user</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Confiance vérifiée') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Contrôle d\'identité des vendeurs avant la mise en ligne et transparence des évaluations laissées par les acheteurs.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[26px]">lock</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Transactions protégées') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Paiement sécurisé sous séquestre avec déblocage des fonds uniquement après validation de la remise en main propre.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[26px]">devices</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Accessibilité mobile & web') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Une interface rapide, adaptée aux smartphones comme aux ordinateurs, et disponible en 5 langues.') }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. Carrières & Recrutement --}}
    <section id="carrieres-recrutement" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">work</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Carrières & Recrutement') }}
            </h2>
        </div>

        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ __('Chez TogoTroc, nous cultivons l\'innovation pragmatique et l\'exigence technique pour accompagner la croissance du commerce numérique au Togo et en Afrique de l\'Ouest. Nous collaborons avec des profils curieux, rigoureux et motivés par l\'impact réel sur le terrain.') }}
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Développeurs & Ingénieurs d\'Applications') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Profils ayant terminé un parcours Licence en Développement d\'Applications (ou équivalent en génie logiciel), maîtrisant le développement web full-stack (PHP/Laravel, JavaScript, bases de données relationnelles, APIs et sécurité applicative) et soucieux de la qualité du code et de l\'expérience utilisateur.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Stages & Jeunes Talents') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Accompagnement d\'étudiants passionnés par le numérique, le design UI/UX et la cybersécurité souhaitant contribuer à un produit concret en production.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Modération, Support & Ambassadeurs terrain') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Profils dédiés à la vérification des annonces, à l\'assistance quotidienne des utilisateurs et au déploiement de la plateforme auprès des commerçants locaux.') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <a href="https://wa.me/22870756785?text={{ rawurlencode(__('Bonjour TogoTroc, je souhaite transmettre ma candidature / mon portfolio : ')) }}"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-secondary hover:bg-emerald-700 text-white text-sm font-bold transition-colors">
                <span class="material-symbols-outlined text-[19px]">chat</span>
                <span>{{ __('Postuler sur WhatsApp') }}</span>
            </a>
            <a href="mailto:amenouglofrancesco0@gmail.com?subject={{ rawurlencode(__('Candidature TogoTroc Marketplace')) }}"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-primary dark:text-white text-sm font-bold transition-colors">
                <span class="material-symbols-outlined text-[19px]">mail</span>
                <span>{{ __('Envoyer ma candidature par e-mail') }}</span>
            </a>
        </div>
    </section>

    {{-- 3. Espace Presse --}}
    <section id="espace-presse" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">newspaper</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Espace Presse') }}
            </h2>
        </div>

        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ __('Vous êtes journaliste, média technologique, blogueur ou partenaire institutionnel ? Retrouvez ici les repères essentiels sur TogoTroc et nos coordonnées directes pour toute demande d\'information ou d\'interview.') }}
        </p>

        <div class="space-y-3">
            <h3 class="text-base font-bold text-primary dark:text-white">{{ __('Ce qui distingue TogoTroc') }}</h3>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <li class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                    <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[18px] mt-0.5">check_circle</span>
                    <span>{{ __('Plateforme conçue à Lomé pour les réalités du commerce togolais et ouest-africain.') }}</span>
                </li>
                <li class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                    <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[18px] mt-0.5">check_circle</span>
                    <span>{{ __('Vérification d\'identité des vendeurs obligatoire avant toute publication d\'annonce.') }}</span>
                </li>
                <li class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                    <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[18px] mt-0.5">check_circle</span>
                    <span>{{ __('Séquestre financier bloquant les fonds jusqu\'à la livraison effective du colis.') }}</span>
                </li>
                <li class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                    <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[18px] mt-0.5">check_circle</span>
                    <span>{{ __('Double validation de remise (QR code + code secret à 6 chiffres) et interface multilingue en 5 langues.') }}</span>
                </li>
            </ul>
        </div>

        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h3 class="text-sm sm:text-base font-bold text-primary dark:text-white">{{ __('Kit & Contact Presse') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Le logo officiel TogoTroc, des captures d\'écran haute résolution et le dossier de présentation sont disponibles sur simple demande.') }}
                </p>
            </div>
            <a href="https://wa.me/22870756785?text={{ rawurlencode(__('Bonjour TogoTroc, demande presse / partenariat : ')) }}"
               target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-primary dark:bg-emerald-600 hover:opacity-90 text-white text-xs sm:text-sm font-bold whitespace-nowrap transition-opacity">
                <span class="material-symbols-outlined text-[18px]">campaign</span>
                <span>{{ __('Contacter le pôle presse') }}</span>
            </a>
        </div>
    </section>

    {{-- 4. Engagements RSE & Éthique --}}
    <section id="engagements-rse" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">eco</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Engagements RSE & Éthique') }}
            </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Lutte contre la cybercriminalité et les arnaques en ligne') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Protection active des consommateurs grâce au contrôle rigoureux des vendeurs et à la traçabilité complète des échanges sur la plateforme.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Économie circulaire et consommation responsable') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Encouragement de la seconde vie des produits (électronique, véhicules, mode, équipements) pour réduire le gaspillage et soutenir le pouvoir d\'achat local.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Inclusion numérique et soutien aux jeunes entrepreneurs') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Offrir aux commerçants, artisans et jeunes vendeurs togolais un outil professionnel crédible pour développer leur activité sans barrière technique.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Éthique et protection des données') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Respect strict de la confidentialité des utilisateurs et transparence totale sur les règles qui encadrent chaque transaction.') }}
                </p>
            </div>
        </div>
    </section>

</div>
@endsection
