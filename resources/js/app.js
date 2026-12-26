import './bootstrap';
import './push';
import './echo';

import '@tabler/core/dist/js/tabler.min.js';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

window.toggleTheme = function () {
    try {
        const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', current);
        localStorage.setItem('helpdeskai-theme', current);
    } catch (e) {}
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const accountButton = event.target.closest('[data-demo-account]');
    if (!accountButton) return;

    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    if (!(emailInput instanceof HTMLInputElement) || !(passwordInput instanceof HTMLInputElement)) return;

    emailInput.value = accountButton.dataset.demoEmail || '';
    passwordInput.value = accountButton.dataset.demoPassword || '';
    emailInput.dispatchEvent(new Event('input', { bubbles: true }));
    passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
    emailInput.focus();
});
