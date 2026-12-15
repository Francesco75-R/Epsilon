<!-- ================================================================= -->
<!-- FOOTER PRINCIPAL (Moderne, Aéré, Harmonieux & Professionnel)      -->
<!-- ================================================================= -->
<footer class="w-full bg-slate-900 text-slate-300 mt-20 border-t border-slate-800">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20">

        <!-- Grille principale à 5 colonnes sur desktop, 2 sur tablette, 1 sur mobile -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 lg:gap-12 mb-16">

            <!-- Colonne 1 : Identité & Marque Epsilon -->
            <div class="lg:col-span-1">
                <div class="flex items-center gap-3 mb-4">
                    <svg class="h-8 w-auto object-contain" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="100" height="100" rx="24" fill="#0A1128" />
                        <path d="M30 35H66C66 35 66 35 66 35C66 37.7614 63.7614 40 61 40H44V49H57C59.7614 49 62 51.2386 62 54C62 56.7614 59.7614 59 57 59H44V68H66C68.7614 68 71 70.2386 71 73C71 75.7614 68.7614 78 66 78H35C31.134 78 28 74.866 28 71V40C28 37.2386 30 35 30 35Z" fill="#FFFFFF" />
                        <circle cx="70" cy="35" r="11" fill="#10B981" />
                        <g transform="translate(52, 47)">
                            <path d="M0 7H15" stroke="#10B981" stroke-width="5" stroke-linecap="round" />
                            <path d="M10 2L15 7L10 12" stroke="#10B981" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                        </g>
                    </svg>
                    <span class="font-extrabold text-2xl text-white tracking-tight">Epsilon</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-400 mb-6 leading-relaxed">
                    {{ __('La marketplace de référence pour acheter, vendre et échanger en toute sécurité au Togo et dans la sous-région.') }}
                </p>
                <!-- Réseaux sociaux & Liens -->
                <div class="flex items-center gap-2.5">
                    <a class="w-9 h-9 rounded-full bg-slate-800/80 hover:bg-secondary text-slate-300 hover:text-white flex items-center justify-center transition-all cursor-pointer shadow-sm" href="{{ url('/') }}" title="{{ __('Aller sur le site public') }}" aria-label="{{ __('Aller sur le site public') }}">
                        <span class="material-symbols-outlined text-[19px]">public</span>
                    </a>
                    <button type="button" onclick="if (typeof window.partagerEpsilon === 'function') { window.partagerEpsilon(); }" class="w-9 h-9 rounded-full bg-slate-800/80 hover:bg-secondary text-slate-300 hover:text-white flex items-center justify-center transition-all cursor-pointer shadow-sm" title="{{ __('Partager Epsilon') }}" aria-label="{{ __('Partager') }}">
                        <span class="material-symbols-outlined text-[19px]">share</span>
                    </button>
                    <a class="w-9 h-9 rounded-full bg-slate-800/80 hover:bg-secondary text-slate-300 hover:text-white flex items-center justify-center transition-all cursor-pointer shadow-sm" href="mailto:amenouglofrancesco0@gmail.com?subject=Assistance%20Client%20Epsilon" title="{{ __('Contacter l\'assistance par e-mail') }}" aria-label="{{ __('Contacter l\'assistance par e-mail') }}">
                        <span class="material-symbols-outlined text-[19px]">mail</span>
                    </a>
                    <a class="w-9 h-9 rounded-full bg-slate-800/80 hover:bg-[#10B981] text-emerald-400 hover:text-white flex items-center justify-center transition-all cursor-pointer shadow-sm hover:shadow-[0_0_14px_rgba(16,185,129,0.5)]" href="https://wa.me/22870756785?text=Bonjour%20l'assistance%20Epsilon,%20j'ai%20besoin%20d'aide." target="_blank" rel="noopener noreferrer" title="{{ __('Assistance WhatsApp') }} (+228 70 75 67 85)" aria-label="{{ __('Assistance WhatsApp') }}">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.46 0 .1 5.36.1 11.96c0 2.11.55 4.17 1.6 5.98L0 24l6.23-1.63a11.9 11.9 0 0 0 5.83 1.49h.01c6.6 0 11.96-5.36 11.96-11.96 0-3.19-1.24-6.19-3.51-8.42ZM12.06 21.84h-.01a9.89 9.89 0 0 1-5.04-1.38l-.36-.21-3.7.97.99-3.61-.24-.37a9.87 9.87 0 0 1-1.52-5.28c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.88-9.93 9.88Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Colonne 2 : À propos -->
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">
                    <a class="hover:text-emerald-400 transition-colors" href="{{ route('pages.a-propos') }}">{{ __('À propos') }}</a>
                </h4>
                <ul class="space-y-3">
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.a-propos') }}#qui-sommes-nous">{{ __('Qui sommes-nous ?') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.a-propos') }}#carrieres-recrutement">{{ __('Carrières & Recrutement') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.a-propos') }}#espace-presse">{{ __('Espace Presse') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.a-propos') }}#engagements-rse">{{ __('Engagements RSE & Éthique') }}</a></li>
                </ul>
            </div>

            <!-- Colonne 3 : Sécurité & Conseils -->
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">
                    <a class="hover:text-emerald-400 transition-colors" href="{{ route('pages.securite-conseils') }}">{{ __('Sécurité & Conseils') }}</a>
                </h4>
                <ul class="space-y-3">
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.securite-conseils') }}#conseils-achat">{{ __('Conseils d\'achat sécurisé') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.securite-conseils') }}#eviter-arnaques">{{ __('Éviter les arnaques') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.securite-conseils') }}#garantie-paiement">{{ __('Garantie de paiement') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.securite-conseils') }}#centre-aide-faq">{{ __('Centre d\'aide & FAQ') }}</a></li>
                </ul>
            </div>

            <!-- Colonne 4 : Catégories Populaires -->
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">{{ __('Catégories Populaires') }}</h4>
                <ul class="space-y-3">
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('home', ['categorie' => 'vehicules']) }}#listing-feed">{{ __('Véhicules d\'occasion') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('home', ['categorie' => 'immobilier']) }}#listing-feed">{{ __('Immobilier & Terrains') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('home', ['categorie' => 'electronique']) }}#listing-feed">{{ __('Électronique') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('home', ['categorie' => 'mode-beaute']) }}#listing-feed">{{ __('Mode & Beauté') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('home', ['categorie' => 'services']) }}#listing-feed">{{ __('Services') }}</a></li>
                </ul>
            </div>

            <!-- Colonne 5 : Contact & Protection Acheteur -->
            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">{{ __('Assistance & Confiance') }}</h4>
                <ul class="space-y-3 mb-6">
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="{{ route('pages.securite-conseils') }}#centre-aide-faq">{{ __('Support client 7j/7') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="https://wa.me/22870756785?text={{ rawurlencode(__('Bonjour Epsilon, je souhaite vous proposer une idée de développement : ')) }}" target="_blank" rel="noopener noreferrer">{{ __('Nous fournir des idées de développement') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors" href="https://wa.me/22870756785" target="_blank" rel="noopener noreferrer">{{ __('Nous contacter') }}</a></li>
                    <li><a class="text-xs sm:text-sm text-slate-400 hover:text-white transition-colors flex items-center gap-1.5" href="{{ route('admin.login') }}" title="{{ __('Connexion sécurisée administration') }}">
                            <span class="material-symbols-outlined text-[20px]">key</span>
                            <span>{{ __('Connexion sécurisée') }}</span>
                        </a></li>
                </ul>

                <!-- Badge Protection Acheteur -->
                <div class="p-4 bg-slate-800/80 rounded-2xl border border-slate-700">
                    <span class="text-xs font-bold text-secondary-fixed flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">verified_user</span> {{ __('Protection Acheteur') }}
                    </span>
                    <p class="text-[11px] text-slate-400 mt-1 leading-normal">
                        {{ __('Transactions vérifiées et fonds sécurisés jusqu\'à confirmation de la remise en main propre.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Sous-footer : Devises, Droits & Mentions Légales -->
        <div class="pt-8 border-t border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <!-- Sélecteur de pays/devise -->
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-1.5 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700">
                    <span class="material-symbols-outlined text-[16px] text-slate-400">language</span>
                    <select class="bg-transparent border-none outline-none text-xs text-slate-300 cursor-pointer" aria-label="{{ __('Devise et région') }}">
                        <option class="bg-slate-900 text-white" value="tg">Togo (XOF - FCFA)</option>
                        <option class="bg-slate-900 text-white" value="fr">France (EUR - €)</option>
                        <option class="bg-slate-900 text-white" value="bj">Bénin (XOF - FCFA)</option>
                        <option class="bg-slate-900 text-white" value="ci">Côte d'Ivoire (XOF - FCFA)</option>
                    </select>
                </div>
                <p>© {{ date('Y') }} Epsilon Marketplace. {{ __('Tous droits réservés.') }}</p>
            </div>

            <!-- Liens légaux -->
            <div class="flex flex-wrap items-center gap-5">
                <a class="hover:text-white transition-colors" href="#">{{ __('CGU') }}</a>
                <a class="hover:text-white transition-colors" href="#">{{ __('Confidentialité') }}</a>
                <a class="hover:text-white transition-colors" href="#">{{ __('Cookies') }}</a>
                <a class="hover:text-white transition-colors" href="#">{{ __('Mentions légales') }}</a>
            </div>
        </div>
    </div>
</footer>
