/**
 * Accessible gallery lightbox built on <dialog>. Without JavaScript the links open the image.
 */
export function initLightbox(gallery) {
    const dialog = document.querySelector('[data-lightbox]');
    const links = [...gallery.querySelectorAll('[data-gallery-item]')];

    if (!dialog || typeof dialog.showModal !== 'function' || !links.length) {
        return;
    }

    const image = dialog.querySelector('[data-lightbox-image]');
    const caption = dialog.querySelector('[data-lightbox-caption]');
    let currentIndex = 0;
    let opener = null;

    function show(index) {
        currentIndex = (index + links.length) % links.length;
        const link = links[currentIndex];
        image.src = link.href;
        image.alt = link.querySelector('img')?.alt ?? '';
        caption.textContent = link.dataset.caption ?? '';
    }

    links.forEach((link, index) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            opener = link;
            show(index);
            dialog.showModal();
            dialog.querySelector('[data-lightbox-close]').focus();
        });
    });

    dialog.querySelector('[data-lightbox-prev]').addEventListener('click', () => show(currentIndex - 1));
    dialog.querySelector('[data-lightbox-next]').addEventListener('click', () => show(currentIndex + 1));
    dialog.querySelector('[data-lightbox-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            show(currentIndex - 1);
        } else if (event.key === 'ArrowRight') {
            show(currentIndex + 1);
        }
    });
    dialog.addEventListener('close', () => opener?.focus());
}
