{{-- taille : 'sm' cartes, 'md' boutique et fiche ; vide : affiche « Pas encore d'avis » --}}
@props([
    'moyenne' => null,
    'nombre'  => 0,
    'taille'  => 'sm',
    'vide'    => true,
])
@php
    $n = max(0, (int) $nombre);
    $m = is_numeric($moyenne) ? max(1.0, min(5.0, (float) $moyenne)) : null;
@endphp

@once
<style>
.avis-etoiles{display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;line-height:1;margin-left:auto}
.avis-etoiles--sm{font-size:.8125rem;--s:.9rem}
.avis-etoiles--md{font-size:1rem;--s:1.15rem}
.avis-note{font-weight:700}
.avis-nombre{color:var(--ac-sub,inherit)}
.avis-barre{--pleine:#eab308;--vide:#cbd5e1;flex:none;display:inline-block;width:calc(var(--s) * 5);height:var(--s);
  background:linear-gradient(90deg,var(--pleine) var(--pct),var(--vide) var(--pct));
  -webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z'/%3E%3C/svg%3E") 0 0/var(--s) var(--s) repeat-x;
  mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z'/%3E%3C/svg%3E") 0 0/var(--s) var(--s) repeat-x}
.dark .avis-barre{--pleine:#facc15;--vide:#475569}
.avis-vide{margin-left:auto;font-size:.8125rem;color:var(--ac-sub,inherit);white-space:nowrap}
.boutique-ligne{display:flex;align-items:center;flex-wrap:wrap;gap:.5rem .875rem}
.boutique-ligne .avis-etoiles,.boutique-ligne .avis-vide{margin-left:0}
.avis-fiche .avis-etoiles,.avis-fiche .avis-vide{margin-left:0}
</style>
@endonce

@if($n > 0 && $m !== null)
    @php
        $pct     = (int) round((round($m * 2) / 2) / 5 * 100);   // arrondi à la demi-étoile
        $sep     = in_array(app()->getLocale(), ['en', 'zh'], true) ? '.' : ',';
        $texte   = number_format($m, 1, $sep, '');
        $libelle = __('Note :note sur 5', ['note' => $texte]) . ', ' . trans_choice(':count avis|:count avis', $n);
    @endphp
    <span class="avis-etoiles avis-etoiles--{{ $taille }}" role="img" aria-label="{{ $libelle }}">
        <span class="avis-note" aria-hidden="true">{{ $texte }}</span>
        <span class="avis-barre" aria-hidden="true" style="--pct: {{ $pct }}%"></span>
        <span class="avis-nombre" aria-hidden="true">({{ $n }})</span>
    </span>
@elseif($vide)
    <span class="avis-vide">{{ __('Pas encore d\'avis') }}</span>
@endif
