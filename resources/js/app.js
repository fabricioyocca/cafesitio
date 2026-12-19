import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initFrameSequence } from './components/frame-sequence.js';

gsap.registerPlugin(ScrollTrigger);

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const frameSequence = document.querySelector('[data-frame-sequence]');
if (frameSequence && !reduceMotion) {
    initFrameSequence(frameSequence, { ScrollTrigger });
}

if (!reduceMotion) {
    gsap.timeline({ defaults: { ease: 'power3.out' } })
        .from('.reveal-logo', { opacity: 0, scale: 1.08, duration: 1.8 })
        .from('.reveal-item', { y: 34, opacity: 0, duration: 1.1, stagger: 0.12 }, '-=1.25');

    gsap.utils.toArray('.reveal-item').forEach((element) => {
        ScrollTrigger.create({
            trigger: element,
            start: 'top 86%',
            once: true,
            onEnter: () => gsap.to(element, { y: 0, opacity: 1, duration: 0.9, ease: 'power3.out' }),
        });
    });

    gsap.utils.toArray('.parallax-image img').forEach((image) => {
        gsap.to(image, {
            yPercent: -8,
            ease: 'none',
            scrollTrigger: {
                trigger: image.parentElement,
                start: 'top bottom',
                end: 'bottom top',
                scrub: 1,
            },
        });
    });

    gsap.to('.hero-logo', {
        yPercent: 12,
        scale: 1.04,
        ease: 'none',
        scrollTrigger: {
            trigger: '.hero',
            start: 'top top',
            end: 'bottom top',
            scrub: 1,
        },
    });
}
