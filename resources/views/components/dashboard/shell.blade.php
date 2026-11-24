@props([
    'role' => 'member',
    'activeSection' => 'dashboard',
])

<div class="relative z-10 mx-auto max-w-[1440px] px-2 py-2 sm:p-4 lg:p-6 min-h-screen epsilon-shell-perspective">
    <div id="epsilon-glass-shell" class="epsilon-glass-shell p-3 sm:p-5 flex gap-4 lg:gap-6 min-h-[calc(100vh-1rem)] sm:min-h-[calc(100vh-2.5rem)]">
        <x-dashboard.sidebar :role="$role" :active-section="$activeSection" />

        <div class="flex-1 flex flex-col gap-4 sm:gap-5 min-w-0">
            @isset($topbar)
                {{ $topbar }}
            @endisset

            @isset($alerts)
                {{ $alerts }}
            @endisset

            <main class="{{ $role === 'member' ? 'dashboard-main-glass ' : '' }}flex-1 w-full min-w-0 space-y-5">
                {{ $slot }}
            </main>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        const shell = document.getElementById('epsilon-glass-shell');
        if (!shell || typeof shell.animate !== 'function') {
            return;
        }

        const isMobile = window.innerWidth < 1024;
        let hasEntered = false;
        try {
            hasEntered = sessionStorage.getItem('epsilon_shell_entered') === '1';
        } catch (e) {}

        const cards = Array.from(
            shell.querySelectorAll('.shell-cascade-item, main > div > .client-glass-panel, main > .client-glass-panel, main > .admin-glass-panel, main .admin-kpi-card')
        ).slice(0, 12);

        if (!hasEntered) {
            try {
                sessionStorage.setItem('epsilon_shell_entered', '1');
            } catch (e) {}

            const fromShell = isMobile
                ? { opacity: 0, transform: 'translateY(12px)' }
                : { opacity: 0, transform: 'rotateX(18deg) translateY(16px)', filter: 'blur(12px)' };
            const toShell = isMobile
                ? { opacity: 1, transform: 'translateY(0px)' }
                : { opacity: 1, transform: 'rotateX(0deg) translateY(0px)', filter: 'blur(0px)' };

            shell.animate([fromShell, toShell], {
                duration: isMobile ? 280 : 600,
                easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
                fill: 'both',
            });

            cards.forEach((card, i) => {
                const fromCard = isMobile
                    ? { opacity: 0, transform: 'translateY(8px)' }
                    : { opacity: 0, transform: 'rotateX(10deg) translateY(12px)', filter: 'blur(4px)' };
                const toCard = isMobile
                    ? { opacity: 1, transform: 'translateY(0px)' }
                    : { opacity: 1, transform: 'rotateX(0deg) translateY(0px)', filter: 'blur(0px)' };

                card.animate([fromCard, toCard], {
                    duration: isMobile ? 220 : 420,
                    delay: Math.min(480, 90 + i * 45),
                    easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
                    fill: 'backwards',
                });
            });
        } else {
            cards.forEach((card, i) => {
                card.animate(
                    [
                        { opacity: 0, transform: 'translateY(8px)' },
                        { opacity: 1, transform: 'translateY(0px)' },
                    ],
                    {
                        duration: 210,
                        delay: Math.min(180, i * 25),
                        easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
                        fill: 'backwards',
                    }
                );
            });
        }
    })();
</script>
