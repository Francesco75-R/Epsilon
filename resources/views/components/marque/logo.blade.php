@props(['sousTitre' => true])

@once
<style>
    .tt-logo {
        --tt-h: 3.15rem;
        --tt-x: calc(var(--tt-h) * -0.49);
        --tt-y: 0.03rem;
        display: inline-flex;
        align-items: flex-end;
        line-height: 1;
        user-select: none;
    }

    .tt-logo-svg {
        height: var(--tt-h);
        width: auto;
        flex-shrink: 0;
        display: block;
        overflow: visible;
    }

    .tt-logo-green        { fill: #00704f; }
    .tt-logo-ink          { fill: #0a1128; transition: fill 0.2s ease; }
    .tt-logo-ink-stroke   { fill: none; stroke: #0a1128; stroke-linecap: round; stroke-linejoin: round; transition: stroke 0.2s ease; }
    .tt-logo-motif        { fill: #ffffff; transition: fill 0.2s ease; }
    .tt-logo-motif-stroke { fill: none; stroke: #ffffff; stroke-linecap: round; stroke-linejoin: round; transition: stroke 0.2s ease; }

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
        gap: 0.14rem;
        font-weight: 800;
        font-size: 1.12rem;
        letter-spacing: -0.03em;
        white-space: nowrap;
        line-height: 1;
    }

    .tt-logo-ogo {
        color: var(--text-main, #0a1128);
    }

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

    /* Mode Sombre */
    .dark .tt-logo-ink          { fill: #ffffff; }
    .dark .tt-logo-ink-stroke   { stroke: #ffffff; }
    .dark .tt-logo-motif        { fill: #0a1128; }
    .dark .tt-logo-motif-stroke { stroke: #0a1128; }
    .dark .tt-logo-ogo          { color: #ffffff; }
    .dark .tt-logo-sous         { color: #cbd5e1; }

    @media (max-width: 420px) {
        .tt-logo {
            --tt-h: 2.55rem;
            --tt-y: 0.02rem;
        }
        .tt-logo-nom {
            font-size: 0.96rem;
        }
        .tt-logo-sous {
            display: none;
        }
    }
</style>
@endonce

<span class="tt-logo">
    <svg class="tt-logo-svg" viewBox="0 0 116 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <!-- Barre supérieure verte -->
        <path class="tt-logo-green" d="M20 12H74L52 28H14L20 12Z" />
        <!-- Courbe verte supérieure -->
        <path class="tt-logo-green" d="M3 76C28 30 68 4 100 10C109 12 112 18 110 25C107 18 100 14 90 14C63 13 32 40 3 76Z" />
        <!-- Courbe sombre inférieure -->
        <path class="tt-logo-ink" d="M9 83C34 40 71 19 100 24C109 26 112 31 111 38C107 31 100 28 91 28C67 27 38 49 9 83Z" />
        <!-- Tige inclinée du T -->
        <path class="tt-logo-ink" d="M41 43L73 32L53 96H20L41 43Z" />

        <!-- Motif intérieur de la tige -->
        <g transform="translate(47.5 68) rotate(16) scale(0.33) translate(-49 -64)">
            <path class="tt-logo-motif" d="M52 44L31 32L48 56Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.3" d="M49 48L34 35M48 51L37 40M47 54L41 46" />
            <path class="tt-logo-motif" d="M64 46L88 34L70 60Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.3" d="M67 49L84 37M68 53L81 43M69 56L77 50" />
            <circle class="tt-logo-motif" cx="46.5" cy="62" r="5.2" />
            <circle class="tt-logo-ink" cx="47" cy="62" r="2.6" />
            <circle class="tt-logo-motif" cx="69.5" cy="62" r="5.2" />
            <circle class="tt-logo-ink" cx="69" cy="62" r="2.6" />
            <path class="tt-logo-motif" d="M28 31C28 12 42 4 55 6C69 8 74 22 71 40C71 52 71 64 67 74C75 76 83 80 86 83C83 86 74 84 66 82L65 89C73 91 80 94 83 97C79 99 71 97 64 95L63 102C70 105 76 109 78 112C74 114 67 111 62 108L61 116C60 121 55 121 54 116L53 108C46 108 37 107 34 105C37 102 45 101 52 101L51 94C43 93 35 91 32 89C35 86 44 86 51 87L50 80C42 79 34 78 31 76C34 73 43 73 50 74C47 64 47 52 52 42C57 32 60 22 54 17C46 12 37 19 34 31Z" />
            <path class="tt-logo-motif" d="M30 30C18 35 6 44 6 53C6 59 13 60 17 55C22 48 26 40 31 32Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.5" d="M27 34C19 39 11 46 10 52C10 55 13 56 16 52C20 47 24 40 27 34Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.3" d="M23 40C18 44 14 48 13 51C14 52 16 50 19 46Z" />
            <path class="tt-logo-motif" d="M32 30C26 40 25 56 30 63C34 68 42 65 42 56C42 46 38 36 34 30Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.5" d="M33 35C29 43 29 54 32 60C35 63 39 60 39 54C39 46 36 39 33 35Z" />
            <path class="tt-logo-ink-stroke" stroke-width="1.3" d="M34 41C32 47 32 53 34 57C36 58 37 55 37 51C37 46 35 43 34 41Z" />
            <path class="tt-logo-ink" d="M63 21C64 29 63 37 61 44H59C60 36 61 29 63 21Z" />
            <circle class="tt-logo-ink" cx="59" cy="49" r="3.6" />
            <circle class="tt-logo-motif" cx="59" cy="49" r="1.4" />
            <path class="tt-logo-ink" d="M49 56C51 53 56 53 58.5 56.5C56 60 51 60 49 56Z" />
            <path class="tt-logo-motif-stroke" stroke-width="1.2" d="M49.8 56.2Q54 55.2 58 56.4" />
            <path class="tt-logo-ink" d="M69 56C67 53 62 53 59.5 56.5C62 60 67 60 69 56Z" />
            <path class="tt-logo-motif-stroke" stroke-width="1.2" d="M68.2 56.2Q64 55.2 60 56.4" />
            <path class="tt-logo-ink" d="M57.4 57.5H60.6L62 73H56L57.4 57.5Z" />
            <path class="tt-logo-motif-stroke" stroke-width="1.4" d="M59 59V71" />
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
