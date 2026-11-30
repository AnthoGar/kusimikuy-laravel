
const menuToggle = document.getElementById('menu-toggle');
const mainMenu = document.getElementById('main-menu');

if (menuToggle && mainMenu) {
    menuToggle.addEventListener('click', () => {
        const isOpen = mainMenu.classList.toggle('is-open');

        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute(
            'aria-label',
            isOpen ? 'Cerrar menú' : 'Abrir menú'
        );
    });

    mainMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            mainMenu.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Abrir menú');
        });
    });
}

/* ------------------------------------------------------------------
   Efectos de interfaz (solo mejoran la presentación; sin JS todo se ve)
   ------------------------------------------------------------------ */

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* 1) Aparición progresiva al hacer scroll */
if ('IntersectionObserver' in window && !reduceMotion) {
    const targets = document.querySelectorAll(
        '.section-heading, .purpose-grid > *, .process-card, .community-card, ' +
        '.impact-content > *, .impact-stat, .final-cta > *, .dashboard-stat-card, .dashboard-section'
    );

    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    targets.forEach((el, index) => {
        el.classList.add('reveal');
        el.style.setProperty('--reveal-delay', `${(index % 4) * 90}ms`);
        revealObserver.observe(el);
    });
}

/* 2) Contador animado en los indicadores de impacto (ej. "4.00", "10.0 kg", "6.1%") */
if ('IntersectionObserver' in window && !reduceMotion) {
    const counters = document.querySelectorAll('.stat-value, .dashboard-stat-card strong');

    const countObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            const el = entry.target;
            countObserver.unobserve(el);

            const original = el.textContent.trim();
            const match = original.match(/^(\d+(?:\.\d+)?)(.*)$/);

            // Si trae separadores de miles u otro formato, se deja tal cual.
            if (!match || original.includes(',')) return;

            const final = parseFloat(match[1]);
            const decimals = (match[1].split('.')[1] || '').length;
            const suffix = match[2];
            const duration = 1100;
            const start = performance.now();

            const tick = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);

                el.textContent = (final * eased).toFixed(decimals) + suffix;

                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = original;
                }
            };

            requestAnimationFrame(tick);
        });
    }, { threshold: 0.6 });

    counters.forEach((el) => countObserver.observe(el));
}
