{{-- SPDX-License-Identifier: MIT --}}
{{--
    Toshi split-layout PRE-PAINT bootstrap (2026-09-27 redesign).
    Runs in <head> so the persisted width + collapsed state apply BEFORE first
    paint AND before Livewire's initial hydration snapshot — the embed script at
    body-end was reverted by Livewire's morph (it snapshots the body's class
    attribute during hydration and restores it), which silently undid the
    default-collapsed class. From <head> the class is present in the snapshot
    itself, so nothing reverts it.

    Keys mirror toshi-embed: toshi_split_w (300–640, default 380),
    toshi_split_collapsed ('0' = expanded; absent/'1' = collapsed default).
    Same localStorage pattern as the #697 sidebar collapse.
--}}
@auth
    @toshiUi
    @if(in_array(auth()->user()->usergroup_id, [1, 3, 4, 5, 11, 8, 10, 6, 7, 9]))
        @if($ledgerShell ?? false)
        {{-- Ledger shell: the panel always opens at 400px (width is not remembered) and the open or
             closed state is mirrored on <html> as ka-toshi-docked, the one hook the icon rail and the
             docked layout read. The class exists ONLY when the panel exists and is open, so a role
             without Toshi never gets the rail. --}}
        <script>
        (function () {
            try {
                // Hidden + transition-free until `load`: Toshi and the drawer must not paint
                // and flash out while the persisted state settles (removed in toshi-embed).
                document.documentElement.classList.add('ka-prepaint');
                document.documentElement.style.setProperty('--toshi-w', '400px');
                if (localStorage.getItem('toshi_split_collapsed') !== '0') {
                    document.documentElement.classList.add('toshi-collapsed');
                } else {
                    document.documentElement.classList.add('ka-toshi-docked');
                }
            } catch (e) {}
        })();
        </script>
        @else
        <script>
        (function () {
            try {
                var w = parseInt(localStorage.getItem('toshi_split_w'), 10);
                if (!w || isNaN(w)) w = 380;
                w = Math.min(640, Math.max(300, w));
                document.documentElement.style.setProperty('--toshi-w', w + 'px');
                if (localStorage.getItem('toshi_split_collapsed') !== '0') {
                    document.documentElement.classList.add('toshi-collapsed');
                }
            } catch (e) {}
        })();
        </script>
        @endif
    @endif
    @endtoshiUi
@endauth
