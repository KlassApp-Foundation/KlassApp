/*
 * Ledger shell: keep the client-side state on <html> across a page swap.
 *
 * Livewire's navigate copies the new page's <html> attributes onto the live element and removes the
 * rest. The server renders only `lang`, so a swap removed what the head prepaint had set in the browser:
 * the toshi-collapsed / ka-toshi-docked classes and the --toshi-w width. Head scripts never run again,
 * so Toshi docked open at 400px after every swap and the sidebar fell to the icon rail at 1024.
 *
 * Just before the swap this records the class and style of <html>; in onSwap (synchronous, before the
 * first paint of the new page) it puts them back over the server attributes and mirrors toshi-collapsed
 * onto the new <body>, as the Toshi embed does on a full load. Bound once (loaded in <head>).
 */
(function () {
    if (window.__kaSwapStateBound) return;
    window.__kaSwapStateBound = true;

    document.addEventListener('livewire:navigating', function (e) {
        if (!e.detail || typeof e.detail.onSwap !== 'function') return;
        var html = document.documentElement;
        var classes = Array.prototype.slice.call(html.classList);
        var style = html.getAttribute('style');

        e.detail.onSwap(function () {
            var h = document.documentElement;
            classes.forEach(function (c) { h.classList.add(c); });
            if (style) h.setAttribute('style', style);
            if (document.body) {
                document.body.classList.toggle('toshi-collapsed', h.classList.contains('toshi-collapsed'));
            }
        });
    });
})();
