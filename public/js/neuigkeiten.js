/*
 * "Was ist neu" after an update (issue #145, docs/spec/06-oberflaeche.md
 * section 7). The layout renders the news as an open, non-modal <dialog> -
 * without a script a box at the top of the page with the form
 * "Verstanden". This script turns it into a modal dialog with the focus on
 * its heading. Every way of closing it counts as seen: "Verstanden" posts
 * the form itself; "Schließen" and Escape close the dialog, and the close
 * sends the same POST (with the CSRF token of the form) in the background.
 *
 * einrichten() is plain logic on a dialog-like object, tested with
 * node --test (tests/js/neuigkeiten.test.js).
 */
(function () {
    'use strict';

    /**
     * The POST of the form, without leaving the page. The answer is a
     * redirect back to the page; it is not followed.
     *
     * @param {string} url
     * @param {string} token
     */
    function senden(url, token) {
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-Token': token, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=' + encodeURIComponent(token),
            credentials: 'same-origin',
            redirect: 'manual',
            keepalive: true,
        }).catch(function () { /* the dialog comes again on the next page */ });
    }

    /**
     * @param {object} dialog the <dialog data-neuigkeiten>
     * @param {function(string, string): void} post sends the "seen"
     * @returns {boolean} whether the dialog was set up
     */
    function einrichten(dialog, post) {
        var formular = dialog.querySelector('form');
        if (!formular || typeof dialog.showModal !== 'function') {
            return false;
        }
        var url = formular.getAttribute('action');
        var tokenFeld = formular.querySelector('input[name="_csrf"]');
        var erledigt = false;

        // "Verstanden" posts the form and leaves the page - nothing to send.
        formular.addEventListener('submit', function () {
            erledigt = true;
        });

        dialog.addEventListener('close', function () {
            // A close event while the dialog is open again is the stale one
            // of switching it from the box to the modal dialog.
            if (erledigt || dialog.open) {
                return;
            }
            erledigt = true;
            post(url, tokenFeld ? tokenFeld.value : '');
        });

        var schliessen = dialog.querySelector('[data-neuigkeiten-schliessen]');
        if (schliessen) {
            schliessen.addEventListener('click', function (ereignis) {
                ereignis.preventDefault();
                dialog.close();
            });
        }

        // From the box in the page to the modal dialog.
        if (dialog.open) {
            dialog.removeAttribute('open');
        }
        dialog.showModal();
        var titel = dialog.querySelector('#neuigkeiten-titel');
        if (titel && typeof titel.focus === 'function') {
            titel.focus();
        }

        return true;
    }

    if (typeof module === 'object' && module.exports) {
        module.exports = { einrichten: einrichten };
    }

    if (typeof document === 'undefined') {
        return;
    }

    var dialog = document.querySelector('dialog[data-neuigkeiten]');
    if (dialog) {
        einrichten(dialog, senden);
    }
}());
