// Soirra premium motion: reveal on scroll, gentle card tilt, header state.
// Progressive enhancement only — content is visible without JS.
export function setupPremium() {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('sr-js');

    const revealables = document.querySelectorAll('[data-reveal]');
    if (reduced || !('IntersectionObserver' in window)) {
        revealables.forEach((el) => el.classList.add('sr-in'));
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    entry.target.style.transitionDelay = `${Math.min(i * 60, 240)}ms`;
                    entry.target.classList.add('sr-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        revealables.forEach((el) => io.observe(el));
        // Safety: never leave hero content hidden.
        setTimeout(() => document.querySelectorAll('.ef-hero [data-reveal]').forEach((el) => el.classList.add('sr-in')), 900);
    }

    const header = document.querySelector('[data-site-header]');
    const onScroll = () => header?.classList.toggle('is-scrolled', window.scrollY > 24);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const tiltCleanups = [];
    if (fine && !reduced) {
        document.querySelectorAll('.ef-event-card, .ef-category-card').forEach((card) => {
            card.classList.add('sr-tilt');
            const move = (e) => {
                const r = card.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - 0.5;
                const y = (e.clientY - r.top) / r.height - 0.5;
                card.style.transform = `perspective(900px) rotateY(${x * 5}deg) rotateX(${-y * 5}deg) translateY(-4px)`;
            };
            const leave = () => { card.style.transform = ''; };
            card.addEventListener('pointermove', move);
            card.addEventListener('pointerleave', leave);
            tiltCleanups.push(() => {
                card.removeEventListener('pointermove', move);
                card.removeEventListener('pointerleave', leave);
            });
        });
    }

    return () => {
        window.removeEventListener('scroll', onScroll);
        tiltCleanups.forEach((fn) => fn());
    };
}
