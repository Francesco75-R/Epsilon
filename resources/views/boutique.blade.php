@extends('layouts.acueil')

@section('title', __('Boutique de') . ' ' . $vendeur->prenom . ' ' . $vendeur->nom . ' | TogoTroc Marketplace')

@section('content')
<div class="w-full max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-10 py-10 sm:py-14 space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <div class="boutique-ligne">
                <p class="text-sm font-bold text-secondary">{{ __('Boutique de') }} {{ $vendeur->prenom }} {{ $vendeur->nom }}</p>
                <x-avis.etoiles :moyenne="$vendeur->vendeur_avis_moyenne" :nombre="$vendeur->vendeur_avis_count" taille="md" />
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-primary mt-1">{{ __('Annonces du vendeur') }}</h1>
        </div>
        <p class="text-sm font-semibold text-on-surface-variant">
            {{ number_format((int) $comptes['_total'], 0, ',', ' ') }} {{ __('annonce(s)') }}
        </p>
    </div>

    <form action="{{ route('page_client', ['id' => $vendeur->id]) }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        @if(request()->filled('categorie'))
            <input type="hidden" name="categorie" value="{{ request('categorie') }}">
        @endif
        <label class="sr-only" for="boutique-search">{{ __('Recherche') }}</label>
        <input id="boutique-search" type="search" name="q" value="{{ request('q') }}"
               class="flex-1 min-h-[44px] px-4 rounded-xl border border-slate-200 bg-white text-sm outline-none focus:border-emerald-600"
               placeholder="{{ __('Que recherchez-vous ?') }}">
        <button type="submit" class="min-h-[44px] px-5 rounded-xl bg-secondary text-white text-sm font-bold">
            {{ __('Rechercher') }}
        </button>
    </form>

    <div class="flex items-center gap-2 overflow-x-auto pb-1 max-w-full">
        @php $categorieActive = \App\Support\Categories::slugPour(request('categorie')); @endphp
        <a href="{{ route('page_client', array_filter(['id' => $vendeur->id, 'q' => request('q')])) }}"
           class="px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm whitespace-nowrap {{ $categorieActive === null ? 'bg-primary text-on-primary' : 'bg-white text-on-surface border border-slate-200/80' }}">
            {{ __('Tout') }} ({{ number_format((int) $comptes['_total'], 0, ',', ' ') }})
        </a>
        @foreach(\App\Support\Categories::liste() as $slug => $categorie)
            <a href="{{ route('page_client', array_filter(['id' => $vendeur->id, 'categorie' => $slug, 'q' => request('q')])) }}"
               class="px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm whitespace-nowrap {{ $categorieActive === $slug ? 'bg-primary text-on-primary' : 'bg-white text-on-surface border border-slate-200/80' }}">
                {{ __($categorie['label']) }} ({{ number_format((int) $comptes[$slug], 0, ',', ' ') }})
            </a>
        @endforeach
    </div>

    @if($annonces->isEmpty())
        <div class="py-16 px-6 text-center bg-white rounded-3xl border border-slate-200/80 shadow-sm max-w-xl mx-auto">
            <span class="material-symbols-outlined text-5xl text-slate-400">inventory_2</span>
            <h2 class="text-xl font-extrabold text-primary mt-3">{{ __('Ce vendeur n\'a aucune annonce pour le moment.') }}</h2>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8">
            @foreach($annonces as $ad)
                <x-annonce.carte-annonce :annonce="$ad" mode="public" />
            @endforeach
        </div>
    @endif

    @if($annonces->hasPages())
        <div>
            {{ $annonces->links() }}
        </div>
    @endif
</div>
@endsection
