import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initReveals } from './animations/reveal.js';
import { initHeroWordmark } from './components/hero-wordmark.js';
import { initLightbox } from './components/lightbox.js';
import { initMenuFilter } from './components/menu-filter.js';
import { initConditionalFields, initPaymentTotal, initProductTotal, initSubmitOnce } from './components/order-forms.js';
import { initSiteNav } from './components/site-nav.js';

gsap.registerPlugin(ScrollTrigger);

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const header = document.querySelector('[data-site-header]');
if (header) {
    initSiteNav(header);
}

const wordmark = document.querySelector('[data-hero-wordmark]');
if (wordmark) {
    initHeroWordmark(wordmark, { gsap, reduceMotion });
}

const menuFilters = document.querySelector('[data-menu-filters]');
if (menuFilters) {
    initMenuFilter(menuFilters, { gsap, reduceMotion });
}

const productForm = document.querySelector('[data-product-form]');
if (productForm) {
    initProductTotal(productForm);
}

const paymentForm = document.querySelector('[data-payment-form]');

if (paymentForm) {
    initPaymentTotal(paymentForm);
}

document.querySelectorAll('[data-shown-when]').forEach(initConditionalFields);

const singleSubmitForms = [...document.querySelectorAll('[data-submit-once]')];
if (singleSubmitForms.length) {
    initSubmitOnce(singleSubmitForms);
}

const gallery = document.querySelector('[data-gallery]');
if (gallery) {
    initLightbox(gallery);
}

if (!reduceMotion) {
    initReveals({ gsap, ScrollTrigger });
}
