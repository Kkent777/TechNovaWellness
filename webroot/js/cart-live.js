/* Progressive enhancement: normal POST forms remain usable without JavaScript. */
(() => {
    'use strict';
    const root = document.querySelector('[data-live-cart]');
    if (!root || !window.fetch || !window.AbortController) return;
    const status = root.querySelector('[data-cart-status]');
    const checkout = root.querySelector('.checkout-button');
    const rows = Array.from(root.querySelectorAll('[data-cart-update]'), form => {
        const card = form.closest('[data-product-id]');
        const input = form.querySelector('[name="quantity"]');
        return {form, card, input, id: Number(card.dataset.productId), unit: Number(card.dataset.unitCents),
            saved: Number(input.value), revision: 0, dirty: false};
    });
    status.textContent = 'Quantity changes save automatically.';
    let running = false;
    let failed = false;
    let timer;
    let issues = [];
    const valid = row => /^(0|[1-9][0-9]*)$/.test(row.input.value) && row.input.checkValidity();
    const unsaved = () => running || failed || rows.some(row => row.dirty);
    const pending = () => unsaved() || rows.some(row => !valid(row));
    const money = cents => (cents / 100).toFixed(2);
    function render() {
        let total = 0;
        for (const row of rows) {
            const quantity = valid(row) ? Number(row.input.value) : row.saved;
            const subtotal = quantity * row.unit;
            total += subtotal;
            row.card.querySelector('[data-line-subtotal]').textContent = '$' + money(subtotal);
            row.card.querySelector('[data-unit-price]').textContent = '$' + money(row.unit) + ' each';
        }
        root.querySelector('[data-cart-subtotal]').textContent = 'AUD $' + money(total);
        root.querySelector('[data-cart-total]').textContent = 'AUD $' + money(total);
        checkout.setAttribute('aria-disabled', String(pending() || issues.length > 0));
    }
    function schedule() {
        clearTimeout(timer);
        render();
        status.textContent = rows.some(row => !valid(row))
            ? 'Enter a whole-number quantity within the available stock.' : 'Saving quantity…';
        timer = setTimeout(save, 300);
    }
    async function save() {
        clearTimeout(timer);
        if (running || failed) return;
        const row = rows.find(item => item.dirty && valid(item));
        if (!row) return;
        const revision = row.revision;
        const body = new FormData(row.form);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 12000);
        running = true;
        render();
        try {
            const response = await fetch(row.form.action, {method: 'POST', body,
                credentials: 'same-origin', signal: controller.signal,
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
            if (response.status !== 200 && response.status !== 422) throw new Error('Save failed');
            const result = await response.json();
            if (typeof result.ok !== 'boolean' || !Array.isArray(result.cart?.items)) throw new Error('Invalid response');
            // Navigation represents the saved cart, including a rejected quantity's previous value.
            const count = result.cart.item_count;
            if (!Number.isSafeInteger(count) || count < 0) throw new Error('Invalid cart count');
            document.querySelectorAll('[data-cart-count]').forEach(badge => {
                badge.textContent = String(count);
            });
            document.querySelectorAll('[data-cart-link]').forEach(link => {
                link.setAttribute('aria-label', 'Cart, ' + count + (count === 1 ? ' item' : ' items'));
            });
            issues = result.cart.issues;
            // Requests are serial. Never replace a newer edit with an older response.
            for (const item of rows) {
                const line = result.cart.items.find(entry => entry.id === item.id);
                item.saved = line ? line.quantity : 0;
                if (line) {
                    item.unit = line.unit_cents;
                    item.input.max = line.available;
                }
            }
            if (row.revision === revision) {
                row.dirty = false;
                row.input.value = String(row.saved);
            }
            status.textContent = result.ok ? 'Cart saved.' : result.message;
            if (issues.length) status.textContent = issues.join(' ');
            // A removed row changes the page structure; refresh only after every edit has saved.
            if (!rows.some(item => item.dirty) && rows.some(item => item.saved === 0)) {
                running = false;
                failed = false;
                window.location.reload();
                return;
            }
        } catch (error) {
            failed = true;
            status.textContent = 'Could not save your changes. Check your connection and press Update quantity to retry.';
        } finally {
            clearTimeout(timeout);
            running = false;
            render();
        }
        if (!failed && rows.some(item => item.dirty && valid(item))) {
            status.textContent = 'Saving quantity…';
            save();
        } else if (rows.some(item => !valid(item))) {
            status.textContent = 'Enter a whole-number quantity within the available stock.';
        }
    }
    for (const row of rows) {
        row.input.addEventListener('input', () => {
            row.revision++;
            row.dirty = true;
            failed = false;
            schedule();
        });
        row.form.addEventListener('submit', event => {
            event.preventDefault();
            row.revision++;
            row.dirty = true;
            failed = false;
            schedule();
            save();
        });
    }
    // Capture before CakePHP's remove handler or checkout navigation can run.
    root.addEventListener('click', event => {
        const link = event.target.closest('a');
        // A saved cart can exceed current stock. Allow its normal POST removal,
        // but never let that POST race queued edits or an active quantity save.
        const blocked = link?.hasAttribute('data-cart-remove') ? unsaved() : pending();
        if (link && (blocked || (link === checkout && issues.length))) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (!failed) status.textContent = running
                ? 'Please wait for your quantity changes to finish saving, then try again.'
                : 'Save a valid quantity using Update quantity before continuing. Use zero to remove an unavailable item.';
        }
    }, true);
    window.addEventListener('beforeunload', event => {
        if (unsaved()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
})();
