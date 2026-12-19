/**
 * Scroll reveals and light parallax. Initial states are set here, so content is
 * always visible when JavaScript or motion is unavailable.
 */
export function initReveals({ gsap, ScrollTrigger }) {
    gsap.utils.toArray('[data-reveal]').forEach((element) => {
        gsap.from(element, {
            y: 28,
            opacity: 0,
            duration: 1.1,
            ease: 'power3.out',
            scrollTrigger: { trigger: element, start: 'top 88%', once: true },
        });
    });

    gsap.utils.toArray('[data-reveal-image]').forEach((frame) => {
        const image = frame.querySelector('img, iframe');
        const timeline = gsap.timeline({ scrollTrigger: { trigger: frame, start: 'top 85%', once: true } });
        timeline
            .from(frame, { clipPath: 'inset(12% 8% 12% 8% round 4px)', duration: 1.4, ease: 'expo.out' })
            .from(image, { scale: 1.18, duration: 1.8, ease: 'expo.out' }, 0);
    });

    gsap.utils.toArray('[data-parallax]').forEach((element) => {
        gsap.to(element, {
            yPercent: -8,
            ease: 'none',
            scrollTrigger: { trigger: element, start: 'top bottom', end: 'bottom top', scrub: 1 },
        });
    });

    gsap.utils.toArray('.gallery__grid').forEach((grid) => {
        gsap.from(grid.children, {
            y: 32,
            opacity: 0,
            duration: 1,
            stagger: 0.08,
            ease: 'power3.out',
            scrollTrigger: { trigger: grid, start: 'top 85%', once: true },
        });
    });

    ScrollTrigger.refresh();
}
