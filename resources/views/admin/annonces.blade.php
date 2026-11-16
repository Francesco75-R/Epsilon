@extends('layouts.admin', ['activeSection' => 'annonces'])

@section('title', __('Catalogue des Annonces | Epsilon Admin'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Catalogue des Annonces') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Supervisez les articles publiés, filtrez par catégorie et modérez les contenus si nécessaire.') }}
        </p>
    </div>

    <div class="flex items-center gap-2">
        <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
            {{ __(':count annonce(s) affichée(s)', ['count' => $annonces->count()]) }}
        </span>
    </div>
</div>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <!-- Filtre par catégorie déroulant + Recherche -->
    <form action="{{ route('admin.annonces.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5 relative">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher par titre, ville, description...') }}"
                   class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>

        <div class="sm:col-span-5">
            <select name="categorie" onchange="this.form.submit()" class="admin-glass-input w-full rounded-xl px-3.5 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400 cursor-pointer">
                <option value="">{{ __('Toutes les catégories') }}</option>
                @foreach($categoriesDisponibles as $catOption)
                    <option value="{{ $catOption }}" {{ $categorieFilter === $catOption ? 'selected' : '' }}>
                        {{ __($catOption) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold transition cursor-pointer">
                {{ __('Filtrer') }}
            </button>
            @if($categorieFilter !== '' || $search !== '')
                <a href="{{ route('admin.annonces.index') }}" class="px-3 py-2 rounded-xl admin-glass-subtle admin-text-sub text-xs font-bold flex items-center" title="{{ __('Réinitialiser') }}">
                    ✕
                </a>
            @endif
        </div>
    </form>

    @if($annonces->isEmpty())
        <div class="py-12 text-center admin-text-muted text-sm">
            <span class="material-symbols-outlined text-4xl mb-2 opacity-60">inventory_2</span>
            <p>{{ __('Aucune annonce trouvée pour ce filtre.') }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="admin-text-muted uppercase tracking-wider border-b admin-border-divider">
                        <th class="py-3 px-3">{{ __('Article') }}</th>
                        <th class="py-3 px-3">{{ __('Catégorie') }}</th>
                        <th class="py-3 px-3">{{ __('Vendeur') }}</th>
                        <th class="py-3 px-3">{{ __('Prix & Stock') }}</th>
                        <th class="py-3 px-3">{{ __('Date') }}</th>
                        <th class="py-3 px-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y admin-border-divider">
                    @foreach($annonces as $ad)
                        @php
                            $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
                            $thumb = count($photos) > 0 ? (str_starts_with($photos[0], 'http') ? $photos[0] : asset(ltrim($photos[0], '/'))) : asset('photo/default.png');
                            $isHighlighted = (int) request('highlight') === (int) $ad->id;
                        @endphp
                        <tr id="annonce-{{ $ad->id }}" class="transition {{ $isHighlighted ? 'bg-amber-500/15 ring-2 ring-inset ring-amber-400/75 shadow-lg' : 'hover:bg-white/5' }}">
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $thumb }}" alt="{{ $ad->titre }}" class="w-12 h-12 rounded-xl object-cover border admin-border-divider flex-shrink-0">
                                    <div class="min-w-0">
                                        <div class="font-bold admin-text-main truncate max-w-[240px]">{{ $ad->titre }}</div>
                                        <div class="text-[11px] admin-text-muted">{{ __($ad->etat) }} • {{ $ad->lieu }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                    {{ __($ad->categorie) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3">
                                @if($ad->user)
                                    <div class="font-semibold admin-text-sub">{{ $ad->user->prenom }} {{ $ad->user->nom }}</div>
                                    <div class="text-[11px] admin-text-muted">{{ $ad->user->email }}</div>
                                @else
                                    <span class="admin-text-muted">{{ __('Utilisateur') }} #{{ $ad->user_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                <div class="font-extrabold text-emerald-400">{{ number_format($ad->prix, 0, ',', ' ') }} FCFA</div>
                                <div class="text-[11px] admin-text-muted">{{ __('Stock :') }} {{ (int) $ad->stock }}</div>
                            </td>
                            <td class="py-3.5 px-3 admin-text-muted whitespace-nowrap">
                                {{ $ad->created_at?->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if($ad->user)
                                        <a href="{{ route('page_client', ['id' => $ad->user_id]) }}" target="_blank"
                                           class="px-2.5 py-1.5 rounded-lg admin-glass-subtle admin-text-sub hover:text-emerald-400 text-xs font-bold transition">
                                            {{ __('Voir ↗') }}
                                        </a>
                                    @endif
                                    <form action="{{ route('admin.annonces.destroy', $ad->id) }}" method="POST" onsubmit="return confirm(@js(__('Supprimer définitivement cette annonce du catalogue ?')));" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/30 text-xs font-bold transition cursor-pointer">
                                            {{ __('Supprimer') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const paramId = new URLSearchParams(window.location.search).get('highlight');
        const targetEl = paramId
            ? document.getElementById('annonce-' + paramId)
            : (window.location.hash && window.location.hash.startsWith('#annonce-')
                ? document.querySelector(window.location.hash)
                : null);

        if (targetEl) {
            targetEl.classList.remove('hover:bg-white/5');
            targetEl.classList.add('bg-amber-500/15', 'ring-2', 'ring-inset', 'ring-amber-400/75', 'shadow-lg');
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
</script>
@endpush
