import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-gc-submit-lock]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
                button.dataset.gcOriginalText = button.textContent ?? '';
                button.textContent = button.dataset.gcLoadingLabel ?? '…';
                button.classList.add('opacity-60');
            });
        });
    });
});

