{{-- Demo screen chrome from docs/design/2026-11-demo (pages 1-3 and FilterSheet).
     The rules live in public/css/ka-screen.css. A script inside the content
     yield is stripped when Vue mounts on #app, so this listener is pushed
     outside #app. The listeners are delegated on document, which a page swap keeps, so they bind
     once per document (a swap runs this again) and start at once (DOMContentLoaded never fires
     after a swap). --}}
@push('scripts')
<script>
(function () {
    if (window.__kaScreenBound) return;
    window.__kaScreenBound = true;
    document.addEventListener('click', function (event) {
        var open = event.target.closest('[data-ka-open-filters]');
        if (open) {
            var root = document.getElementById(open.getAttribute('data-ka-open-filters'));
            if (!root) return;
            root.querySelector('.ka-filter-panel').classList.add('is-open');
            root.querySelector('.ka-filter-backdrop').classList.add('is-open');
        }
        if (event.target.closest('[data-ka-close-filters]')) {
            document.querySelectorAll('.ka-filter-panel.is-open, .ka-filter-backdrop.is-open').forEach(function (node) {
                node.classList.remove('is-open');
            });
        }
        var ask = event.target.closest('[data-ka-ask-remove]');
        if (ask) {
            var dialog = document.getElementById(ask.getAttribute('data-ka-ask-remove'));
            if (dialog && dialog.showModal) dialog.showModal();
        }
    });
    document.addEventListener('change', function (event) {
        var field = event.target;
        if (field && field.form && field.tagName === 'SELECT' && field.form.classList.contains('ka-sheet-filters')) {
            field.form.submit();
        }
    });
})();
</script>
@endpush
