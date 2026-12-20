@extends('layouts.admin', ['activeSection' => 'journal'])

@section('title', __("Journal d'activité | TogoTroc Admin"))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __("Journal d'activité") }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Flux chronologique en direct des inscriptions, publications, dossiers KYC et signalements.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.journal', ['type' => 'all']) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $typeFilter === 'all' ? 'bg-blue-600 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Tout') }}
        </a>
        <a href="{{ route('admin.journal', ['type' => 'users']) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $typeFilter === 'users' ? 'bg-emerald-500 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Comptes') }}
        </a>
        <a href="{{ route('admin.journal', ['type' => 'annonces']) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $typeFilter === 'annonces' ? 'bg-blue-500 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Annonces') }}
        </a>
        <a href="{{ route('admin.journal', ['type' => 'kyc']) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $typeFilter === 'kyc' ? 'bg-emerald-600 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            KYC
        </a>
        <a href="{{ route('admin.journal', ['type' => 'signalements']) }}"
           class="px-3.5 py-2 rounded-full font-bold transition {{ $typeFilter === 'signalements' ? 'bg-rose-500 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Signalements') }}
        </a>
    </div>
</div>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl">
    @if($timeline->isEmpty())
        <div class="py-12 text-center admin-text-muted text-sm">
            {{ __('Aucun événement enregistré pour ce filtre.') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($timeline as $item)
                @php
                    $accentClasses = match($item['accent']) {
                        'emerald' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
                        'rose' => 'bg-rose-500/20 text-rose-400 border-rose-500/30',
                        'amber' => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                        default => 'bg-blue-500/20 text-blue-300 border-blue-500/30',
                    };
                @endphp
                <div class="p-3.5 rounded-2xl admin-glass-subtle flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl border flex items-center justify-center flex-shrink-0 {{ $accentClasses }}">
                            <span class="material-symbols-outlined text-[20px]">{{ $item['icon'] }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold admin-text-main truncate">{{ $item['title'] }}</div>
                            <div class="text-[11px] admin-text-muted truncate">{{ $item['detail'] }}</div>
                        </div>
                    </div>
                    <span class="text-[11px] admin-text-muted whitespace-nowrap flex-shrink-0 font-medium">
                        {{ $item['timestamp']->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
