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

function formatPesos(amount) {
    return `$\u00a0${amount.toLocaleString('es-AR', { minimumFractionDigits: Number.isInteger(amount) ? 0 : 2, maximumFractionDigits: 2 })}`;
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

        output.textContent = formatPesos(total);
    }

    form.addEventListener('change', update);
    update();
}

/**
 * Shows what will be paid with the chosen tip. The server calculates the one that counts.
 */
export function initPaymentTotal(form) {
    const output = form.querySelector('[data-payment-total]');
    const other = form.querySelector('[data-other-tip]');

    function update() {
        const cents = Number(form.querySelector('[name="scope"]:checked, [name="scope"][type="hidden"]').dataset.cents);
        const tip = form.querySelector('[name="tip"]:checked').value;
        const isOther = tip === 'other';

        other.hidden = !isOther;
        other.querySelector('input').required = isOther;

        const percentage = Number(tip) || 0;
        const tipPesos = isOther ? Number(form.elements.tip_amount.value) || 0 : Math.round((cents * percentage) / 100 / 100);

        output.textContent = formatPesos(cents / 100 + tipPesos);
    }

    form.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
}

/**
 * Hides the fields that only matter for one of the choices, and requires them when shown.
 */
export function initConditionalFields(container) {
    const form = container.closest('form');
    const fields = container.querySelectorAll('input, select');

    function update() {
        const isShown = form.querySelector('[name="when"]:checked')?.value === container.dataset.shownWhen;

        container.hidden = !isShown;
        fields.forEach((field) => (field.required = isShown));
    }

    form.addEventListener('change', update);
    window.addEventListener('pageshow', update);
    update();
}
