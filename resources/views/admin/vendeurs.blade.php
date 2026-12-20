@extends('layouts.admin', ['activeSection' => 'vendeurs'])

@section('title', __('Vendeurs vérifiés') . ' | TogoTroc Admin')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Vendeurs vérifiés') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Répertoire des comptes autorisés à publier et vendre sur TogoTroc Marketplace.') }}
        </p>
    </div>
    <button type="button"
            onclick="openAssignVendeurModal()"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold text-white shadow-lg transition hover:brightness-110 cursor-pointer w-max"
            style="background: #047857; box-shadow: 0 4px 18px rgba(4, 120, 87, 0.42);">
        <span class="material-symbols-outlined text-[17px]">person_add</span>
        <span>+ {{ __('Assigner un vendeur') }}</span>
    </button>
</div>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <form action="{{ route('admin.users.vendeurs') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher un vendeur par nom, e-mail ou téléphone...') }}"
                   class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>
        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold transition cursor-pointer">
            {{ __('Filtrer') }}
        </button>
    </form>

    @if($vendeurs->isEmpty())
        <div class="py-12 text-center admin-text-muted text-sm">
            {{ __('Aucun vendeur vérifié trouvé.') }}
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($vendeurs as $vUser)
                @php
                    $vInit = strtoupper(
                        mb_substr((string) $vUser->prenom, 0, 1, 'UTF-8')
                        . mb_substr((string) $vUser->nom, 0, 1, 'UTF-8')
                    );
                    $isHighlighted = (int) request('highlight') === (int) $vUser->id;
                @endphp
                <div id="user-{{ $vUser->id }}" class="p-4 rounded-2xl admin-glass-subtle flex flex-col justify-between gap-4 transition {{ $isHighlighted ? 'ring-2 ring-amber-400/80 bg-amber-500/15 shadow-lg' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-extrabold text-sm flex-shrink-0">
                                {{ $vInit }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold admin-text-main truncate">{{ $vUser->prenom }} {{ $vUser->nom }}</h3>
                                <p class="text-[11px] admin-text-muted truncate">{{ $vUser->email }}</p>
                                @if($vUser->telephone)
                                    <p class="text-[11px] admin-text-muted">{{ $vUser->telephone }}</p>
                                @endif
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex-shrink-0">
                            {{ __('Certifié') }}
                        </span>
                    </div>

                    <div class="pt-3 border-t admin-border-divider flex items-center justify-between text-xs">
                        <span class="font-bold admin-text-sub">{{ $vUser->annonces_count }} {{ __('annonce(s)') }}</span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('page_client', ['id' => $vUser->id]) }}" target="_blank" class="text-emerald-400 hover:underline font-bold">
                                {{ __('Boutique') }} ↗
                            </a>
                            <form action="{{ route('admin.users.revoke-vendeur', $vUser->id) }}" method="POST" onsubmit="return confirm(@js(__('Retirer le statut Vendeur ?')));" class="inline">
                                @csrf
                                <button type="submit" class="px-2 py-1 rounded-lg bg-rose-500/15 text-rose-300 hover:bg-rose-500 hover:text-white text-[11px] font-bold transition cursor-pointer">
                                    {{ __('Révoquer') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('modals')
    @include('admin.partials.assign_vendeur_modal')
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const paramId = new URLSearchParams(window.location.search).get('highlight');
        const targetEl = paramId
            ? document.getElementById('user-' + paramId)
            : (window.location.hash && window.location.hash.startsWith('#user-')
                ? document.querySelector(window.location.hash)
                : null);

        if (targetEl) {
            targetEl.classList.add('ring-2', 'ring-amber-400/80', 'bg-amber-500/15', 'shadow-lg');
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
</script>
@endpush
