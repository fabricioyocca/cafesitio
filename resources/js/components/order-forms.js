/**
 * Ordering from the table. Every form also works without JavaScript.
 */
export function initSubmitOnce(forms) {
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.isSubmitting) {
                event.preventDefault();
                return;
            }

            form.dataset.isSubmitting = 'true';
        });
    });

    // Restores the forms when the browser brings the page back from its history.
    window.addEventListener('pageshow', () => forms.forEach((form) => delete form.dataset.isSubmitting));
}

/**
 * Shows the price with the chosen extras. The server calculates the one that counts.
 */
export function initProductTotal(form) {
    const output = form.querySelector('[data-product-total]');
    const quantity = form.querySelector('[name="quantity"]');
    const extras = [...form.querySelectorAll('[data-price]')];

    function update() {
        const unit = extras
            .filter((extra) => extra.checked)
            .reduce((sum, extra) => sum + Number(extra.dataset.price), Number(form.dataset.basePrice));
        const total = (unit * Number(quantity.value)) / 100;

        output.textContent = `$\u00a0${total.toLocaleString('es-AR', { minimumFractionDigits: Number.isInteger(total) ? 0 : 2, maximumFractionDigits: 2 })}`;
    }

    form.addEventListener('change', update);
    update();
}
