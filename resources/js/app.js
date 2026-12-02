import './bootstrap';
import './site-messages';
import '../css/admin-site-messages.css';
import '../css/floating-support.css';
import { initializeSellerInvitation } from './seller-invitation';
import './store-usability';
import '../css/chat-commerce.css';
import '../css/product-detail.css';
import { initializeChatCommerce } from './chat-commerce';

import Alpine from 'alpinejs';
import { initializeSellerRegistration } from './seller-registration';
import { initializeBuyerAccount } from './buyer-account';
import { initializeShopForms } from './seller-store';
import { initializeStoreDialogs } from './store-dialogs';
import { initializeBuyerLocation } from './buyer-location';
import { initializeLocalDiscovery } from './local-discovery';
import '../css/local-discovery.css';
import { initializeModerator } from './moderator';
import { initializeSellerExperience } from './seller-experience';
import { initializeAppDialogs } from './app-dialogs';
import '../css/app-dialogs.css';
import { initializeReviews } from './reviews';
import { initializeFormSubmission } from './form-submission';
import { initializeStoreCarousels } from './store-carousel';
import '../css/store-carousel.css';

window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
});

window.Alpine = Alpine;

initializeAppDialogs();
initializeSellerInvitation();

Alpine.start();

document.querySelectorAll('[data-seller-wizard]').forEach(initializeSellerRegistration);
initializeBuyerAccount();
initializeShopForms();
initializeStoreDialogs();
initializeBuyerLocation();
initializeLocalDiscovery();
initializeModerator();
initializeChatCommerce();
initializeSellerExperience();
initializeReviews();
initializeFormSubmission();
initializeStoreCarousels();

document.querySelectorAll('[data-document-preview]').forEach((documentPanel) => {
    documentPanel.addEventListener('toggle', () => {
        if (!documentPanel.open) return;
        documentPanel.querySelectorAll('[data-preview-src]').forEach((preview) => {
            if (!preview.hasAttribute('src')) preview.src = preview.dataset.previewSrc;
        });
    });
});

// Measure actual rendered lines, including responsive font and width changes.
document.querySelectorAll('[data-story-text]').forEach(text => {
    const toggle = text.parentElement.querySelector('[data-story-toggle]');
    const measure = () => {
        if (toggle.getAttribute('aria-expanded') === 'true') return;
        toggle.hidden = text.scrollHeight <= text.clientHeight + 1;
    };
    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(expanded));
        text.classList.toggle('story-clamped', !expanded);
        toggle.textContent = expanded ? 'Ver menos' : 'Ver más…';
    });
    new ResizeObserver(measure).observe(text);
    document.fonts.ready.then(measure);
});
document.querySelectorAll('[data-word-limit]').forEach(field => {
    const validate = () => {
        const count = field.value.trim().split(/\s+/u).filter(Boolean).length;
        field.setCustomValidity(count > Number(field.dataset.wordLimit) ? `El texto no debe superar las ${field.dataset.wordLimit} palabras.` : '');
    };
    field.addEventListener('input', validate);
    validate();
});
