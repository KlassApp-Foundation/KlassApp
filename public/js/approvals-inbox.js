// Approvals inbox (board: screens/approvals). Swap-safe: everything binds through delegated
// listeners or kaOnPageReady, so a wire:navigate swap re-runs cleanly on the new page.
(function () {
    var REASON_PLACEHOLDER = 'REASON_PLACEHOLDER';

    function syncDecline() {
        var pick = document.getElementById('appr-reason');
        var freeWrap = document.getElementById('appr-reason-text-wrap');
        var free = document.getElementById('appr-reason-text');
        var comments = document.getElementById('appr-comments');
        var waText = document.getElementById('appr-wa-text');
        var msgp = document.querySelector('.appr-msgp[data-template]');

        var text = '';
        if (pick) {
            var chosen = pick.options[pick.selectedIndex];
            text = chosen ? chosen.getAttribute('data-text') || '' : '';
            if (freeWrap) {
                freeWrap.hidden = !(pick.value === 'other');
            }
            if (pick.value === 'other' && free) {
                text = free.value.trim();
            }
        } else {
            var freeOnly = document.getElementById('appr-reason-free');
            text = freeOnly ? freeOnly.value.trim() : '';
        }

        if (comments) {
            comments.value = text;
        }
        if (waText && msgp) {
            var template = msgp.getAttribute('data-template') || '';
            waText.textContent = template.split(REASON_PLACEHOLDER).join(text !== '' ? text : '…');
        }
    }

    // Esc or a click on the scrim goes back to the list (the dialog is a plain anchor-driven view).
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        var scr = document.querySelector('.appr-scr[data-back-url]');
        if (scr) {
            window.location.href = scr.getAttribute('data-back-url');
        }
    });
    document.addEventListener('click', function (event) {
        var scr = event.target.closest('.appr-scr[data-back-url]');
        if (scr && event.target === scr) {
            window.location.href = scr.getAttribute('data-back-url');
            return;
        }
        var closer = event.target.closest('.appr-toast__close');
        if (closer) {
            var toast = closer.closest('.appr-tst');
            if (toast) {
                toast.remove();
            }
        }
    });
    document.addEventListener('input', function (event) {
        if (event.target.closest('#appr-reason-text, #appr-reason-free')) {
            syncDecline();
        }
    });
    document.addEventListener('change', function (event) {
        if (event.target.id === 'appr-reason') {
            syncDecline();
        }
    });
    document.addEventListener('submit', function (event) {
        var form = event.target.closest('[data-testid="approvals-decline-form"]');
        if (form) {
            syncDecline();
        }
    });

    kaOnPageReady(function () {
        syncDecline();

        // The toast dismisses itself; it never blocks the next page's controls.
        var toast = document.querySelector('.appr-tst');
        if (toast) {
            window.setTimeout(function () {
                if (toast.isConnected) {
                    toast.classList.add('appr-tst--gone');
                }
            }, 6000);
        }
    });
})();
