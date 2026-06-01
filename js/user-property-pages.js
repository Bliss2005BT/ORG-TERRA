/**
 * User Property Pages - Inquiry and Messaging Functionality
 */

(function () {
    'use strict';

    function getAppRoot() {
        const pathname = window.location.pathname || '';
        const segments = pathname.split('/').filter(Boolean);
        if (segments.length === 0) {
            return '';
        }

        return '/' + segments[0];
    }

    function getSavePropertyEndpoint() {
        const root = getAppRoot();
        return root + '/php/save-property.php';
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function initInquiryForm() {
        const form = document.querySelector('.inquiry-form');
        if (!form) return;

        form.addEventListener('submit', function () {
            // Leave inquiry submission to the server-side form.
        });
    }

    function updateSaveButton(button, isSaved) {
        if (!button) {
            return;
        }

        const nextAction = isSaved ? 'unsave' : 'save';
        const label = isSaved ? 'Remove from Wishlist' : 'Save to Wishlist';
        button.dataset.action = nextAction;
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.classList.toggle('is-saved', isSaved);

        if (button.classList.contains('btn-wishlist-icon')) {
            button.innerHTML = `<i class="${isSaved ? 'fa-solid' : 'fa-regular'} fa-heart" aria-hidden="true"></i>`;
            return;
        }

        button.textContent = label;
    }

    function initSaveProperty() {
        const endpoint = getSavePropertyEndpoint();

        document.addEventListener('click', function (e) {
            const button = e.target.closest('[data-save-property]');
            if (!button) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const listingId = button.dataset.listingId;
            const action = button.dataset.action || 'save';
            const body = new URLSearchParams({ listing_id: listingId, action, csrf_token: getCsrfToken() });

            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': getCsrfToken(),
                },
                body: body.toString(),
            })
                .then((response) => response.json())
                .then((data) => {
                    if (!data || !data.success) {
                        console.error('Unable to save property:', data && data.message);
                        return;
                    }

                    updateSaveButton(button, action === 'save');
                })
                .catch((error) => console.error('Error:', error));
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initInquiryForm();
            initSaveProperty();
        });
    } else {
        initInquiryForm();
        initSaveProperty();
    }
})();
