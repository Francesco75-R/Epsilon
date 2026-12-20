@extends('layouts.acueil')

@section('title', __('Sécurité & Conseils') . ' | TogoTroc Marketplace')

@push('styles')
<style>
    html { scroll-behavior: smooth; }
    .info-section { scroll-margin-top: 6.5rem; }
    details.faq-item > summary { list-style: none; }
    details.faq-item > summary::-webkit-details-marker { display: none; }
    details.faq-item[open] .faq-chevron { transform: rotate(180deg); }
</style>
@endpush

@section('content')
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-12">

    {{-- En-tête & Navigation rapide --}}
    <header class="rounded-3xl bg-primary text-white p-7 sm:p-10 shadow-lg border border-slate-800 space-y-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-bold uppercase tracking-wider">
            <span class="material-symbols-outlined text-[16px]">shield</span>
            <span>{{ __('Sécurité & Conseils') }}</span>
        </div>
        <div class="space-y-3 max-w-3xl">
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                {{ __('Achetez et vendez en toute sérénité sur TogoTroc') }}
            </h1>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                {{ __('Retrouvez nos bonnes pratiques d\'achat, les réflexes anti-arnaques, le fonctionnement de la garantie sous séquestre et les réponses aux questions fréquentes.') }}
            </p>
        </div>

        <nav aria-label="{{ __('Accès rapide') }}" class="flex flex-wrap gap-2.5 pt-2">
            <a href="#conseils-achat" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Conseils d\'achat sécurisé') }}
            </a>
            <a href="#eviter-arnaques" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Éviter les arnaques') }}
            </a>
            <a href="#garantie-paiement" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Garantie de paiement') }}
            </a>
            <a href="#centre-aide-faq" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-emerald-600 text-white text-xs sm:text-sm font-semibold transition-colors">
                {{ __('Centre d\'aide & FAQ') }}
            </a>
        </nav>
    </header>

    {{-- 1. Conseils d'achat sécurisé --}}
    <section id="conseils-achat" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">shopping_bag</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Conseils d\'achat sécurisé') }}
            </h2>
        </div>

        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ __('Suivez ces quatre étapes simples pour effectuer vos achats en toute confiance sur TogoTroc Marketplace.') }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-secondary dark:text-emerald-400">{{ __('Étape 1') }}</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Vérifier le profil du vendeur') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Contrôlez le statut vérifié du vendeur ainsi que sa note moyenne et les avis laissés par les précédents acheteurs avant de commander.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-secondary dark:text-emerald-400">{{ __('Étape 2') }}</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Examiner les photos et la description') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Consultez attentivement les photos réelles, la description détaillée, l\'état indiqué et la disponibilité en stock de l\'article.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-secondary dark:text-emerald-400">{{ __('Étape 3') }}</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Échanger via la messagerie intégrée') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Utilisez exclusivement la messagerie intégrée de TogoTroc pour poser vos questions et conserver une preuve horodatée de vos échanges.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2">
                <span class="text-xs font-extrabold uppercase tracking-wider text-secondary dark:text-emerald-400">{{ __('Étape 4') }}</span>
                <h3 class="font-bold text-primary dark:text-white text-sm sm:text-base">{{ __('Contrôler l\'article à la remise') }}</h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Inspectez soigneusement l\'article lors de la remise en main propre et vérifiez sa conformité avant de valider la réception.') }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. Éviter les arnaques --}}
    <section id="eviter-arnaques" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">warning</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Éviter les arnaques') }}
            </h2>
        </div>

        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ __('Repérez immédiatement les signaux d\'alerte et appliquez ces règles d\'or de vigilance à chaque commande.') }}
        </p>

        <ul class="space-y-3 text-xs sm:text-sm text-slate-700 dark:text-slate-200">
            <li class="flex items-start gap-3 p-4 rounded-2xl bg-red-50/70 dark:bg-red-950/30 border border-red-200/70 dark:border-red-900/50">
                <span class="material-symbols-outlined text-red-600 dark:text-red-400 text-[20px] mt-0.5 flex-shrink-0">block</span>
                <div>
                    <strong class="block text-primary dark:text-white mb-0.5">{{ __('Ne payez jamais en dehors de la plateforme') }}</strong>
                    <span class="text-slate-600 dark:text-slate-300">{{ __('Évitez tout virement direct, transfert mobile isolé ou avance demandée sur une messagerie externe avant la réception de votre article.') }}</span>
                </div>
            </li>
            <li class="flex items-start gap-3 p-4 rounded-2xl bg-red-50/70 dark:bg-red-950/30 border border-red-200/70 dark:border-red-900/50">
                <span class="material-symbols-outlined text-red-600 dark:text-red-400 text-[20px] mt-0.5 flex-shrink-0">qr_code_2</span>
                <div>
                    <strong class="block text-primary dark:text-white mb-0.5">{{ __('Ne communiquez jamais votre code à 6 chiffres ni votre QR code à distance') }}</strong>
                    <span class="text-slate-600 dark:text-slate-300">{{ __('Ne transmettez jamais ce code par téléphone, SMS ou WhatsApp : il déclenche immédiatement le déblocage des fonds et ne doit être présenté qu\'en main propre face au colis vérifié.') }}</span>
                </div>
            </li>
            <li class="flex items-start gap-3 p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-900/50">
                <span class="material-symbols-outlined text-amber-600 dark:text-amber-400 text-[20px] mt-0.5 flex-shrink-0">report</span>
                <div>
                    <strong class="block text-primary dark:text-white mb-0.5">{{ __('Méfiez-vous des offres trop belles ou de l\'urgence artificielle') }}</strong>
                    <span class="text-slate-600 dark:text-slate-300">{{ __('Un prix anormalement bas ou un vendeur qui vous presse de contourner le paiement sécurisé TogoTroc est un signal d\'alerte majeur.') }}</span>
                </div>
            </li>
            <li class="flex items-start gap-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                <span class="material-symbols-outlined text-secondary dark:text-emerald-400 text-[20px] mt-0.5 flex-shrink-0">flag</span>
                <div>
                    <strong class="block text-primary dark:text-white mb-0.5">{{ __('Signalez tout comportement suspect') }}</strong>
                    <span class="text-slate-600 dark:text-slate-300">{{ __('Alertez immédiatement notre équipe de modération depuis l\'annonce concernée ou via le support afin de protéger la communauté.') }}</span>
                </div>
            </li>
        </ul>
    </section>

    {{-- 3. Garantie de paiement --}}
    <section id="garantie-paiement" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">verified_user</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Garantie de paiement') }}
            </h2>
        </div>

        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ __('La Protection Acheteur & Séquestre TogoTroc sécurise l\'intégralité de votre règlement jusqu\'à la remise effective de votre commande.') }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                <span class="w-8 h-8 rounded-full bg-secondary text-white font-extrabold text-sm inline-flex items-center justify-center">1</span>
                <h3 class="font-bold text-primary dark:text-white text-sm">{{ __('Commande & blocage sécurisé') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('L\'acheteur règle sa commande en ligne ; l\'argent est placé sous séquestre sécurisé et n\'est pas versé immédiatement au vendeur.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                <span class="w-8 h-8 rounded-full bg-secondary text-white font-extrabold text-sm inline-flex items-center justify-center">2</span>
                <h3 class="font-bold text-primary dark:text-white text-sm">{{ __('Préparation & expédition sereine') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Le vendeur reçoit la confirmation que les fonds sont bloqués et disponibles, puis prépare la livraison en toute sérénité.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                <span class="w-8 h-8 rounded-full bg-secondary text-white font-extrabold text-sm inline-flex items-center justify-center">3</span>
                <h3 class="font-bold text-primary dark:text-white text-sm">{{ __('Vérification & validation à la remise') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('À la livraison, l\'acheteur contrôle l\'article puis confirme la réception grâce à son QR code ou son code secret à 6 chiffres.') }}
                </p>
            </div>
            <div class="rounded-2xl p-5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                <span class="w-8 h-8 rounded-full bg-secondary text-white font-extrabold text-sm inline-flex items-center justify-center">4</span>
                <h3 class="font-bold text-primary dark:text-white text-sm">{{ __('Déblocage ou remboursement') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Les fonds sont crédités au vendeur après validation ; en cas de non-livraison ou de problème avéré, l\'acheteur est protégé et remboursé.') }}
                </p>
            </div>
        </div>
    </section>

    {{-- 4. Centre d'aide & FAQ --}}
    <section id="centre-aide-faq" class="info-section rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-9 shadow-sm space-y-6">
        <div class="flex items-center gap-3">
            <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-secondary dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">help</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-primary dark:text-white">
                {{ __('Centre d\'aide & FAQ') }}
            </h2>
        </div>

        <div class="space-y-3">
            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Comment créer et faire valider un compte vendeur sur TogoTroc ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Après votre inscription en tant que membre, rendez-vous dans votre espace personnel pour soumettre votre dossier de vérification d\'identité (pièce d\'identité et selfie). Une fois validé par l\'équipe TogoTroc, votre compte passe au statut vendeur vérifié et vous pouvez publier vos annonces.') }}
                </p>
            </details>

            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Comment fonctionne concrètement le paiement sous séquestre ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Lorsque vous réglez une commande par carte bancaire, le montant est sécurisé par TogoTroc et conservé en attente. Le vendeur est crédité uniquement après la remise de l\'article confirmée par votre QR code ou votre code à 6 chiffres.') }}
                </p>
            </details>

            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Que faire si j\'ai perdu ou n\'ai pas reçu mon code à 6 chiffres ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Vérifiez d\'abord votre dossier courrier indésirable (spam) pour l\'e-mail de confirmation de commande. Vous pouvez également retrouver vos commandes et codes directement depuis la rubrique Mes commandes de votre tableau de bord.') }}
                </p>
            </details>

            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Puis-je annuler une commande ou demander un remboursement ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Si votre commande n\'a pas été livrée dans le délai prévu (72 heures après paiement sans validation de remise), vous pouvez demander un remboursement depuis la section Remboursements de votre espace client. En cas de désaccord, un litige peut être ouvert pour arbitrage par notre équipe.') }}
                </p>
            </details>

            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Comment les vendeurs gèrent-ils leur portefeuille et leurs retraits ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Dès qu\'une livraison est validée, le montant passe en solde disponible dans le portefeuille du vendeur. En enregistrant son RIB dans la rubrique Mes infos, le vendeur reçoit ses versements par virement bancaire traité par l\'équipe TogoTroc.') }}
                </p>
            </details>

            <details class="faq-item rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70 p-4 sm:p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-sm sm:text-base text-primary dark:text-white">
                    <span>{{ __('Comment contacter le support client TogoTroc ?') }}</span>
                    <span class="material-symbols-outlined faq-chevron text-slate-400 transition-transform duration-200 flex-shrink-0">expand_more</span>
                </summary>
                <p class="mt-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ __('Notre équipe d\'assistance est disponible 7j/7 directement sur WhatsApp au +228 70 75 67 85 ou par e-mail pour vous accompagner sur vos commandes, votre compte ou vos retraits.') }}
                </p>
            </details>
        </div>

        <div class="pt-2 flex flex-wrap items-center gap-3">
            <a href="https://wa.me/22870756785" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-secondary hover:bg-emerald-700 text-white text-sm font-bold transition-colors">
                <span class="material-symbols-outlined text-[19px]">support_agent</span>
                <span>{{ __('Contacter le support sur WhatsApp') }}</span>
            </a>
        </div>
    </section>

</div>
@endsection
