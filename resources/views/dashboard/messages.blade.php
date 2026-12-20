@extends('layouts.dashboard', ['activeSection' => 'messages'])

@section('title', __('Messagerie') . ' - TogoTroc Marketplace')

@section('content')
@php
    $me = Auth::user();
    $meId = (int) $me->id;

    $getAdCover = function ($ad) {
        if (!$ad) return asset('photo/default.png');
        $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
        return count($photos) > 0
            ? $ad->photoUrl($photos[0])
            : asset('photo/default.png');
    };

    $getUserPhotoUrl = function ($user) {
        if (!$user || !$user->photo) return null;
        if (str_starts_with($user->photo, 'http')) return $user->photo;

        $disk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk'));
        return $disk->exists($user->photo) ? $disk->url($user->photo) : null;
    };
@endphp

<div class="space-y-5">
    <!-- En-tête de section -->
    <div class="client-glass-panel flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl shadow-lg">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Messagerie') }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                    {{ $conversations->count() }} {{ __('conversation(s)') }}
                </span>
            </div>
            <p class="text-xs client-text-muted mt-1">
                {{ __('Discutez directement avec les acheteurs et vendeurs et mentionnez des articles dans vos échanges.') }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-md transition-all">
            <span class="material-symbols-outlined text-[18px]">storefront</span>
            <span>{{ __('Explorer les annonces') }}</span>
        </a>
    </div>

    @if(!empty($selfContactAttempt))
    <div class="p-4 rounded-2xl bg-amber-500/15 border border-amber-400/35 text-amber-300 text-xs font-semibold flex items-center gap-2.5">
        <span class="material-symbols-outlined text-[19px]">info</span>
        <span>{{ __('Vous êtes le propriétaire de cette annonce ; vous ne pouvez pas démarrer une conversation avec vous-même.') }}</span>
    </div>
    @endif

    <!-- Conteneur 2 colonnes Glassmorphism -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch min-h-[580px]">
        <!-- COLONNE GAUCHE : Liste des conversations -->
        <div class="client-glass-panel lg:col-span-4 rounded-[22px] p-4 shadow-xl flex flex-col max-h-[680px]">
            <div class="pb-3 mb-3 border-b client-border-divider space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold client-text-main flex items-center gap-2">
                        <span class="material-symbols-outlined text-[19px] text-emerald-400">forum</span>
                        <span>{{ __('Conversations') }}</span>
                    </h2>
                    <span class="text-[11px] font-bold client-text-muted">{{ $conversations->sum('unread_count') }} {{ __('non lu(s)') }}</span>
                </div>

                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none client-text-muted text-[17px]">search</span>
                    <input type="text"
                           id="conv-filter-input"
                           oninput="filterConversations(this.value)"
                           placeholder="{{ __('Rechercher un interlocuteur...') }}"
                           class="client-glass-input w-full rounded-xl pl-9 pr-3 py-2 text-xs outline-none focus:border-emerald-400">
                </div>
            </div>

            <div class="flex-1 overflow-y-auto space-y-2 pr-1" id="conversations-list">
                @forelse($conversations as $conv)
                    @php
                        $partner = $conv['partner'];
                        $lastMsg = $conv['last_message'];
                        $unread = (int) ($conv['unread_count'] ?? 0);
                        $isActive = $activePartner && ((int) $activePartner->id === (int) $partner->id);
                        $pInit = strtoupper(
                            mb_substr((string) $partner->prenom, 0, 1, 'UTF-8')
                            . mb_substr((string) $partner->nom, 0, 1, 'UTF-8')
                        );
                        $partnerPhotoUrl = $getUserPhotoUrl($partner);
                    @endphp
                    <a href="{{ route('dashboard.messages', ['user' => $partner->id]) }}"
                       data-partner-name="{{ mb_strtolower("{$partner->prenom} {$partner->nom} {$partner->email}", 'UTF-8') }}"
                       class="conv-item flex items-center justify-between gap-3 p-3 rounded-2xl transition-all {{ $isActive ? 'client-nav-active shadow-md' : 'client-glass-subtle hover:border-emerald-400/40' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($partnerPhotoUrl)
                                <img src="{{ $partnerPhotoUrl }}" alt="{{ $partner->prenom }}" class="w-10 h-10 rounded-full object-cover flex-shrink-0 ring-2 ring-white/20">
                            @else
                                <div class="w-10 h-10 rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-emerald-500/20 text-emerald-400' }} flex items-center justify-center font-bold text-xs flex-shrink-0">
                                    {{ $pInit }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs sm:text-sm font-bold truncate {{ $isActive ? 'text-white' : 'client-text-main' }}">
                                        {{ $partner->prenom }} {{ $partner->nom }}
                                    </span>
                                </div>
                                <p class="text-[11px] truncate mt-0.5 {{ $isActive ? 'text-white/95' : 'client-text-muted' }}">
                                    @if($lastMsg)
                                        {{ (int) $lastMsg->sender_id === $meId ? __('Vous') . ' : ' : '' }}{{ \Illuminate\Support\Str::limit($lastMsg->contenu, 38) }}
                                    @else
                                        {{ __('Nouvelle discussion...') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1 flex-shrink-0">
                            <span class="text-[10px] {{ $isActive ? 'text-white/95' : 'client-text-muted' }}">
                                {{ $conv['last_at'] ? $conv['last_at']->format('H:i') : '' }}
                            </span>
                            @if($unread > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500 text-white shadow">
                                    {{ $unread }}
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="py-12 px-4 text-center space-y-2">
                        <span class="material-symbols-outlined text-4xl client-text-muted opacity-60">chat_bubble_outline</span>
                        <p class="text-xs font-bold client-text-sub">{{ __('Aucune conversation active') }}</p>
                        <p class="text-[11px] client-text-muted leading-relaxed">
                            {{ __('Cliquez sur « Contacter le vendeur » depuis une annonce publique pour démarrer un échange.') }}
                        </p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- COLONNE DROITE : Fil de discussion & Saisie avec Mention d'article -->
        <div class="client-glass-panel lg:col-span-8 rounded-[22px] shadow-xl flex flex-col overflow-hidden max-h-[680px]">
            @if(!$activePartner)
                <div class="flex-1 flex flex-col items-center justify-center p-10 text-center space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[34px]">mark_chat_unread</span>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold client-text-main">{{ __('Votre messagerie TogoTroc') }}</h3>
                        <p class="text-xs client-text-muted max-w-md mt-1 leading-relaxed">
                            {{ __('Sélectionnez une conversation à gauche ou cliquez sur « Contacter le vendeur » sur n\'importe quelle annonce pour négocier directement et mentionner des articles.') }}
                        </p>
                    </div>
                    <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl bg-[#047857] hover:bg-[#059669] text-white text-xs font-bold shadow transition">
                        {{ __('Découvrir les annonces') }}
                    </a>
                </div>
            @else
                <!-- En-tête interlocuteur -->
                @php
                    $activePartnerPhotoUrl = $getUserPhotoUrl($activePartner);
                    $apInit = strtoupper(
                        mb_substr((string) $activePartner->prenom, 0, 1, 'UTF-8')
                        . mb_substr((string) $activePartner->nom, 0, 1, 'UTF-8')
                    );

                    $rawPhone = preg_replace('/[^0-9]/', '', (string) ($activePartner->telephone ?? ''));
                    if (strlen($rawPhone) > 8 && str_starts_with($rawPhone, '00')) {
                        $rawPhone = substr($rawPhone, 2);
                    }
                    $cleanPhone = (strlen($rawPhone) === 8) ? ('228' . $rawPhone) : $rawPhone;

                    $historyArticle = $threadMessages->filter(fn ($m) => $m->annonce !== null)->last()?->annonce;
                    $dernierArticle = $preselectedAnnonce ?? $historyArticle;

                    $buildWaMessage = static function ($article) use ($activePartner): string {
                        if ($article) {
                            return __('Bonjour :name, je vous contacte depuis TogoTroc concernant votre article : :title (:price FCFA).', [
                                'name' => $activePartner->prenom,
                                'title' => $article->titre,
                                'price' => number_format((float) $article->prix, 0, ',', ' '),
                            ]);
                        }
                        return __('Bonjour :name, je vous contacte depuis la plateforme TogoTroc.', [
                            'name' => $activePartner->prenom,
                        ]);
                    };

                    $whatsappMessage = $buildWaMessage($dernierArticle);
                    $defaultWaMessage = $buildWaMessage($historyArticle);
                @endphp
                <div class="px-4 sm:px-5 py-4 border-b client-border-divider flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($activePartnerPhotoUrl)
                            <img src="{{ $activePartnerPhotoUrl }}" alt="{{ $activePartner->prenom }}" class="w-11 h-11 rounded-full object-cover ring-2 ring-emerald-400/40 flex-shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-extrabold text-sm flex-shrink-0">
                                {{ $apInit }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm sm:text-base font-extrabold client-text-main truncate">
                                    {{ $activePartner->prenom }} {{ $activePartner->nom }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold flex-shrink-0 {{ $activePartner->profil === 'vendeur' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-blue-500/20 text-blue-300 border border-blue-500/30' }}">
                                    {{ __(ucfirst($activePartner->profil ?? 'client')) }}
                                </span>
                            </div>
                            <p class="text-[11px] client-text-muted truncate">
                                {{ $activePartner->adresse ?? $activePartner->email }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 flex-shrink-0 max-w-full">
                        @if(!empty($cleanPhone))
                            <a id="header-whatsapp-btn"
                               href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($whatsappMessage) }}"
                               data-wa-phone="{{ $cleanPhone }}"
                               data-partner-name="{{ $activePartner->prenom }}"
                               data-default-msg="{{ $defaultWaMessage }}"
                               data-article-tpl="{{ __('Bonjour :name, je vous contacte depuis TogoTroc concernant votre article : :title (:price FCFA).') }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               title="{{ __('Discuter sur WhatsApp') }} ({{ $activePartner->telephone }})"
                               aria-label="{{ __('Discuter sur WhatsApp') }} ({{ $activePartner->telephone }})"
                               class="px-3.5 py-2 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-slate-950 text-xs font-extrabold inline-flex items-center gap-1.5 shadow-sm transition whitespace-nowrap flex-shrink-0">
                                <svg class="w-4 h-4 fill-current flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.46 0 .1 5.36.1 11.96c0 2.11.55 4.17 1.6 5.98L0 24l6.23-1.63a11.9 11.9 0 0 0 5.83 1.49h.01c6.6 0 11.96-5.36 11.96-11.96 0-3.19-1.24-6.19-3.51-8.42ZM12.06 21.84h-.01a9.89 9.89 0 0 1-5.04-1.38l-.36-.21-3.7.97.99-3.61-.24-.37a9.87 9.87 0 0 1-1.52-5.28c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.88-9.93 9.88Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                </svg>
                                <span>WhatsApp</span>
                            </a>
                        @else
                            <button type="button"
                                    id="header-whatsapp-btn"
                                    disabled
                                    title="{{ __('Numéro WhatsApp non renseigné') }}"
                                    aria-label="{{ __('Numéro WhatsApp non renseigné') }}"
                                    class="px-3.5 py-2 rounded-xl client-glass-subtle client-text-muted opacity-50 cursor-not-allowed text-xs font-bold inline-flex items-center gap-1.5 whitespace-nowrap flex-shrink-0">
                                <svg class="w-4 h-4 fill-current flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.46 0 .1 5.36.1 11.96c0 2.11.55 4.17 1.6 5.98L0 24l6.23-1.63a11.9 11.9 0 0 0 5.83 1.49h.01c6.6 0 11.96-5.36 11.96-11.96 0-3.19-1.24-6.19-3.51-8.42ZM12.06 21.84h-.01a9.89 9.89 0 0 1-5.04-1.38l-.36-.21-3.7.97.99-3.61-.24-.37a9.87 9.87 0 0 1-1.52-5.28c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.88-9.93 9.88Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                </svg>
                                <span>WhatsApp</span>
                            </button>
                        @endif

                        <a href="{{ route('page_client', ['id' => $activePartner->id]) }}" class="px-3.5 py-2 rounded-xl client-glass-subtle client-text-sub hover:text-emerald-400 text-xs font-bold inline-flex items-center gap-1.5 transition whitespace-nowrap flex-shrink-0">
                            <span class="material-symbols-outlined text-[16px]">storefront</span>
                            <span>{{ __('Voir ses annonces') }}</span>
                        </a>
                    </div>
                </div>

                <!-- Fil chronologique des messages -->
                <div id="chat-messages-box" class="flex-1 overflow-y-auto p-5 space-y-4">
                    @forelse($threadMessages as $msg)
                        @php
                            $isMine = (int) $msg->sender_id === $meId;
                            $mentionedAd = $msg->annonce;
                        @endphp
                        <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[82%] sm:max-w-[72%] space-y-1.5">
                                <div class="rounded-2xl px-4 py-3 shadow-sm space-y-2.5 {{ $isMine ? 'bg-gradient-to-br from-emerald-700 to-emerald-800 text-white rounded-br-sm' : 'client-glass-subtle client-text-main rounded-bl-sm' }}">
                                    <!-- Carte d'aperçu cliquable de l'article mentionné -->
                                    @if($mentionedAd)
                                        @php $mThumb = $getAdCover($mentionedAd); @endphp
                                        <a href="{{ route('annonces.show', $mentionedAd->id) }}"
                                           class="flex items-center gap-3 p-2.5 rounded-xl transition {{ $isMine ? 'bg-black/25 hover:bg-black/35 border border-white/15' : 'bg-white/10 hover:bg-white/15 border border-white/15' }}">
                                            <img src="{{ $mThumb }}" alt="{{ $mentionedAd->titre }}" class="w-12 h-12 rounded-lg object-cover flex-shrink-0 border border-white/15">
                                            <div class="min-w-0 flex-1">
                                                <span class="text-[10px] font-bold uppercase tracking-wider {{ $isMine ? 'text-emerald-100' : 'text-emerald-400' }} block">
                                                    {{ __('Article mentionné') }}
                                                </span>
                                                <div class="text-xs font-bold truncate {{ $isMine ? 'text-white' : 'client-text-main' }}">
                                                    {{ $mentionedAd->titre }}
                                                </div>
                                                <div class="text-xs font-extrabold {{ $isMine ? 'text-emerald-100' : 'text-emerald-400' }}">
                                                    {{ number_format($mentionedAd->prix, 0, ',', ' ') }} FCFA
                                                </div>
                                            </div>
                                            <span class="material-symbols-outlined text-[17px] opacity-75">open_in_new</span>
                                        </a>
                                    @endif

                                    <p class="text-xs sm:text-sm leading-relaxed whitespace-pre-line">{{ $msg->contenu }}</p>
                                </div>

                                <div class="flex items-center gap-1.5 text-[10px] client-text-muted {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                    <span>{{ $msg->created_at?->format('d/m H:i') }}</span>
                                    @if($isMine)
                                        <span>• {{ $msg->lu ? __('Lu') : __('Envoyé') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex flex-col items-center justify-center py-12 text-center space-y-2">
                            <span class="material-symbols-outlined text-3xl text-emerald-400/70">waving_hand</span>
                            <p class="text-xs font-bold client-text-sub">{{ __('Démarrez la conversation avec') }} {{ $activePartner->prenom }}</p>
                            <p class="text-[11px] client-text-muted">{{ __('Posez vos questions sur l\'article, la disponibilité ou le lieu de remise.') }}</p>
                        </div>
                    @endforelse
                    <div id="chat-bottom"></div>
                </div>

                <!-- Zone de saisie + Sélecteur "+ Mentionner un article" -->
                <div class="p-4 border-t client-border-divider space-y-3 relative">
                    <!-- Menu déroulant de sélection d'un article à mentionner -->
                    <div id="mention-article-picker" class="hidden client-glass-modal rounded-2xl p-3 shadow-2xl space-y-2 max-h-60 overflow-y-auto">
                        <div class="flex items-center justify-between px-1 pb-1.5 border-b client-border-divider">
                            <span class="text-xs font-extrabold client-text-main flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-emerald-400">inventory_2</span>
                                {{ __('Sélectionner un article à mentionner') }}
                            </span>
                            <button type="button" onclick="toggleMentionArticlePicker()" class="client-text-muted hover:client-text-main cursor-pointer">
                                <span class="material-symbols-outlined text-[17px]">close</span>
                            </button>
                        </div>
                        @forelse($mentionableAnnonces as $mAd)
                            @php $mAdThumb = $getAdCover($mAd); @endphp
                            <button type="button"
                                    onclick="selectMentionedArticle({{ $mAd->id }}, @js($mAd->titre), @js(number_format($mAd->prix, 0, ',', ' ') . ' FCFA'), @js($mAdThumb))"
                                    class="w-full flex items-center gap-3 p-2 rounded-xl client-glass-subtle text-left transition cursor-pointer">
                                <img src="{{ $mAdThumb }}" alt="{{ $mAd->titre }}" class="w-10 h-10 rounded-lg object-cover flex-shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold client-text-main truncate">{{ $mAd->titre }}</div>
                                    <div class="text-[11px] font-bold text-emerald-400">{{ number_format($mAd->prix, 0, ',', ' ') }} FCFA • {{ \App\Support\Categories::libelle($mAd->categorie) }}</div>
                                </div>
                            </button>
                        @empty
                            <p class="text-xs client-text-muted text-center py-4">{{ __('Aucun article disponible à mentionner dans cette conversation.') }}</p>
                        @endforelse
                    </div>

                    <!-- Aperçu compact de l'article sélectionné avant envoi -->
                    @php
                        $initPreAdId = $preselectedAnnonce?->id ?? old('annonce_id');
                        $initPreAd = $preselectedAnnonce ?? ($initPreAdId ? \App\Models\Annonce::find($initPreAdId) : null);
                        $initPreThumb = $getAdCover($initPreAd);
                    @endphp
                    <div id="selected-article-preview" class="{{ $initPreAd ? 'flex' : 'hidden' }} items-center justify-between gap-3 p-2.5 rounded-xl bg-emerald-500/15 border border-emerald-400/35">
                        <div class="flex items-center gap-3 min-w-0">
                            <img id="selected-article-thumb" src="{{ $initPreThumb }}" alt="{{ __('Article mentionné') }}" class="w-10 h-10 rounded-lg object-cover flex-shrink-0 border border-white/20">
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 block">{{ __('Article joint au message') }}</span>
                                <div id="selected-article-title" class="text-xs font-bold client-text-main truncate">{{ $initPreAd?->titre ?? '' }}</div>
                                <div id="selected-article-price" class="text-[11px] font-extrabold text-emerald-400">{{ $initPreAd ? number_format($initPreAd->prix, 0, ',', ' ') . ' FCFA' : '' }}</div>
                            </div>
                        </div>
                        <button type="button" onclick="clearMentionedArticle()" title="{{ __('Retirer l\'article') }}" class="w-7 h-7 rounded-full client-glass-subtle text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center font-bold transition cursor-pointer flex-shrink-0">
                            ×
                        </button>
                    </div>

                    <form action="{{ route('messages.store') }}" method="POST" class="space-y-2.5">
                        @csrf
                        <input type="hidden" name="receiver_id" value="{{ $activePartner->id }}">
                        <input type="hidden" name="annonce_id" id="msg-annonce-id" value="{{ $initPreAd?->id ?? '' }}">

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button type="button"
                                    id="btn-mention-article"
                                    onclick="toggleMentionArticlePicker()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl client-glass-subtle text-emerald-400 hover:bg-emerald-500/20 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-outlined text-[16px]">add_link</span>
                                <span>{{ __('+ Mentionner un article') }}</span>
                            </button>
                            <span class="text-[11px] client-text-muted">{{ __('Appuyez sur Entrée + Maj pour sauter une ligne') }}</span>
                        </div>

                        <div class="flex items-end gap-2.5">
                            <textarea name="contenu"
                                      id="chat-message-input"
                                      rows="2"
                                      required
                                      maxlength="3000"
                                      placeholder="{{ __('Écrivez votre message à') }} {{ $activePartner->prenom }}..."
                                      class="client-glass-input flex-1 rounded-2xl px-4 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400 resize-none">{{ old('contenu') }}</textarea>
                            <button type="submit" class="px-5 py-3 rounded-2xl bg-[#047857] hover:bg-[#059669] text-white font-bold text-xs sm:text-sm shadow-lg transition inline-flex items-center gap-1.5 cursor-pointer flex-shrink-0 whitespace-nowrap">
                                <span>{{ __('Envoyer') }}</span>
                                <span class="material-symbols-outlined text-[18px]">send</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function filterConversations(term) {
        const q = (term || '').trim().toLowerCase();
        document.querySelectorAll('.conv-item').forEach((item) => {
            const hay = item.getAttribute('data-partner-name') || '';
            item.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
        });
    }

    function toggleMentionArticlePicker() {
        const picker = document.getElementById('mention-article-picker');
        if (picker) picker.classList.toggle('hidden');
    }

    function updateHeaderWhatsappHref(titre, prixText) {
        const waBtn = document.getElementById('header-whatsapp-btn');
        if (!waBtn || waBtn.tagName !== 'A') return;
        const phone = waBtn.dataset.waPhone || '';
        if (!phone) return;

        let msg = '';
        if (titre) {
            const partnerName = waBtn.dataset.partnerName || '';
            const tpl = waBtn.dataset.articleTpl || '';
            const numericPrice = (prixText || '').replace(/\s*FCFA\s*$/i, '').trim();
            msg = tpl
                .replace(':name', partnerName)
                .replace(':title', titre)
                .replace(':price', numericPrice);
        } else {
            msg = waBtn.dataset.defaultMsg || '';
        }
        waBtn.href = `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
    }

    function selectMentionedArticle(id, titre, prixText, thumbUrl) {
        document.getElementById('msg-annonce-id').value = id;
        document.getElementById('selected-article-title').textContent = titre;
        document.getElementById('selected-article-price').textContent = prixText;
        document.getElementById('selected-article-thumb').src = thumbUrl;
        updateHeaderWhatsappHref(titre, prixText);

        const preview = document.getElementById('selected-article-preview');
        if (preview) {
            preview.classList.remove('hidden');
            preview.classList.add('flex');
        }
        const picker = document.getElementById('mention-article-picker');
        if (picker) picker.classList.add('hidden');
    }

    function clearMentionedArticle() {
        const input = document.getElementById('msg-annonce-id');
        if (input) input.value = '';
        updateHeaderWhatsappHref('', '');
        const preview = document.getElementById('selected-article-preview');
        if (preview) {
            preview.classList.add('hidden');
            preview.classList.remove('flex');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const box = document.getElementById('chat-messages-box');
        if (box) {
            box.scrollTop = box.scrollHeight;
        }
    });
</script>
@endpush
