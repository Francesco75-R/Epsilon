@props(['selected' => null, 'toutes' => false, 'placeholder' => null])
@php
    $comptes = \App\Support\Categories::comptes();
    $choisi = \App\Support\Categories::slugPour($selected);
@endphp
@if($toutes)
    <option value="" @selected(! $choisi)>{{ __('Toutes catégories') }} ({{ $comptes['_total'] }})</option>
@elseif($placeholder)
    <option value="" disabled @selected(! $choisi)>{{ __($placeholder) }}</option>
@endif
@foreach(\App\Support\Categories::liste() as $slug => $c)
    <option value="{{ $slug }}" @selected($choisi === $slug)>
        {{ __($c['label']) }} ({{ $toutes ? $comptes[$slug] : __($c['exemples']) }})
    </option>
@endforeach
