/* Gift 0.5.11 | admin/gift-admin-editor.js
 * Progressive integration with the installed Geeklog Advanced Editor.
 * Copyright attribution and distribution licence are not declared in this repository.
 */
(function () {
    'use strict';

    function asHtml(text) {
        var node = document.createElement('p');
        node.textContent = text;
        return '<p>' + node.innerHTML.replace(/\r?\n/g, '<br>') + '</p>';
    }

    function asText(html) {
        // A template is inert: no content is inserted into the page.
        var template = document.createElement('template');
        template.innerHTML = html;
        Array.prototype.forEach.call(template.content.querySelectorAll('br, p, div, li, h2, h3, h4, blockquote'), function (node) {
            if (node.tagName === 'BR') {
                node.parentNode.replaceChild(document.createTextNode('\n'), node);
            } else {
                node.appendChild(document.createTextNode('\n'));
            }
        });
        return template.content.textContent.replace(/\n+$/, '');
    }

    function wire(group, adapter) {
        var id = group.getAttribute('data-gift-editor');
        var mode = document.getElementById(id + '-mode');
        var formats = document.getElementById(id + '-format');
        var content = document.getElementById(id + '-content');
        var visual = document.getElementById(id + '-visual');
        var inherit = group.querySelector('input[type=checkbox]');
        var plainControl = group.querySelector('[data-gift-plain-control]');
        var richControl = group.querySelector('[data-gift-rich-control]');
        var formatsControl = group.querySelector('[data-gift-format-controls]');
        var initialized = false;
        var previous;

        function getRich() {
            try {
                return initialized ? adapter.getContent(visual.id) : visual.value;
            } catch (error) {
                return visual.value;
            }
        }

        function loadRich(html) {
            visual.value = html;
            richControl.hidden = false;
            if (!initialized) {
                try {
                    // Core toolbar level 2 includes block headings on the TinyMCE adapter.
                    adapter.newEditor(visual.id, {toolbar: 2});
                    initialized = true;
                } catch (error) {
                    initialized = false;
                }
            } else {
                try {
                    adapter.setContent(visual.id, html);
                } catch (error) {
                    visual.value = html;
                }
            }
        }

        function update() {
            var selected = formats.value;
            var usingRich = !inherit.checked && selected === 'html';
            if (usingRich && previous !== 'html') {
                loadRich(mode.value === 'html' ? content.value : asHtml(content.value));
                mode.value = 'html';
            } else if (previous === 'html' && !inherit.checked && !usingRich) {
                content.value = asText(getRich());
                mode.value = 'plain';
            } else if (!usingRich && !inherit.checked && mode.value !== 'plain') {
                content.value = asText(content.value);
                mode.value = 'plain';
            }
            if (inherit.checked && previous === 'html') {
                content.value = getRich();
            }
            content.readOnly = false;
            plainControl.hidden = usingRich || inherit.checked;
            richControl.hidden = !usingRich;
            formatsControl.hidden = inherit.checked;
            previous = usingRich ? 'html' : 'plain';
        }

        var unavailable = group.querySelector('[data-gift-format-unavailable]');
        if (unavailable) {
            unavailable.hidden = true;
        }
        if (group.hasAttribute('data-gift-prefer-visual')) {
            formats.value = 'html';
        }
        formats.addEventListener('change', update);
        inherit.addEventListener('change', update);
        content.form.addEventListener('submit', function () {
            if (!inherit.checked && mode.value === 'html') {
                content.value = getRich();
            }
        });
        update();
    }

    function start() {
        var core = window.AdvancedEditor;
        var adapter = core && core.api && core.api[window.geeklogEditorName];
        if (!adapter || typeof adapter.newEditor !== 'function' || typeof adapter.getContent !== 'function') {
            return;
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-gift-editor]'), function (group) {
            wire(group, adapter);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
