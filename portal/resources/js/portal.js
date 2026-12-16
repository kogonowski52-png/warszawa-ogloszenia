import './advertising.js';
import './adsense.js';
import './monetization.js';
import './jobs.js';
import './listings.js';
import './cms.js';
import Alpine from '@alpinejs/csp';

Alpine.data('drawer', () => ({
    show() {
        this.$refs.dialog.showModal();
    },
    close() {
        this.$refs.dialog.close();
    },
}));
Alpine.start();

const adminDisclosure = document.querySelector('[data-admin-disclosure]');
if (adminDisclosure) {
    const mobileAdmin = window.matchMedia('(max-width: 840px)');
    const adaptAdminMenu = () => { adminDisclosure.open = !mobileAdmin.matches; };
    adaptAdminMenu();
    mobileAdmin.addEventListener('change', adaptAdminMenu);
}

const emailToken = document.querySelector('[data-email-token]');
if (emailToken) {
    const readEmailToken = () => {
        if (!/^#[a-zA-Z0-9]{48}$/.test(window.location.hash)) return;
        emailToken.value = window.location.hash.slice(1);
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
    };
    readEmailToken();
    window.addEventListener('hashchange', readEmailToken);
}

const accountForms = document.querySelectorAll('[data-account-form]');
for (const form of accountForms) {
    form.addEventListener('submit', event => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        const button = event.submitter;
        if (button instanceof HTMLButtonElement) {
            button.dataset.idleLabel = button.textContent;
            button.textContent = 'Zapisuję…';
            button.disabled = true;
        }
        form.setAttribute('aria-busy', 'true');
    });
}
window.addEventListener('pageshow', () => {
    for (const form of accountForms) {
        form.removeAttribute('aria-busy');
        for (const button of form.querySelectorAll('[data-idle-label]')) {
            button.textContent = button.dataset.idleLabel;
            button.disabled = false;
        }
    }
});

import './catalog.js';

const districtPhotos = document.querySelectorAll('img[data-district-photo]');
if (districtPhotos.length) {
    const show = photo => {
        photo.src = photo.dataset.districtPhoto;
        photo.removeAttribute('data-district-photo');
    };
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            for (const { isIntersecting, target } of entries) {
                if (!isIntersecting) continue;
                observer.unobserve(target);
                show(target);
            }
        }, { rootMargin: '100px 0px' });
        districtPhotos.forEach(photo => observer.observe(photo));
    } else {
        districtPhotos.forEach(show);
    }
}

if (document.querySelector('[data-thread],[data-inbox-poll],[data-communication-header]')) {
    void import('./communications.js');
}

if (document.querySelector('[data-company-gallery],[data-company-track],[data-company-reply]')) {
    void import('./companies.js');
}
