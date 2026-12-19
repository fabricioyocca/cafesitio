/**
 * Fixed header: scroll state, hide on scroll down, mobile menu and active section link.
 */
export function initSiteNav(header) {
    const toggle = header.querySelector('[data-nav-toggle]');
    const toggleLabel = header.querySelector('[data-nav-toggle-label]');
    const nav = header.querySelector('[data-site-nav]');
    const links = [...header.querySelectorAll('[data-nav-link]')];
    let lastScroll = window.scrollY;

    function setOpen(isOpen) {
        nav.classList.toggle('is-open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggleLabel.textContent = isOpen ? 'Cerrar menú' : 'Abrir menú';
        document.body.style.overflow = isOpen ? 'hidden' : '';
        header.classList.remove('is-hidden');
    }

    toggle?.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    links.forEach((link) => link.addEventListener('click', () => setOpen(false)));
    nav.querySelector('.site-nav__mobile-cta')?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
    window.matchMedia('(min-width: 901px)').addEventListener('change', (query) => query.matches && setOpen(false));

    window.addEventListener('scroll', () => {
        const current = window.scrollY;
        header.classList.toggle('is-scrolled', current > 12);
        const isMenuOpen = nav.classList.contains('is-open');
        header.classList.toggle('is-hidden', !isMenuOpen && current > lastScroll && current > window.innerHeight * 0.6);
        lastScroll = current;
    }, { passive: true });

    const sections = links
        .map((link) => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            links.forEach((link) => {
                const isActive = link.getAttribute('href') === `#${entry.target.id}`;
                link.classList.toggle('is-active', isActive);
                if (isActive) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        });
    }, { rootMargin: '-45% 0px -50% 0px' });

    sections.forEach((section) => observer.observe(section));
}
