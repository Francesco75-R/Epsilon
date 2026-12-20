@props(['sousTitre' => true])

@once
<style>
    .tt-logo {
        --tt-x: -0.95rem;
        --tt-y: 0.22rem;
        display: inline-flex;
        align-items: flex-end;
        line-height: 1;
        user-select: none;
    }
    .tt-logo-svg {
        height: 3.1rem;
        width: auto;
        flex-shrink: 0;
        display: block;
        overflow: visible;
    }
    .tt-logo-green { fill: #00704f; }
    .tt-logo-ink { fill: #0a1128; transition: fill 0.2s ease; }
    .tt-logo-motif { fill: #ffffff; transition: fill 0.2s ease; }
    .tt-logo-texte {
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        gap: 0.16rem;
        min-width: 0;
        margin-left: var(--tt-x);
        transform: translateY(var(--tt-y));
    }
    .tt-logo-nom {
        display: inline-flex;
        align-items: center;
        gap: 0.16rem;
        font-weight: 800;
        font-size: 1.12rem;
        letter-spacing: -0.03em;
        white-space: nowrap;
        line-height: 1;
    }
    .tt-logo-ogo { color: var(--text-main, #0a1128); }
    .tt-logo-troc {
        background: #00704f;
        color: #ffffff;
        border-radius: 9999px;
        padding: 0.12em 0.46em 0.15em;
    }
    .tt-logo-sous {
        font-size: 0.54rem;
        font-weight: 600;
        letter-spacing: 0.26em;
        text-transform: uppercase;
        color: var(--text-sub, #475569);
        white-space: nowrap;
        line-height: 1;
    }
    .dark .tt-logo-ink { fill: #ffffff; }
    .dark .tt-logo-motif { fill: #0a1128; }
    .dark .tt-logo-ogo { color: #ffffff; }
    .dark .tt-logo-sous { color: #cbd5e1; }
    @media (max-width: 420px) {
        .tt-logo { --tt-x: -0.78rem; --tt-y: 0.14rem; }
        .tt-logo-svg { height: 2.55rem; }
        .tt-logo-nom { font-size: 1rem; }
        .tt-logo-sous { display: none; }
    }
</style>
@endonce

<span class="tt-logo">
    <svg class="tt-logo-svg" viewBox="0 0 118 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path class="tt-logo-green" d="M20 12H72L50 28H14L20 12Z" />
        <path class="tt-logo-green" d="M3 78C28 32 68 4 102 10C111 12 114 19 112 27C109 19 102 15 92 15C64 14 32 42 3 78Z" />
        <path class="tt-logo-ink" d="M9 85C34 42 72 20 102 25C112 27 115 34 114 42C110 34 103 30 93 30C68 29 38 51 9 85Z" />
        <path class="tt-logo-ink" d="M43 44L72 33L52 95H22L43 44Z" />
        <g class="tt-logo-motif" transform="translate(48 67) rotate(17)">
            <path d="M-2 -18C-9 -18 -12 -11 -9 -5C-8 -7 -7 -11 -3 -12C0 -13 2 -11 2 -8V17L0 20L-2 17V-7C-2 -9 -4 -10 -6 -9C-7 -12 -5 -15 -1 -15C2 -15 4 -12 4 -8V17H6V-9C6 -15 2 -18 -2 -18Z" />
            <rect x="-8" y="3" width="16" height="2.2" rx="1.1" />
            <rect x="-6.5" y="8" width="13" height="2.2" rx="1.1" />
            <rect x="-4.5" y="13" width="9" height="2.2" rx="1.1" />
        </g>
    </svg>
    <span class="tt-logo-texte">
        <span class="tt-logo-nom">
            <span class="sr-only">T</span><span class="tt-logo-ogo">ogo</span><span class="tt-logo-troc">Troc</span>
        </span>
        @if($sousTitre)
            <span class="tt-logo-sous">{{ __('Marketplace') }}</span>
        @endif
    </span>
</span>
