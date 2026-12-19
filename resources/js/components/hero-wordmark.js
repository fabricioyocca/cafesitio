/**
 * MANINA wordmark: letters rise once through a mask with a blur-to-sharp reveal and
 * then stay still. A single warm sheen (CSS) crosses them once, and a very small
 * pointer parallax follows the mouse on desktop. Nothing loops.
 */
export function initHeroWordmark(root, { gsap, reduceMotion }) {
    const letters = [...root.querySelectorAll('[data-hero-letter]')];
    const items = [...document.querySelectorAll('[data-hero-item]')];

    if (!letters.length) {
        return;
    }

    const markAnimated = (elements) => elements.forEach((element) => element.classList.add('is-animated'));

    if (reduceMotion) {
        markAnimated([...letters, ...items]);

        return;
    }

    // Hand over from the CSS pre-state to GSAP first, so GSAP doesn't parse the CSS transform as an offset.
    gsap.set(letters, { y: 0, yPercent: 105, filter: 'blur(14px)', opacity: 0 });
    gsap.set(items, { y: 24, opacity: 0 });
    markAnimated([...letters, ...items]);
    gsap.set(letters, { y: 0 });

    const timeline = gsap.timeline({ defaults: { ease: 'expo.out' } });
    timeline
        .to(letters, { yPercent: 0, filter: 'blur(0px)', opacity: 1, duration: 1.6, stagger: 0.09 }, 0.15)
        .to(items, { y: 0, opacity: 1, duration: 1.1, stagger: 0.08, ease: 'power3.out', clearProps: 'transform' }, 0.55)
        .add(() => {
            gsap.set(letters, { clearProps: 'filter,transform' });
            root.classList.add('is-revealed');
        });

    if (!window.matchMedia('(pointer: fine)').matches) {
        return;
    }

    const movers = letters.map((letter, index) => ({
        depth: 0.4 + (index % 3) * 0.3,
        x: gsap.quickTo(letter.parentElement, 'x', { duration: 1.4, ease: 'power3.out' }),
        y: gsap.quickTo(letter.parentElement, 'y', { duration: 1.4, ease: 'power3.out' }),
    }));
    let isHeroVisible = true;

    new IntersectionObserver(([entry]) => {
        isHeroVisible = entry.isIntersecting;
    }).observe(root);

    window.addEventListener('pointermove', (event) => {
        if (!isHeroVisible) {
            return;
        }

        const offsetX = event.clientX / window.innerWidth - 0.5;
        const offsetY = event.clientY / window.innerHeight - 0.5;
        movers.forEach(({ depth, x, y }) => {
            x(offsetX * 8 * depth);
            y(offsetY * 4 * depth);
        });
    }, { passive: true });
}
