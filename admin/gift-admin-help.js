/* Gift 0.5.10 | admin/gift-admin-help.js
 * Copy the installed optional prompt, with an accessible manual fallback.
 * Copyright attribution and distribution licence are not declared in this repository.
 */
(function () {
    'use strict';

    function start() {
        var button = document.getElementById('gift-copy-prompt');
        var prompt = document.getElementById('gift-ai-prompt');
        var status = document.getElementById('gift-copy-status');
        if (!button || !prompt || !status) {
            return;
        }
        button.hidden = false;
        function selectPrompt() {
            prompt.focus();
            prompt.select();
            prompt.setSelectionRange(0, prompt.value.length);
            status.textContent = button.getAttribute('data-copy-fallback');
        }
        button.addEventListener('click', function () {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                try {
                    navigator.clipboard.writeText(prompt.value).then(function () {
                        status.textContent = button.getAttribute('data-copy-success');
                    }, selectPrompt);
                    return;
                } catch (error) {
                    // Manual copy remains available if the API fails synchronously.
                }
            }
            selectPrompt();
        });
        if (window.location.hash === '#help-ai-prompt') {
            document.getElementById('help-ai-prompt').open = true;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
