import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Give every native form action immediate feedback and prevent duplicate writes.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.submitting === 'true') return;

    const button = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    if (!button || button.disabled) return;

    form.dataset.submitting = 'true';
    button.dataset.submitting = 'true';
    button.setAttribute('aria-busy', 'true');
    button.disabled = true;
});

document.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-submitting="true"]').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        delete button.dataset.submitting;
    });
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => delete form.dataset.submitting);
});

Alpine.start();
