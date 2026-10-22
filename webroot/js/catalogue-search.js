(() => {
    'use strict';

    const form = document.querySelector('.product-search');
    const input = form?.querySelector('input[name="q"]');
    if (!form || !input) {
        return;
    }

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
})();
