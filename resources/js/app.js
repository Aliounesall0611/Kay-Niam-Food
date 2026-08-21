import './bootstrap';
import 'bootstrap';

const revealElements = document.querySelectorAll('.home-reveal');

if (revealElements.length > 0 && 'IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('home-motion-ready');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });

    revealElements.forEach((element) => observer.observe(element));
}

// Confirmations centralisées : aucun gestionnaire JavaScript dans les vues Blade.
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');

    if (! form) return;

    const watchedField = form.querySelector(`[name="${form.dataset.confirmField || ''}"]:checked`);
    const watchedValues = (form.dataset.confirmValues || '').split(',').filter(Boolean);

    if (watchedValues.length > 0 && ! watchedValues.includes(watchedField?.value)) return;

    if (! window.confirm(form.dataset.confirm)) event.preventDefault();
});

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm]');

    if (! trigger || trigger.matches('form')) return;
    const ownerForm = trigger.closest('form');
    const watchedField = ownerForm?.querySelector(`[name="${trigger.dataset.confirmField || ''}"]:checked`);
    const watchedValues = (trigger.dataset.confirmValues || '').split(',').filter(Boolean);
    if (watchedValues.length > 0 && ! watchedValues.includes(watchedField?.value)) return;
    if (! window.confirm(trigger.dataset.confirm)) event.preventDefault();
});

const appRevealElements = document.querySelectorAll('.app-reveal');

if (appRevealElements.length > 0 && 'IntersectionObserver' in window && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('app-motion-ready');
    const appObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (! entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            appObserver.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.1 });

    appRevealElements.forEach((element, index) => {
        element.style.setProperty('--reveal-delay', `${Math.min(index * 45, 240)}ms`);
        appObserver.observe(element);
    });
}
