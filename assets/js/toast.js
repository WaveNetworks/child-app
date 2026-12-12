/**
 * toast.js — Toast notification system for child-app
 * Vanilla JS, no dependencies beyond Bootstrap 5.
 *
 * Two modes:
 *   1. Auto-converts session flash messages (data-toast attributes on #toast-data)
 *   2. Manual: showToast('success', 'Item saved!') from JS/AJAX callbacks
 *
 * Toast types: success, danger, warning, info
 */

(function () {
    'use strict';

    var CONTAINER_ID = 'toastContainer';
    var AUTO_HIDE_MS = 5000;
    var counter = 0;

    // Icon map for toast types
    var icons = {
        success: 'bi-check-circle-fill',
        danger:  'bi-x-circle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info:    'bi-info-circle-fill'
    };

    var labels = {
        success: 'Success',
        danger:  'Error',
        warning: 'Warning',
        info:    'Info'
    };

    /**
     * Ensure the fixed toast container exists in the DOM.
     */
    function getContainer() {
        var el = document.getElementById(CONTAINER_ID);
        if (!el) {
            el = document.createElement('div');
            el.id = CONTAINER_ID;
            el.className = 'toast-container position-fixed top-0 end-0 p-3';
            el.style.zIndex = '1090';
            document.body.appendChild(el);
        }
        return el;
    }

    /**
     * Show a toast notification.
     *
     * @param {string} type    - 'success' | 'danger' | 'warning' | 'info'
     * @param {string} message - plain text; escaped (task #2979). Only a literal <br> survives,
     *                           because flash errors are implode('<br>', $errs) everywhere.
     * @param {object} opts    - Optional: { delay: ms, title: string, html: true for TRUSTED markup only }
     */
    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function safeText(s) {
        return esc(s).replace(/&lt;br\s*\/?&gt;/gi, '<br>');
    }

    window.showToast = function (type, message, opts) {
        opts = opts || {};
        var delay = parseInt(opts.delay, 10) || AUTO_HIDE_MS;
        if (!icons[type]) type = 'info';
        var title = opts.html ? (opts.title || labels[type] || 'Notice') : esc(opts.title || labels[type] || 'Notice');
        message   = opts.html ? message : safeText(message);
        var icon  = icons[type];
        var id    = 'toast-' + (++counter);

        var html =
            '<div id="' + id + '" class="toast" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="' + delay + '">' +
                '<div class="toast-header">' +
                    '<i class="bi ' + icon + ' text-' + type + ' me-2"></i>' +
                    '<strong class="me-auto">' + title + '</strong>' +
                    '<small class="text-muted">just now</small>' +
                    '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>' +
                '</div>' +
                '<div class="toast-body">' + message + '</div>' +
            '</div>';

        var container = getContainer();
        container.insertAdjacentHTML('beforeend', html);

        var toastEl = document.getElementById(id);
        var toast   = new bootstrap.Toast(toastEl);
        toast.show();

        // Clean up DOM after hidden
        toastEl.addEventListener('hidden.bs.toast', function () {
            toastEl.remove();
        });
    };

    /**
     * On page load: read session flash data from hidden element and fire toasts.
     * The template outputs: <div id="toast-data" data-success="..." data-error="...">
     */
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('toast-data');
        if (!el) return;

        var map = {
            success: el.getAttribute('data-success'),
            danger:  el.getAttribute('data-error'),
            warning: el.getAttribute('data-warning'),
            info:    el.getAttribute('data-info')
        };

        Object.keys(map).forEach(function (type) {
            if (map[type]) {
                showToast(type, map[type]);
            }
        });
    });
})();

// data-toast-type="success" data-toast-msg="Saved" on a button shows that toast (replaces onclick="showToast(...)").
document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('[data-toast-msg]') : null;
    if (el && typeof showToast === 'function') showToast(el.getAttribute('data-toast-type') || 'info', el.getAttribute('data-toast-msg'));
});
