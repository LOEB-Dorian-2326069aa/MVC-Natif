const cart = document.getElementById('cart');

document.querySelectorAll('.add-to-cart-form').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        const feedback = document.getElementById('cart-feedback');
        const cartCount = document.getElementById('cart-count');
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            const result = await response.json();

            feedback.textContent = result.message;
            feedback.dataset.state = response.ok ? 'success' : 'error';
            if (response.ok && cartCount) {
                cartCount.textContent = `(${result.cartCount})`;
            }
        } catch {
            feedback.dataset.state = 'error';
        } finally {
            button.disabled = Number(form.elements.quantity.max) < 1;
        }
    });
});

if (cart) {
    const formatMoney = (amount) =>
        new Intl.NumberFormat('fr-FR', {
            style: 'currency',
            currency: 'EUR',
        }).format(amount);

    const updateTotals = () => {
        let totalHT = 0;

        document.querySelectorAll('.cart-row').forEach((row) => {
            const input = row.querySelector('.cart-quantity');
            const quantity = Math.max(0, Number.parseInt(input.value, 10) || 0);
            const priceHT = Number(row.dataset.priceHt);
            const lineTotal = Math.round(priceHT * quantity * 100) / 100;

            row.querySelector('.line-total').textContent = formatMoney(lineTotal);
            totalHT += lineTotal;
        });

        totalHT = Math.round(totalHT * 100) / 100;
        const tva = Math.round(totalHT * Number(cart.dataset.vatRate) * 100) / 100;
        const shipping = totalHT > 0 ? Number(cart.dataset.shipping) : 0;

        document.getElementById('total-ht').textContent = formatMoney(totalHT);
        document.getElementById('total-vat').textContent = formatMoney(tva);
        document.getElementById('total-shipping').textContent = formatMoney(shipping);
        document.getElementById('total-ttc').textContent =
            formatMoney(totalHT + tva + shipping);
    };

    document.querySelectorAll('.cart-quantity').forEach((input) => {
        input.addEventListener('input', updateTotals);
    });

    updateTotals();
}