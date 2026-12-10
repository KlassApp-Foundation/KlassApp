{{-- SPDX-License-Identifier: MIT --}}
{{--
    Toshi launcher, closed state (design board T4): one "Ask Toshi" button at the bottom right of the
    content column, in its own 64px strip. The strip is the last thing in the column and sticks to the
    bottom of the window, so the page scrolls above it and nothing is covered. Opening Toshi hides the
    strip; closing brings it back and puts focus on Ask Toshi (layouts/partials/toshi-embed.blade.php).
    School admins and head teachers only (ToshiUiSwitch::LAUNCHER_USERGROUPS); teachers come later.
--}}
@auth
    @toshiUi
    @if(app(\App\Services\Toshi\ToshiUiSwitch::class)->showsLauncher())
    <div id="toshi-launcher-strip" class="toshi-launcher-strip" data-testid="toshi-launcher-strip">
        <button type="button" id="toshi-launcher" class="toshi-launcher" data-testid="toshi-launcher"
                aria-controls="toshi-panel" aria-expanded="false">
            <span class="toshi-launcher-mark" aria-hidden="true">K</span>
            <span>Ask Toshi</span>
        </button>
    </div>
    @endif
    @endtoshiUi
@endauth
