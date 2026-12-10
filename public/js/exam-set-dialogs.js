// Exam set page (board X2): opens the Change dates and Remove dialogs. A dialog the server asks
// for (a refused date, or ?dialog= from the list's Actions menu) opens when the page loads.
(function () {
    function dialog(name) {
        return document.querySelector('dialog[data-dialog="' + name + '"]');
    }

    function open(name) {
        var box = dialog(name);
        if (!box || box.open) {
            return;
        }
        var menu = document.querySelector('details.ledger-actions[open]');
        if (menu) {
            menu.removeAttribute('open');
        }
        box.showModal();
        var first = box.querySelector('input:not([type=hidden]), button[type=submit], button[data-close-dialog]');
        if (first) {
            first.focus();
        }
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-open-dialog]');
        if (opener) {
            event.preventDefault();
            open(opener.getAttribute('data-open-dialog'));
            return;
        }
        var closer = event.target.closest('[data-close-dialog]');
        if (closer) {
            event.preventDefault();
            closer.closest('dialog').close();
        }
    });

    var pending = document.querySelector('dialog[data-open-on-load]');
    if (pending) {
        open(pending.getAttribute('data-dialog'));
    }
})();
