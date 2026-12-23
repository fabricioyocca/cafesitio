/**
 * Category filter for the menu cards. Without JavaScript every card stays visible.
 */
export function initMenuFilter(filters, { gsap, reduceMotion }) {
    const grid = document.querySelector('[data-menu-grid]');
    const status = document.querySelector('[data-menu-status]');
    const buttons = [...filters.querySelectorAll('[data-filter]')];

    if (!grid) {
        return;
    }

    const cards = [...grid.querySelectorAll('[data-category]')];

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const filter = button.dataset.filter;
            buttons.forEach((candidate) => candidate.setAttribute('aria-pressed', String(candidate === button)));

            const visible = [];
            cards.forEach((card) => {
                const matches = filter === '*' || card.dataset.category === filter;
                card.hidden = !matches;
                if (matches) {
                    visible.push(card);
                }
            });

            if (grid.getBoundingClientRect().top < 0) {
                grid.scrollIntoView({ block: 'start' });
            }

            if (status) {
                status.textContent = `${visible.length} ${visible.length === 1 ? 'producto' : 'productos'} en ${filter === '*' ? 'toda la carta' : filter}.`;
            }

            if (!reduceMotion) {
                gsap.fromTo(visible, { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.6, stagger: 0.05, ease: 'power3.out', overwrite: true });
            }
        });
    });
}
