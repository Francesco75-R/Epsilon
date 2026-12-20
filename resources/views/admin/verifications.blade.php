@extends('layouts.admin', ['activeSection' => 'verifications'])

@section('title', __('Vérifications KYC') . ' | TogoTroc Admin')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Vérifications KYC Vendeurs') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Examinez les pièces d\'identité et selfies soumis par les clients souhaitant devenir Vendeurs certifiés.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.verifications.index', ['status' => 'all', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $statusFilter === 'all' ? 'bg-blue-600 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Tous') }} ({{ $stats['total'] }})
        </a>
        <a href="{{ route('admin.verifications.index', ['status' => 'pending', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $statusFilter === 'pending' ? 'bg-emerald-500 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('En attente') }} ({{ $stats['pending'] }})
        </a>
        <a href="{{ route('admin.verifications.index', ['status' => 'approved', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Approuvés') }} ({{ $stats['approved'] }})
        </a>
        <a href="{{ route('admin.verifications.index', ['status' => 'rejected', 'q' => $search]) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $statusFilter === 'rejected' ? 'bg-rose-500 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Rejetés') }} ({{ $stats['rejected'] }})
        </a>
    </div>
</div>

<!-- Barre de filtre -->
<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <form action="{{ route('admin.verifications.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher un demandeur par nom, e-mail ou téléphone...') }}"
                   class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>
        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold transition cursor-pointer">
            {{ __('Filtrer') }}
        </button>
    </form>

    @if($verifications->isEmpty())
        <div class="py-12 text-center admin-text-muted text-sm">
            <span class="material-symbols-outlined text-4xl mb-2 opacity-60">verified_user</span>
            <p>{{ __('Aucun dossier KYC trouvé pour ces critères.') }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="admin-text-muted uppercase tracking-wider border-b admin-border-divider">
                        <th class="py-3 px-3">{{ __('Date') }}</th>
                        <th class="py-3 px-3">{{ __('Client') }}</th>
                        <th class="py-3 px-3">{{ __('Selfie') }}</th>
                        <th class="py-3 px-3">{{ __('Carte d\'identité') }}</th>
                        <th class="py-3 px-3">{{ __('Statut') }}</th>
                        <th class="py-3 px-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y admin-border-divider">
                    @foreach($verifications as $v)
                        @php
                            $u = $v->user;
                            $uName = $u ? trim("{$u->prenom} {$u->nom}") : __('Utilisateur') . " #{$v->user_id}";
                            $mediaDisk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk'));
                            $selfieExists = $v->photo && (str_starts_with($v->photo, 'http') || $mediaDisk->exists($v->photo));
                            $carteExists = $v->carte && (str_starts_with($v->carte, 'http') || $mediaDisk->exists($v->carte));
                            $selfieUrl = $selfieExists
                                ? (str_starts_with($v->photo, 'http') ? $v->photo : $mediaDisk->url($v->photo))
                                : asset('photo/default.png');
                            $carteUrl = $carteExists
                                ? (str_starts_with($v->carte, 'http') ? $v->carte : $mediaDisk->url($v->carte))
                                : asset('photo/default.png');
                        @endphp
                        <tr class="hover:bg-white/5 transition">
                            <td class="py-3.5 px-3 admin-text-muted whitespace-nowrap">
                                {{ $v->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="font-bold admin-text-main">{{ $uName }}</div>
                                <div class="text-[11px] admin-text-muted">{{ $u?->email }} {{ $u?->telephone ? '• ' . $u->telephone : '' }}</div>
                            </td>
                            <td class="py-3.5 px-3">
                                @if($selfieExists)
                                    <a href="{{ $selfieUrl }}" target="_blank" class="inline-flex items-center gap-1 font-bold text-emerald-400 hover:underline">
                                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                                        <span>{{ __('Selfie') }}</span>
                                    </a>
                                @else
                                    <span class="admin-text-muted">{{ __('Manquant') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                @if($carteExists)
                                    <a href="{{ $carteUrl }}" target="_blank" class="inline-flex items-center gap-1 font-bold text-blue-400 hover:underline">
                                        <span class="material-symbols-outlined text-[16px]">badge</span>
                                        <span>{{ __('Carte') }}</span>
                                    </a>
                                @else
                                    <span class="admin-text-muted">{{ __('Manquante') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                @if($v->isVerifiedStatus())
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        {{ __('Approuvé') }}
                                    </span>
                                @elseif($v->isRejectedStatus())
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                        {{ __('Rejeté') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                        {{ __($v->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            data-id="{{ $v->id }}"
                                            data-name="{{ $uName }}"
                                            data-meta="{{ ($u?->email ?? '') . ' • ' . ($v->created_at?->format('d/m/Y H:i') ?? '') }}"
                                            data-selfie="{{ $selfieUrl }}"
                                            data-carte="{{ $carteUrl }}"
                                            data-approve-url="{{ route('admin.verifications.approve', $v->id) }}"
                                            data-reject-url="{{ route('admin.verifications.reject', $v->id) }}"
                                            onclick="openKycModal(this)"
                                            class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs transition cursor-pointer">
                                        {{ __('Examiner') }}
                                    </button>
                                    @if(!$v->isVerifiedStatus())
                                        <form action="{{ route('admin.verifications.approve', $v->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-white font-bold text-xs transition cursor-pointer">
                                                {{ __('Approuver') }}
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.verifications.reject', $v->id) }}" method="POST" onsubmit="return confirm(@js(__('Révoquer ce compte Vendeur ?')));" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500 text-rose-300 hover:text-white font-bold text-xs border border-rose-500/30 transition cursor-pointer">
                                                {{ __('Révoquer') }}
                                            </button>
                                        </form>
                                    @endif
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

@push('modals')
    @include('admin.partials.kyc_preview_modal')
@endpush
