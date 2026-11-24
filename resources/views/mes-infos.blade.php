@extends('layouts.dashboard', ['activeSection' => 'mes-infos'])

@section('title', __('Mes infos') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-5">
    @if($errors->any())
        <x-dashboard.card class="border-l-4 border-rose-500 flex items-start gap-3" padding="p-4">
            <span class="material-symbols-outlined text-rose-500 text-[22px] mt-0.5">error</span>
            <div class="space-y-1 text-xs sm:text-sm font-semibold text-rose-700 dark:text-rose-300">
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        </x-dashboard.card>
    @endif

    <x-dashboard.page-header
        :title="__('Mes infos & Coordonnées bancaires')"
        :subtitle="__('Renseignez votre RIB pour activer les virements bancaires automatiques dès confirmation de chaque livraison.')">
        @if($hasRib)
            <x-dashboard.badge tone="emerald" icon="check_circle" id="mes-infos-rib-status">{{ __('RIB renseigné ✅') }}</x-dashboard.badge>
        @else
            <x-dashboard.badge tone="amber" icon="warning" id="mes-infos-rib-status">{{ __('RIB manquant ⚠️') }}</x-dashboard.badge>
        @endif
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <x-dashboard.card class="lg:col-span-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[20px]">verified_user</span>
                    <span>{{ __('Identité vendeur') }}</span>
                </h2>
                <x-dashboard.badge tone="sky" icon="shield">{{ __('Chiffrement AES') }}</x-dashboard.badge>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="shell-chip rounded-xl p-3 flex items-center justify-between gap-2">
                    <span class="client-text-muted font-semibold">{{ __('Nom complet') }}</span>
                    <span class="client-text-main font-bold">{{ trim($user->prenom . ' ' . $user->nom) }}</span>
                </div>
                <div class="shell-chip rounded-xl p-3 flex items-center justify-between gap-2">
                    <span class="client-text-muted font-semibold">{{ __('E-mail') }}</span>
                    <span class="client-text-main font-bold truncate">{{ $user->email }}</span>
                </div>
                <div class="shell-chip rounded-xl p-3 flex items-center justify-between gap-2">
                    <span class="client-text-muted font-semibold">{{ __('Virements automatiques') }}</span>
                    <span class="font-bold {{ $hasRib ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                        {{ $hasRib ? __('Activés à la livraison') : __('En attente de RIB') }}
                    </span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/25 text-xs client-text-sub space-y-1.5 leading-relaxed">
                <p class="font-bold client-text-main flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sky-500 text-[18px]">lock</span>
                    <span>{{ __('Protection du RIB et historique') }}</span>
                </p>
                <p>{{ __('Pour votre sécurité, la confirmation de votre mot de passe actuel est exigée avant tout ajout, modification ou suppression de RIB, et une alerte e-mail vous est immédiatement envoyée.') }}</p>
                <p>{{ __('Vous pouvez modifier votre RIB à tout moment : les virements déjà générés conservent le RIB enregistré au moment de la livraison.') }}</p>
            </div>

            <a href="{{ route('portefeuille.index') }}" class="zoom-sm w-full min-h-[44px] py-2.5 px-4 rounded-xl shell-chip client-text-main font-bold text-xs inline-flex items-center justify-center gap-2 transition">
                <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                <span>{{ __('Retour au Portefeuille') }}</span>
            </a>
        </x-dashboard.card>

        <x-dashboard.card class="lg:col-span-7 space-y-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[20px]">account_balance</span>
                    <span>{{ __('Comptes bancaires enregistrés (RIB)') }}</span>
                </h2>
            </div>

            <div class="space-y-3">
                @forelse($comptes as $compte)
                    <div class="shell-chip rounded-xl p-4 space-y-3" data-rib-id="{{ $compte->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-sm font-extrabold client-text-main">{{ $compte->nom_banque }} • {{ $compte->pays }}</div>
                                <div class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-300 mt-1" data-testid="masked-rib-{{ $compte->id }}">{{ $compte->maskedRib() }}</div>
                                <div class="text-[11px] client-text-muted mt-0.5">
                                    {{ __('Titulaire : :name', ['name' => $compte->titulaire]) }}
                                    • {{ __('Mis à jour :date', ['date' => $compte->updated_at?->diffForHumans()]) }}
                                </div>
                            </div>

                            <x-dashboard.badge tone="emerald" icon="verified">{{ __('Actif') }}</x-dashboard.badge>
                        </div>

                        <details class="text-xs">
                            <summary class="cursor-pointer font-bold text-sky-700 dark:text-sky-300 hover:underline select-none py-1">
                                {{ __('Modifier ce RIB') }}
                            </summary>
                            <form action="{{ route('mes-infos.rib.update', $compte) }}" method="POST" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5" data-testid="form-update-rib-{{ $compte->id }}">
                                @csrf
                                @method('PUT')
                                <input type="text" name="titulaire" value="{{ $compte->titulaire }}" required placeholder="{{ __('Titulaire') }}" class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                                <input type="text" name="nom_banque" value="{{ $compte->nom_banque }}" required placeholder="{{ __('Banque') }}" class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                                <input type="text" name="rib" required minlength="8" autocomplete="off" placeholder="{{ __('Nouveau RIB / IBAN complet') }}" class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs font-mono sm:col-span-2" />
                                <input type="text" name="pays" value="{{ $compte->pays }}" required placeholder="{{ __('Pays') }}" class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                                <input type="password" name="current_password" required autocomplete="current-password" placeholder="{{ __('Mot de passe actuel') }}" class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                                <button type="submit" class="zoom-sm sm:col-span-2 px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                                    {{ __('Confirmer la mise à jour du RIB') }}
                                </button>
                            </form>
                        </details>

                        <details class="text-xs">
                            <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none py-1">
                                {{ __('Supprimer ce compte bancaire') }}
                            </summary>
                            <form action="{{ route('mes-infos.rib.destroy', $compte) }}" method="POST" class="mt-2.5 flex flex-col sm:flex-row gap-2">
                                @csrf
                                @method('DELETE')
                                <input type="password" name="current_password" required autocomplete="current-password" placeholder="{{ __('Mot de passe actuel pour confirmer') }}" class="shell-input flex-1 min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                                <button type="submit" class="zoom-sm px-4 min-h-[44px] py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                                    {{ __('Supprimer définitivement') }}
                                </button>
                            </form>
                        </details>
                    </div>
                @empty
                    <div class="p-4 rounded-xl bg-amber-500/12 border border-amber-500/30 flex items-start gap-3">
                        <span class="material-symbols-outlined text-amber-600 dark:text-amber-300 text-[22px] mt-0.5">warning</span>
                        <div class="text-xs space-y-1">
                            <p class="font-extrabold text-amber-800 dark:text-amber-200">{{ __('Aucun RIB enregistré pour le moment') }}</p>
                            <p class="client-text-sub">{{ __('Ajoutez votre RIB ci-dessous pour recevoir vos virements automatiquement après chaque livraison confirmée.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <form action="{{ route('mes-infos.rib.store') }}" method="POST" id="form-mes-infos-rib" class="pt-4 border-t client-border-divider space-y-3">
                @csrf
                <h3 class="text-xs font-extrabold uppercase tracking-wider client-text-sub">{{ __('Ajouter un compte bancaire') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="titulaire" value="{{ old('titulaire', trim($user->prenom . ' ' . $user->nom)) }}" required placeholder="{{ __('Nom du titulaire du compte') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                    <input type="text" name="nom_banque" value="{{ old('nom_banque') }}" required placeholder="{{ __('Nom de la banque (ex : Ecobank, Orabank...)') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="text" name="rib" value="{{ old('rib') }}" required minlength="8" autocomplete="off" placeholder="{{ __('RIB / IBAN complet') }}" class="sm:col-span-2 shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs font-mono outline-none focus:border-emerald-400" />
                    <input type="text" name="pays" value="{{ old('pays', 'Togo') }}" required placeholder="{{ __('Pays') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <div>
                    <label for="mes-infos-current-password" class="block text-[11px] font-bold client-text-sub mb-1">
                        {{ __('Mot de passe actuel (confirmation de sécurité)') }}
                    </label>
                    <input type="password" id="mes-infos-current-password" name="current_password" required autocomplete="current-password"
                           placeholder="{{ __('Saisissez votre mot de passe Epsilon') }}"
                           class="shell-input w-full min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <button type="submit" id="btn-save-mes-infos-rib" class="zoom-sm w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-xs cursor-pointer transition shadow inline-flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>{{ __('Enregistrer le RIB bancaire') }}</span>
                </button>
            </form>
        </x-dashboard.card>
    </div>
</div>
@endsection
