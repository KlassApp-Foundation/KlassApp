{{-- SPDX-License-Identifier: MIT --}}
{{--
    Toshi panel embed — ONE source of truth for the role allow-list.
    Included by the shared dashboard shell (layouts/app.blade.php) and the
    SiteAdmin platform shell (layouts/superadmin-app.blade.php), so the two can
    no longer drift apart.
    Lives OUTSIDE #app so Vue never touches Alpine markup.

    Split-layout (2026-09-27 redesign, supersedes #823's pure-overlay Option B
    for the content area; the fixed-column geometry, z-index 32, and full-width
    navbar from #823 are deliberately PRESERVED — see toshi-ui.css dock block):
    - Default state: COLLAPSED. First render ships body.toshi-collapsed —
      confirmed via the inline class, not a post-load JS flip.
    - Content reflow: #app carries margin-right = current dock width (a CSS
      variable --toshi-w), so content never sits under the panel.
    - Resizable: [data-toshi-resize-handle] drags between 300 and 640px
      (min keeps the panel usable, max keeps ≥640px content at 1280).
    - Persistence: localStorage keys toshi_split_w / toshi_split_collapsed —
      same pattern as the #697 sidebar collapse (admin_sidebar_collapsed).
      Set pre-paint in this partial's script so there is no flash on load.
--}}
@auth
    @toshiUi
    @if(in_array(auth()->user()->usergroup_id, [1, 3, 4, 5, 11, 8, 10, 6, 7, 9]))
        @if($ledgerShell ?? false)
        {{-- Ledger shell: the panel (and its launcher) live in the shell under @persist, so a wire:navigate
             page swap keeps the same DOM node and with it the conversation, scroll position, a waiting
             approval card and the composer draft. A full reload rebuilds it from the server. --}}
        @persist('toshi')
        @endif
        @livewire('agent-toshi')
        @php
            $toshiMode = app(\App\Services\Toshi\ToshiUiSwitch::class)->mode()->value;
            $toshiPillLabel = match ($toshiMode) {
                'preview' => 'Meet Toshi',
                'assistant' => 'Talk',
                default => 'Setup guide',
            };
            $toshiSetupDone = 0;
            $toshiSetupTotal = 0;
            $toshiSchool = auth()->user()->school;
            if ($toshiSchool) {
                $toshiSetup = \App\Services\OnboardingStepsService::progress($toshiSchool, (int) auth()->id());
                $toshiSetupDone = (int) $toshiSetup['done'];
                $toshiSetupTotal = (int) $toshiSetup['total'];
            }
            // The launchers (side handle and entry pill) are for school admins and head
            // teachers only (ToshiUiSwitch::LAUNCHER_USERGROUPS). The pill also shows on
            // the dashboard and the onboarding screens only; elsewhere the handle alone
            // is the launcher. Other roles keep the panel and its other entry points.
            $toshiLauncher = app(\App\Services\Toshi\ToshiUiSwitch::class)->showsLauncher();
            $toshiPillPage = $toshiLauncher && request()->is('dashboard', '*/dashboard', 'onboarding', 'onboarding/*', '*/onboarding', '*/onboarding/*');
        @endphp
        @if($toshiLauncher)
        <div id="toshi-toggle-wrapper" class="toshi-toggle-wrapper" data-testid="toshi-toggle-wrapper"
             data-toshi-mode="{{ $toshiMode }}" data-toshi-user="{{ auth()->id() }}"
             data-setup-done="{{ $toshiSetupDone }}" data-setup-total="{{ $toshiSetupTotal }}"
             data-pill-page="{{ $toshiPillPage ? '1' : '0' }}">
            <button type="button" id="toshi-toggle" class="toshi-toggle" data-testid="toshi-toggle"
                aria-label="Open Toshi"
                title="{{ $toshiMode === 'preview' ? 'Toshi, coming soon' : 'Toshi' }}">
                <span class="toshi-handle-mark" aria-hidden="true">K</span>
            </button>
            <button type="button" id="toshi-entry-pill" class="toshi-entry-pill" data-testid="toshi-entry-pill"
                aria-label="Open Toshi">
                <span class="toshi-entry-ring" aria-hidden="true"><span class="toshi-entry-mark">K</span></span>
                <span class="toshi-entry-label">{{ $toshiPillLabel }}</span>
                @if($toshiMode === 'onboarding' && $toshiSetupTotal > $toshiSetupDone)
                    <span class="toshi-entry-chip" data-testid="toshi-entry-chip">{{ $toshiSetupDone }}/{{ $toshiSetupTotal }}</span>
                @endif
            </button>
            @toshiAssistant
            <span class="toshi-early-pill" aria-hidden="true">Early access</span>
            @endtoshiAssistant
        </div>
        @endif
        @if($ledgerShell ?? false)
        @endpersist
        @endif
        <script src="{{ asset('js/toshi-entry-pill.js') }}?v={{ filemtime(public_path('js/toshi-entry-pill.js')) }}"@if($ledgerShell ?? false) data-navigate-once @endif></script>
        <script{{ ($ledgerShell ?? false) ? ' data-navigate-once' : '' }}>
        (function () {
            var W_KEY = 'toshi_split_w';
            var C_KEY = 'toshi_split_collapsed';
            var MIN_W = 300, MAX_W = 640, DEFAULT_W = 380;
            var root, toggle;

            @if($ledgerShell ?? false)
            // Ledger shell (design handoff section 16, notes 2 and 3): the panel always opens at 400px and
            // the width is not remembered. It resizes 360 to 560 (360 to 440 below 1440), and the edge stops
            // where the page would drop below 520px of content. Below 768px the panel is a bottom split.
            var LEDGER = document.body.hasAttribute('data-ledger-shell');
            var PHONE = window.matchMedia('(max-width: 767px)');
            if (LEDGER) { MIN_W = 360; MAX_W = 560; DEFAULT_W = 400; }

            function ledgerMaxW() {
                var cap = window.innerWidth >= 1440 ? 560 : 440;
                var sidebar = document.documentElement.classList.contains('ka-toshi-docked') && window.innerWidth < 1280 ? 64 : 248;
                return Math.max(MIN_W, Math.min(cap, window.innerWidth - sidebar - 520));
            }
            function clampW(w) {
                w = parseInt(w, 10);
                if (!w || isNaN(w)) return DEFAULT_W;
                return Math.min(LEDGER ? ledgerMaxW() : MAX_W, Math.max(MIN_W, w));
            }
            @else
            function clampW(w) { w = parseInt(w, 10); if (!w || isNaN(w)) return DEFAULT_W; return Math.min(MAX_W, Math.max(MIN_W, w)); }
            @endif

            // ── Persisted state was applied pre-paint by
            //    layouts/partials/toshi-prepaint.blade.php in <head> (html-level
            //    class survives Livewire's morph; the body class is mirrored
            //    below so ALL existing body.toshi-collapsed CSS keeps working).

            function syncToggleGlyph() {
                // The collapsed handle keeps its K mark and its server-rendered tooltip.
            }

            function persist() {
                try {
                    localStorage.setItem(C_KEY, document.body.classList.contains('toshi-collapsed') ? '1' : '0');
                } catch (e) {}
            }

            function setCollapsed(collapsed) {
                document.body.classList.toggle('toshi-collapsed', collapsed);
                document.documentElement.classList.toggle('toshi-collapsed', collapsed);
                @if($ledgerShell ?? false)
                if (LEDGER) {
                    // The one hook the icon rail and the docked layout read (see css/ledger-shell.css).
                    document.documentElement.classList.toggle('ka-toshi-docked', !collapsed);
                    document.documentElement.style.setProperty('--toshi-w', DEFAULT_W + 'px'); // opens at 400 every time
                    document.documentElement.style.removeProperty('--ka-split-h');
                }
                @endif
                syncToggleGlyph();
                persist();
                if (window.toshiSyncLauncher) window.toshiSyncLauncher();
                try {
                    window.dispatchEvent(new CustomEvent('toshi-collapsed-changed', { detail: { collapsed: !!collapsed } }));
                } catch (e) {}
                if (collapsed) {
                    var which = window.toshiLauncherReturn === 'pill' ? 'toshi-entry-pill' : 'toshi-toggle';
                    var back = document.getElementById(which);
                    if (!back || back.tabIndex < 0 || getComputedStyle(back).display === 'none') {
                        back = document.getElementById('toshi-toggle');
                    }
                    if (back && getComputedStyle(back).display !== 'none') back.focus();
                }
            }
            window.toshiSetCollapsed = setCollapsed; // inline handlers in the Livewire root call this

            function bindToggle() {
                root = document.querySelector('[data-toshi-root]');
                toggle = document.getElementById('toshi-toggle');
                // Mirror the html-level class (set pre-paint, morph-safe) onto
                // body so every existing body.toshi-collapsed rule applies.
                if (document.documentElement.classList.contains('toshi-collapsed')) {
                    document.body.classList.add('toshi-collapsed');
                } else {
                    document.body.classList.remove('toshi-collapsed');
                }
                @if($ledgerShell ?? false)
                if (LEDGER) {
                    document.documentElement.classList.toggle('ka-toshi-docked', !document.documentElement.classList.contains('toshi-collapsed'));
                }
                @endif
                syncToggleGlyph();
                if (toggle && !toggle.dataset.splitBound) {
                    toggle.dataset.splitBound = '1';
                    toggle.addEventListener('click', function () {
                        if (document.body.classList.contains('toshi-collapsed')) {
                            window.toshiLauncherReturn = 'handle';
                            if (window.toshiMarkPreviewSeen) window.toshiMarkPreviewSeen();
                            setCollapsed(false);
                        } else {
                            setCollapsed(true);
                        }
                    });
                }
                var entryPill = document.getElementById('toshi-entry-pill');
                if (entryPill && !entryPill.dataset.splitBound) {
                    entryPill.dataset.splitBound = '1';
                    entryPill.addEventListener('click', function () {
                        window.toshiLauncherReturn = 'pill';
                        if (window.toshiMarkPreviewSeen) window.toshiMarkPreviewSeen();
                        setCollapsed(false);
                    });
                    entryPill.addEventListener('keydown', function (e) {
                        if (e.key !== 'Enter') return;
                        window.toshiLauncherReturn = 'pill';
                        if (window.toshiMarkPreviewSeen) window.toshiMarkPreviewSeen();
                        setCollapsed(false);
                    });
                }
                if (window.toshiSyncLauncher) window.toshiSyncLauncher();
                else if (window.toshiPlaceEntryPill) window.toshiPlaceEntryPill();
                // Pill click expands (replaces the old delegated handler, same behavior)
                document.addEventListener('click', function (e) {
                    if (document.body.classList.contains('toshi-collapsed') && e.target.closest('.toshi-pill')) {
                        e.preventDefault();
                        setCollapsed(false);
                    }
                });
            }

            @if($ledgerShell ?? false)
            // Phone split view (Ledger, below 768px): the page keeps its 56px top bar plus 120px; Toshi takes the rest.
            function handleHeight() {
                var panel = document.querySelector('[data-toshi-root]');
                return panel ? panel.getBoundingClientRect().height : window.innerHeight / 2;
            }
            function setSplit(h) {
                var max = window.innerHeight - (56 + 120);
                h = Math.max(160, Math.min(max, Math.round(h)));
                document.documentElement.style.setProperty('--ka-split-h', h + 'px');
                var handle = document.querySelector('[data-toshi-resize-handle]');
                if (handle) {
                    handle.setAttribute('aria-valuemin', '160');
                    handle.setAttribute('aria-valuemax', String(max));
                    handle.setAttribute('aria-valuenow', String(h));
                }
            }
            function syncHandleOrientation() {
                var handle = document.querySelector('[data-toshi-resize-handle]');
                if (!handle || !LEDGER) return;
                handle.setAttribute('aria-orientation', PHONE.matches ? 'horizontal' : 'vertical');
                handle.setAttribute('aria-label', PHONE.matches ? 'Resize Toshi (drag, or Up and Down arrow keys)' : 'Resize Toshi panel (drag or arrow keys)');
                handle.setAttribute('aria-valuemin', PHONE.matches ? '160' : String(MIN_W));
                handle.setAttribute('aria-valuemax', PHONE.matches ? String(window.innerHeight - 176) : String(ledgerMaxW()));
                handle.setAttribute('aria-valuenow', PHONE.matches ? String(Math.round(handleHeight())) : String(DEFAULT_W));
            }
            @if($ledgerShell ?? false)
            if (LEDGER) {
                PHONE.addEventListener('change', function () { document.documentElement.style.removeProperty('--ka-split-h'); syncHandleOrientation(); });
                window.addEventListener('resize', syncHandleOrientation);
            }
            @endif
            @endif

            function bindResize() {
                var handle = document.querySelector('[data-toshi-resize-handle]');
                if (!handle || handle.dataset.splitBound) return;
                handle.dataset.splitBound = '1';
                var dragging = false;
                @if($ledgerShell ?? false)
                // Livewire re-renders the panel after first paint and resets the separator's aria values,
                // so they are brought up to date again whenever the separator is about to be used.
                handle.addEventListener('focus', syncHandleOrientation);
                handle.addEventListener('pointerenter', syncHandleOrientation);
                @endif

                handle.addEventListener('pointerdown', function (e) {
                    if (document.body.classList.contains('toshi-collapsed')) return;
                    dragging = true;
                    handle.setPointerCapture(e.pointerId);
                    document.body.classList.add('toshi-resizing');
                    e.preventDefault();
                });
                handle.addEventListener('pointermove', function (e) {
                    if (!dragging) return;
                    @if($ledgerShell ?? false)
                    if (LEDGER && PHONE.matches) { setSplit(window.innerHeight - e.clientY); return; }
                    @endif
                    var w = clampW(window.innerWidth - e.clientX);
                    document.documentElement.style.setProperty('--toshi-w', w + 'px');
                    handle.setAttribute('aria-valuenow', String(w));
                });
                function end(e) {
                    if (!dragging) return;
                    dragging = false;
                    document.body.classList.remove('toshi-resizing');
                    @if($ledgerShell ?? false)
                    if (LEDGER) return; // Ledger: the width is not remembered
                    @endif
                    try {
                        localStorage.setItem(W_KEY, (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--toshi-w'), 10) || DEFAULT_W) + '');
                    } catch (err) {}
                }
                handle.addEventListener('pointerup', end);
                handle.addEventListener('pointercancel', end);
                // Double-click resets the width to the default
                handle.addEventListener('dblclick', function () {
                    document.documentElement.style.setProperty('--toshi-w', DEFAULT_W + 'px');
                    @if($ledgerShell ?? false)
                    if (LEDGER) { document.documentElement.style.removeProperty('--ka-split-h'); return; }
                    @endif
                    try { localStorage.setItem(W_KEY, String(DEFAULT_W)); } catch (err) {}
                });
                // Keyboard resize: arrows ±10px (shift ±40), Home resets to default
                handle.addEventListener('keydown', function (e) {
                    if (document.body.classList.contains('toshi-collapsed')) return;
                    @if($ledgerShell ?? false)
                    if (LEDGER && PHONE.matches) {
                        // Phone split: Up and Down move the separator 10%, Home and End go to the limits.
                        var total = window.innerHeight, h = handleHeight();
                        var keys = { ArrowUp: h + total * 0.1, ArrowDown: h - total * 0.1, Home: total, End: 0 };
                        if (e.key in keys) { e.preventDefault(); setSplit(keys[e.key]); }
                        return;
                    }
                    @endif
                    var cur = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--toshi-w'), 10) || DEFAULT_W;
                    var step = e.shiftKey ? 40 : 10;
                    var next = null;
                    if (e.key === 'ArrowLeft') next = cur + step;
                    if (e.key === 'ArrowRight') next = cur - step;
                    if (e.key === 'Home') next = DEFAULT_W;
                    if (next !== null) {
                        e.preventDefault();
                        next = clampW(next);
                        document.documentElement.style.setProperty('--toshi-w', next + 'px');
                        @if($ledgerShell ?? false)
                        if (LEDGER) { handle.setAttribute('aria-valuenow', String(next)); return; }
                        @endif
                        try { localStorage.setItem(W_KEY, next + ''); } catch (err) {}
                    }
                });
            }

            // Livewire morphs can re-create the root; delegate-observe binding.
            document.addEventListener('DOMContentLoaded', function () { bindToggle(); bindResize(); });
            if (document.readyState !== 'loading') { bindToggle(); bindResize(); }
            @if($ledgerShell ?? false)
            window.addEventListener('livewire:navigated', function () { bindToggle(); bindResize(); syncHandleOrientation(); });
            @else
            window.addEventListener('livewire:navigated', function () { bindToggle(); bindResize(); });
            @endif
            @if($ledgerShell ?? false)
            if (LEDGER) { document.addEventListener('DOMContentLoaded', syncHandleOrientation); if (document.readyState !== 'loading') syncHandleOrientation(); }
            @endif
        })();
        </script>
    @endif
    @endtoshiUi
@endauth
