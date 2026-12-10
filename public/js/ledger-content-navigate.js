/*
 * Ledger shell: every internal link swaps the page in place (Livewire.navigate), not only the sidebar.
 *
 * One central handler for the whole teacher shell. It listens on `window` in the bubble phase, so any
 * page handler that already called preventDefault() (a modal opener, a Vue @click.prevent, a confirm)
 * wins and this does nothing. Sidebar links keep their own wire:navigate attribute.
 *
 * A link is left to the browser (a full page load, or what the browser does for it) when any rule in
 * EXCLUSIONS matches. Each rule says why. To exclude one more link, add data-no-swap="<reason>" to it,
 * or add a rule here with its reason; never exclude a page silently.
 */
(function () {
    if (window.__kaContentNavigateBound) return;
    window.__kaContentNavigateBound = true;

    var FILE_PATH = /\/(download|pdf|export|print|template|preview)(\/|$)|\.(pdf|csv|xlsx?|zip|docx?)$/i;
    // Pages that own their own state: a swap must not drop a wizard step, a live marks form, or
    // fire a one-way release twice (same list the shelved #1389 used, extended to the admin paths).
    var STATEFUL_PATH = /\/admin\/onboarding(\/|$)|\/marks\/enter|\/marks\/releases/i;
    var SHELL_PATH = /^\/(teacher|admin|subadmin)(\/|$)/;

    var EXCLUSIONS = [
        { reason: 'opens in another tab or window', test: function (a) { var t = a.getAttribute('target'); return !!t && t !== '_self'; } },
        { reason: 'download link', test: function (a) { return a.hasAttribute('download'); } },
        { reason: 'opted out on the link (data-no-swap)', test: function (a) { return a.hasAttribute('data-no-swap'); } },
        { reason: 'not a web link (mailto:, tel:, javascript:)', test: function (a, u) { return u.protocol !== 'http:' && u.protocol !== 'https:'; } },
        { reason: 'external site', test: function (a, u) { return u.origin !== window.location.origin; } },
        { reason: 'jump within the same page (#anchor)', test: function (a, u) { return a.getAttribute('href').charAt(0) === '#' || (u.pathname === location.pathname && u.search === location.search && u.hash !== ''); } },
        { reason: 'outside the Ledger shells (another layout loads other scripts)', test: function (a, u) { return ! SHELL_PATH.test(u.pathname); } },
        { reason: 'the page owns its state (onboarding wizard, marks entry, marks release)', test: function (a, u) { return STATEFUL_PATH.test(u.pathname); } },
        { reason: 'file response (PDF, spreadsheet, export, print, mark template, report card preview)', test: function (a, u) { return FILE_PATH.test(u.pathname); } },
    ];

    function excluded(a, url) {
        for (var i = 0; i < EXCLUSIONS.length; i++) {
            if (EXCLUSIONS[i].test(a, url)) return EXCLUSIONS[i].reason;
        }
        return null;
    }

    window.kaContentNavigateExclusion = function (a) {
        try { return excluded(a, new URL(a.href, location.href)); } catch (e) { return 'unparseable href'; }
    };

    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (!document.body || !document.body.hasAttribute('data-ledger-shell')) return;
        if (!window.Livewire || typeof window.Livewire.navigate !== 'function') return;
        var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('wire:navigate')) return;
        if (window.kaContentNavigateExclusion(a)) return;
        e.preventDefault();
        window.Livewire.navigate(a.href);
    });
})();
