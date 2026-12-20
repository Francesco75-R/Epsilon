@extends('layouts.admin', ['activeSection' => 'users'])

@section('title', __('Gestion des Utilisateurs') . ' | TogoTroc Admin')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Utilisateurs inscrits') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __("Supervisez les comptes Clients et Vendeurs ; la promotion en Vendeur s'effectue exclusivement via Vérifications KYC.") }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.users.index', ['profil' => 'all', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $profilFilter === 'all' ? 'bg-blue-700 text-white shadow' : 'admin-glass-subtle admin-text-sub hover:admin-text-main' }}">
            {{ __('Tous') }} ({{ $counts['total'] }})
        </a>
        <a href="{{ route('admin.users.index', ['profil' => 'vendeur', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $profilFilter === 'vendeur' ? 'bg-emerald-600 text-white shadow' : 'admin-glass-subtle admin-text-sub hover:admin-text-main' }}">
            {{ __('Vendeurs') }} ({{ $counts['vendeurs'] }})
        </a>
        <a href="{{ route('admin.users.index', ['profil' => 'client', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $profilFilter === 'client' ? 'bg-blue-700 text-white shadow' : 'admin-glass-subtle admin-text-sub hover:admin-text-main' }}">
            {{ __('Clients') }} ({{ $counts['clients'] }})
        </a>
    </div>
</div>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="profil" value="{{ $profilFilter }}">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher par nom, prénom, e-mail ou téléphone...') }}"
                   class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold transition cursor-pointer whitespace-nowrap">
                {{ __('Rechercher') }}
            </button>
            @if($search !== '' || $profilFilter !== 'all')
                <a href="{{ route('admin.users.index') }}"
                   class="px-3 py-2 rounded-xl admin-glass-subtle admin-text-sub hover:admin-text-main text-xs font-bold inline-flex items-center justify-center transition"
                   title="{{ __('Réinitialiser') }}"
                   aria-label="{{ __('Réinitialiser') }}">
                    ✕
                </a>
            @endif
        </div>
    </form>

    @if($users->isEmpty())
        <div class="py-12 text-center admin-text-muted text-sm space-y-2">
            <span class="material-symbols-outlined text-4xl opacity-60">group_off</span>
            <p>{{ __('Aucun utilisateur ne correspond à votre recherche.') }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="admin-text-muted uppercase tracking-wider border-b admin-border-divider">
                        <th class="py-3 px-3">{{ __('Utilisateur') }}</th>
                        <th class="py-3 px-3">{{ __('Contact') }}</th>
                        <th class="py-3 px-3">{{ __('Profil') }}</th>
                        <th class="py-3 px-3">{{ __('Annonces') }}</th>
                        <th class="py-3 px-3">{{ __('Inscription') }}</th>
                        <th class="py-3 px-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y admin-border-divider">
                    @foreach($users as $u)
                        @php
                            $uInit = strtoupper(
                                mb_substr((string) $u->prenom, 0, 1, 'UTF-8')
                                . mb_substr((string) $u->nom, 0, 1, 'UTF-8')
                            );
                            $isHighlighted = (int) request('highlight') === (int) $u->id;
                        @endphp
                        <tr id="user-{{ $u->id }}" class="transition {{ $isHighlighted ? 'bg-amber-500/15 ring-2 ring-inset ring-amber-400/75 shadow-lg' : 'hover:bg-white/5' }}">
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg {{ $u->profil === 'vendeur' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-blue-500/20 text-blue-300' }} flex items-center justify-center font-bold text-xs flex-shrink-0">
                                        {{ $uInit }}
                                    </div>
                                    <div>
                                        <div class="font-bold admin-text-main">{{ $u->prenom }} {{ $u->nom }}</div>
                                        <div class="text-[11px] admin-text-muted">ID #{{ $u->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="admin-text-sub">{{ $u->email }}</div>
                                <div class="text-[11px] admin-text-muted">{{ $u->telephone ?? __('Non renseigné') }}</div>
                            </td>
                            <td class="py-3.5 px-3">
                                @if($u->profil === 'vendeur')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        {{ __('Vendeur') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                        {{ __('Client') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 font-bold admin-text-main">
                                {{ $u->annonces_count }}
                            </td>
                            <td class="py-3.5 px-3 admin-text-muted whitespace-nowrap">
                                {{ $u->created_at?->format('d/m/Y') }}
                            </td>
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                @php
                                    $pendingKyc = ($u->profil !== 'vendeur')
                                        ? ($u->verifications->first() ?? ($u->verification && $u->verification->isPendingStatus() ? $u->verification : null))
                                        : null;
                                @endphp
                                <div class="inline-flex items-center justify-end gap-2 align-middle">
                                    @if($u->profil === 'vendeur')
                                        <form action="{{ route('admin.users.revoke-vendeur', $u->id) }}" method="POST" onsubmit="return confirm(@js(__('Retirer le statut Vendeur de ce compte ?')));" class="inline-flex m-0">
                                            @csrf
                                            <button type="submit" class="h-8 px-2.5 rounded-lg inline-flex items-center gap-1.5 admin-glass-subtle admin-text-sub hover:text-amber-800 dark:hover:text-amber-300 border border-transparent hover:border-amber-500/40 font-bold text-xs transition cursor-pointer whitespace-nowrap">
                                                <span>{{ __('Rétrograder Client') }}</span>
                                            </button>
                                        </form>
                                    @elseif($pendingKyc)
                                        <a href="{{ route('admin.verifications.index', ['status' => 'pending', 'q' => $u->email]) }}"
                                           class="h-8 px-2.5 rounded-lg inline-flex items-center gap-1.5 bg-amber-500/20 hover:bg-amber-500/30 text-amber-800 dark:text-amber-300 border border-amber-500/35 font-bold text-xs transition whitespace-nowrap"
                                           title="{{ __('Examiner la demande KYC dans Vérifications KYC') }}">
                                            <span class="material-symbols-outlined text-[15px]">hourglass_top</span>
                                            <span>{{ __('Demande KYC en attente') }}</span>
                                        </a>
                                    @endif

                                    <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" onsubmit="return confirm(@js(__('Supprimer définitivement ce compte et ses annonces ?')));" class="inline-flex m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 rounded-lg bg-rose-500/15 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white border border-rose-500/30 transition cursor-pointer inline-flex items-center justify-center flex-shrink-0" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}">
                                            <span class="material-symbols-outlined text-[16px]">delete</span>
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
            ? document.getElementById('user-' + paramId)
            : (window.location.hash && window.location.hash.startsWith('#user-')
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
