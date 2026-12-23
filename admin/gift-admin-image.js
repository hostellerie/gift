/* Gift 0.5.11 | admin/gift-admin-image.js
 * Select public featured images from Core's native Rich Filemanager.
 * Copyright attribution and distribution licence are not declared in this repository.
 */
(function () {
    'use strict';

    function safeUrl(value, base) {
        try {
            var url = new URL(value, base);
            return (url.protocol === 'http:' || url.protocol === 'https:') && !url.username && !url.password
                ? url : null;
        } catch (error) {
            return null;
        }
    }

    function wire(group) {
        var field = group.querySelector('input[name="image_url"]');
        var button = group.querySelector('[data-gift-gallery]');
        var preview = group.querySelector('[data-gift-image-preview]');
        var status = group.querySelector('[data-gift-image-status]');
        var popup = null;
        var gallery = button ? safeUrl(button.getAttribute('data-gift-gallery'), window.location.href) : null;
        if (!field || !preview || !status) {
            return;
        }
        function refresh() {
            var url = field.value.trim() ? safeUrl(field.value, window.location.href) : null;
            if (url && /^https?:\/\//i.test(field.value)) {
                preview.src = url.href;
                preview.hidden = false;
            } else {
                preview.removeAttribute('src');
                preview.hidden = true;
            }
        }
        field.addEventListener('change', refresh);
        if (!gallery || gallery.origin !== window.location.origin) {
            return;
        }
        button.hidden = false;
        button.addEventListener('click', function () {
            status.textContent = '';
            popup = window.open(gallery.href, 'gift-image-gallery', 'width=1100,height=750,resizable=yes,scrollbars=yes');
            if (!popup) {
                status.textContent = button.getAttribute('data-popup-blocked');
            }
        });
        window.addEventListener('message', function (event) {
            if (!popup || event.source !== popup || event.origin !== gallery.origin
                || !event.data || event.data.source !== 'richfilemanager' || typeof event.data.preview_url !== 'string') {
                return;
            }
            var url = safeUrl(event.data.preview_url, gallery.href);
            // The native Filemanager supplies public paths. Reject connectors, folders and non-image files.
            if (!url || url.origin !== gallery.origin || !/\.(jpe?g|png|gif|webp|avif)$/i.test(url.pathname)) {
                status.textContent = button.getAttribute('data-invalid-image');
                return;
            }
            field.value = url.href;
            refresh();
            status.textContent = '';
            popup.close();
            popup = null;
            field.focus();
        });
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-gift-image-picker]'), wire);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
