@props([
    'pays' => 'TG',
    'numero' => '',
    'classeChamp' => 'w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all',
    'nomPays' => 'telephone_pays',
    'nomNumero' => 'telephone_numero',
    'idNumero' => 'telephone_numero',
    'requis' => true,
])
@php
    $liste = \App\Support\Telephone::PAYS;
    $pays = strtoupper((string) old($nomPays, $pays));
    if (! isset($liste[$pays])) { $pays = 'TG'; }
@endphp
<div data-tel
     data-msg-email="{{ __('Entrez un numéro de téléphone, pas une adresse e-mail.') }}"
     data-msg-pays="{{ __('Choisissez le pays dans la liste, puis entrez le numéro sans indicatif.') }}"
     data-msg-court="{{ __('Numéro trop court.') }}">
    <div class="tel">
        <select name="{{ $nomPays }}" class="{{ $classeChamp }}" data-tel-pays aria-label="{{ __('Pays du numéro de téléphone') }}">
            @foreach($liste as $iso => $nom)
                <option value="{{ $iso }}" data-dial="{{ \App\Support\Telephone::dial($iso) }}" data-exemple="{{ \App\Support\Telephone::exemple($iso) }}" @selected($iso === $pays)>{{ __($nom) }} (+{{ \App\Support\Telephone::dial($iso) }})</option>
            @endforeach
        </select>
        <input type="tel" id="{{ $idNumero }}" name="{{ $nomNumero }}" value="{{ old($nomNumero, $numero) }}"
               class="{{ $classeChamp }}" data-tel-numero inputmode="tel" autocomplete="tel-national" maxlength="20"
               placeholder="{{ \App\Support\Telephone::exemple($pays) }}" aria-describedby="{{ $idNumero }}-aide" @if($requis) required @endif>
    </div>
    <p id="{{ $idNumero }}-aide" data-tel-erreur class="text-xs text-slate-500 mt-1.5">{{ __('Choisissez le pays, puis entrez votre numéro sans indicatif.') }}</p>
    @error($nomNumero)
        <p class="text-xs text-red-600 mt-1" role="alert">{{ $message }}</p>
    @enderror
</div>
