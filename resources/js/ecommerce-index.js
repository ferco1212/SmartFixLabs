(() => {
    document.addEventListener('DOMContentLoaded', () => {
        const ecommerceRoot = document.getElementById('ecommerceViewRoot');
        const ecommerceButtons = Array.from(document.querySelectorAll('[data-view-scope="ecommerce"] .view-mode-btn'));
        const ecommerceStorageKey = 'smartfix.ecommerce.view.mode';
        const ecommerceValidModes = ['list', 'grid-3', 'grid-4', 'grid-5'];

        const applyEcommerceMode = (mode) => {
            if (!ecommerceRoot) {
                return;
            }

            ecommerceRoot.classList.remove('view-list', 'view-grid-3', 'view-grid-4', 'view-grid-5');
            ecommerceRoot.classList.add(mode === 'list' ? 'view-list' : `view-${mode}`);

            ecommerceButtons.forEach((button) => {
                button.classList.toggle('active', button.dataset.mode === mode);
            });
        };

        if (ecommerceRoot && ecommerceButtons.length > 0) {
            const savedMode = localStorage.getItem(ecommerceStorageKey);
            const initialMode = ecommerceValidModes.includes(savedMode) ? savedMode : 'grid-4';
            applyEcommerceMode(initialMode);

            ecommerceButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const mode = button.dataset.mode;
                    if (!ecommerceValidModes.includes(mode)) {
                        return;
                    }

                    applyEcommerceMode(mode);
                    localStorage.setItem(ecommerceStorageKey, mode);
                });
            });
        }

        const cartItemsContainer = document.getElementById('cart-items-container');
        const emptyCartMsg = document.getElementById('empty-cart-msg');
        const cartTotalEl = document.getElementById('cart-total');
        const checkoutBtn = document.getElementById('checkout-btn');
        const hiddenInputs = document.getElementById('cart-hidden-inputs');

        if (!cartItemsContainer || !emptyCartMsg || !cartTotalEl || !checkoutBtn || !hiddenInputs) {
            return;
        }

        let cart = [];

        const renderCart = () => {
            cartItemsContainer.replaceChildren();
            hiddenInputs.replaceChildren();

            if (cart.length === 0) {
                emptyCartMsg.classList.remove('d-none');
                checkoutBtn.disabled = true;
                cartTotalEl.textContent = '$0.00';
                return;
            }

            emptyCartMsg.classList.add('d-none');
            checkoutBtn.disabled = false;

            let total = 0;

            cart.forEach((item, index) => {
                const subtotal = item.price * item.qty;
                total += subtotal;

                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center p-2 border rounded border-theme';

                const left = document.createElement('div');
                const productName = document.createElement('div');
                productName.className = 'fw-bold small';
                productName.textContent = String(item.name || '');
                const details = document.createElement('div');
                details.className = 'text-muted small';
                details.textContent = `${item.qty} x $${item.price.toFixed(2)}`;
                left.appendChild(productName);
                left.appendChild(details);

                const right = document.createElement('div');
                right.className = 'd-flex align-items-center gap-2';
                const subtotalEl = document.createElement('span');
                subtotalEl.className = 'fw-bold small';
                subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-sm btn-outline-danger remove-item';
                removeBtn.dataset.index = String(index);
                removeBtn.textContent = 'x';
                right.appendChild(subtotalEl);
                right.appendChild(removeBtn);

                row.appendChild(left);
                row.appendChild(right);
                cartItemsContainer.appendChild(row);

                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = `items[${index}][product_id]`;
                idInput.value = item.product_id;

                const qtyInput = document.createElement('input');
                qtyInput.type = 'hidden';
                qtyInput.name = `items[${index}][qty]`;
                qtyInput.value = item.qty;

                hiddenInputs.appendChild(idInput);
                hiddenInputs.appendChild(qtyInput);
            });

            cartTotalEl.textContent = `$${total.toFixed(2)}`;
        };

        document.querySelectorAll('.add-to-cart-btn').forEach((button) => {
            button.addEventListener('click', () => {
                const productId = Number(button.dataset.productId);
                const name = button.dataset.name || '';
                const price = Number(button.dataset.price);

                if (Number.isNaN(productId) || Number.isNaN(price)) {
                    return;
                }

                const existing = cart.find((item) => item.product_id === productId);
                if (existing) {
                    existing.qty += 1;
                } else {
                    cart.push({ product_id: productId, name, price, qty: 1 });
                }

                renderCart();
            });
        });

        cartItemsContainer.addEventListener('click', (event) => {
            const button = event.target.closest('.remove-item');
            if (!button) {
                return;
            }

            const index = Number(button.dataset.index);
            if (Number.isNaN(index) || index < 0 || index >= cart.length) {
                return;
            }

            cart.splice(index, 1);
            renderCart();
        });
    });
})();
