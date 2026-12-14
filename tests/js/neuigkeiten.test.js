'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const { einrichten } = require('../../public/js/neuigkeiten.js');

// Just enough of the dialog of app/views/partials/neuigkeiten-dialog.php:
// rendered open (the box without a script), a form with the token and the
// button "Schließen". close() behaves like the browser's: open becomes
// false, then the close event fires.
function baueDialog() {
    const formular = new EventTarget();
    formular.getAttribute = (name) => (name === 'action' ? '/app/neuigkeiten/gesehen' : null);
    formular.querySelector = (sel) => (sel === 'input[name="_csrf"]' ? { value: 'token-123' } : null);

    const schliessen = new EventTarget();
    const titel = { fokussiert: false, focus() { this.fokussiert = true; } };

    const dialog = new EventTarget();
    dialog.open = true;
    dialog.modal = false;
    dialog.removeAttribute = (name) => {
        if (name === 'open') {
            dialog.open = false;
        }
    };
    dialog.showModal = () => {
        dialog.open = true;
        dialog.modal = true;
    };
    dialog.close = () => {
        dialog.open = false;
        dialog.modal = false;
        dialog.dispatchEvent(new Event('close'));
    };
    dialog.querySelector = (sel) => ({
        form: formular,
        '[data-neuigkeiten-schliessen]': schliessen,
        '#neuigkeiten-titel': titel,
    })[sel] ?? null;

    return { dialog, formular, schliessen, titel };
}

function mitPosts() {
    const posts = [];
    return { posts, post: (url, token) => posts.push([url, token]) };
}

test('opens the box as a modal dialog with the focus on its heading', () => {
    const { dialog, titel } = baueDialog();
    const { posts, post } = mitPosts();

    assert.equal(einrichten(dialog, post), true);
    assert.equal(dialog.open, true);
    assert.equal(dialog.modal, true);
    assert.equal(titel.fokussiert, true);
    assert.deepEqual(posts, []);
});

test('closing with Escape sends the POST with the token, once', () => {
    const { dialog } = baueDialog();
    const { posts, post } = mitPosts();
    einrichten(dialog, post);

    // Escape on a modal dialog: the browser fires cancel, then closes it.
    dialog.dispatchEvent(new Event('cancel'));
    dialog.close();
    dialog.dispatchEvent(new Event('close'));

    assert.deepEqual(posts, [['/app/neuigkeiten/gesehen', 'token-123']]);
});

test('"Schließen" closes the dialog instead of posting the form, and sends the POST', () => {
    const { dialog, schliessen } = baueDialog();
    const { posts, post } = mitPosts();
    einrichten(dialog, post);

    const klick = new Event('click', { cancelable: true });
    schliessen.dispatchEvent(klick);

    assert.equal(klick.defaultPrevented, true);
    assert.equal(dialog.open, false);
    assert.deepEqual(posts, [['/app/neuigkeiten/gesehen', 'token-123']]);
});

test('"Verstanden" posts the form itself - no second POST from the script', () => {
    const { dialog, formular } = baueDialog();
    const { posts, post } = mitPosts();
    einrichten(dialog, post);

    formular.dispatchEvent(new Event('submit'));
    dialog.close();

    assert.deepEqual(posts, []);
});

test('a stale close event while the dialog is open sends nothing', () => {
    const { dialog } = baueDialog();
    const { posts, post } = mitPosts();
    einrichten(dialog, post);

    dialog.dispatchEvent(new Event('close'));

    assert.deepEqual(posts, []);
});

test('without showModal the box stays as it is', () => {
    const { dialog } = baueDialog();
    delete dialog.showModal;
    const { post } = mitPosts();

    assert.equal(einrichten(dialog, post), false);
    assert.equal(dialog.open, true);
});
