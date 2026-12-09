{{-- SPDX-License-Identifier: MIT --}}
@php
    // A role layout opts into the Ledger shell with @section('shell-class', 'ledger-shell').
    // Everything Ledger-specific hangs off this one switch, so layouts that do not set it render as before.
    // The shell links pages with wire:navigate (the body is swapped, Toshi stays under @persist).
    $ledgerShell = trim($__env->yieldContent('shell-class')) === 'ledger-shell';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('layouts.partials.favicon')
        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'KlassApp') }}</title>
        <!-- Styles -->

        @vite([
            'resources/assets/js/app.js',
            'resources/assets/sass/app.scss',
            'resources/css/tailwind.css',
        ])
        <link href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}" rel="stylesheet">
        <link href="{{ asset('css/dashboard-refresh.css') }}?v={{ filemtime(public_path('css/dashboard-refresh.css')) }}" rel="stylesheet">
        <link href="{{ asset('css/ka-screen.css') }}?v={{ filemtime(public_path('css/ka-screen.css')) }}" rel="stylesheet">
        <link href="{{ asset('vendor/toshi-ui/toshi-ui.css') }}?v={{ filemtime(public_path('vendor/toshi-ui/toshi-ui.css')) }}" rel="stylesheet">
        @if($ledgerShell)
        {{-- Ledger shell (design handoff 2026-12-02). Opt-in per layout through @section('shell-class'); loads after
             dashboard-refresh.css and toshi-ui.css so its body.ledger-shell rules win. No other role loads it. --}}
        <link href="{{ asset('css/ledger-shell.css') }}?v={{ filemtime(public_path('css/ledger-shell.css')) }}" rel="stylesheet">
        @endif
        <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700&display=swap" rel="stylesheet">
        {{-- Font Awesome removed — all icons migrated to inline SVGs (Jul 22, 2026) --}}
         <script>
        window.User = {!! json_encode(optional(auth()->user())->only('id')) !!}
    </script>

    {{-- Alpine is bundled with Livewire v3 — remove duplicate CDN load --}}

    <!-- new -->
    <script>
       window.AppConfig = {
          gtimetable_enabled: @json(config('gtimetable.enabled')),
          gquiz_enabled: @json(config('gquiz.enabled')),
          gexam_enabled: @json(config('gexam.enabled')),
          ginventory_enabled: @json(config('ginventory.enabled')),
          gchat_enabled: @json(config('gchat.enabled')),
          gtransport_enabled: @json(config('gtransport.enabled')),
          gcertificate_enabled: @json(config('gcertificate.enabled')),
          gtimetable_enabled: @json(config('gtimetable.enabled')),
          gvideoroom_enabled: @json(config('gvideoroom.enabled')),
          galumni_enabled: @json(config('galumni.enabled')),
          gfee_enabled: @json(config('gfee.enabled'))

       };
    </script>
        {{-- Page scripts start with kaOnPageReady, never DOMContentLoaded: a page swapped in by Livewire runs its body
             scripts again but DOMContentLoaded never fires, so the page would sit there inert. On a full load it waits
             for DOMContentLoaded (Vue has mounted #app by then); on a swap it waits for livewire:navigated, after
             app.js has mounted Vue on the new #app. kaOnPageLeave runs once when the page is swapped away, so a page
             can remove the document and window listeners it added. Every layout has it; only the shell swaps. --}}
        <script>
            window.kaOnPageReady = window.kaOnPageReady || function (fn) {
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn, { once: true });
                else document.addEventListener('livewire:navigated', fn, { once: true });
            };
            window.kaOnPageLeave = window.kaOnPageLeave || function (fn) {
                document.addEventListener('livewire:navigating', fn, { once: true });
            };
        </script>
        <script src="{{ asset('js/sweetalert.min.js') }}"@if($ledgerShell) data-navigate-once @endif></script>
        @if($ledgerShell)
        {{-- With wire:navigate, body scripts can be re-run on a swap (a second jQuery would orphan every delegated
             handler). Head scripts are merged by Livewire and never re-run, so jQuery and custom.js live here. --}}
        <script src="{{ asset('js/jquery.min.js') }}"></script>
        <script src="{{ asset('js/custom.js') }}?v={{ filemtime(public_path('js/custom.js')) }}" defer></script>
        {{-- Every internal link in the shell swaps in place, with an explicit exclusion list (see the file). --}}
        <script src="{{ asset('js/ledger-content-navigate.js') }}?v={{ filemtime(public_path('js/ledger-content-navigate.js')) }}" defer></script>
        {{-- A swap replaces the <html> attributes; this puts the Toshi state classes and width back before paint. --}}
        <script src="{{ asset('js/ledger-swap-state.js') }}?v={{ filemtime(public_path('js/ledger-swap-state.js')) }}" defer></script>
        @endif

    <!-- end -->

 <livewire:styles>
    @include('layouts.partials.toshi-prepaint', ['ledgerShell' => $ledgerShell])
    @php
        // The manual onboarding wizard hides Toshi entirely (see dashboard-refresh.css)
        // so its checklist cannot compete with the wizard.
        $manualWizardActive = request()->routeIs('admin.onboarding.wizard');
    @endphp
    </head>
    <body class="font-primary antialiased min-h-screen overflow-x-hidden{{ $manualWizardActive ? ' toshi-manual-wizard-active' : '' }}{{ $ledgerShell ? ' ledger-shell' : '' }}"@if($ledgerShell) data-ledger-shell @endif>
        <div id="sidebar-scrim" class="sidebar-scrim" hidden data-testid="sidebar-scrim"></div>
        <div id="app">
            @yield('base-navigation')
            <main class="flex w-full min-h-screen relative">
                <div class="sidebar self-stretch" id="app-sidebar-wrap">
                    @yield('base-sidebar')
                </div>
                <div class="bg-gray-200 dashboard-content-area flex-1 min-w-0 px-4{{ $ledgerShell ? ' ledger-page' : '' }}">
                    @yield('base-content')
                    @include('layouts.partials.toshi-launcher')
                </div>
            </main>
            @yield('base-footer')
        </div>

        @include('layouts.partials.toshi-embed', ['ledgerShell' => $ledgerShell])

        @include('layouts.partials.command-palette')

        @yield('outside-app')

        <!-- Scripts -->

        @unless($ledgerShell)
        <script src="{{ asset('js/jquery.min.js') }}"></script>
        <script src="{{ asset('js/custom.js') }}?v={{ filemtime(public_path('js/custom.js')) }}" defer></script>
        @endunless
        @stack('scripts')

        <livewire:scripts>

        <script>
   function klassShowToast(event) {
        var detail = event.detail || {};
        if (Array.isArray(detail)) { detail = detail[0] || {}; }
        var type = detail.type || 'info';
        var message = detail.message || '';
        var title = detail.title || '';
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr[type](message, title);
            window.toastr.options = { closeButton: true, progressBar: true, positionClass: 'bottom-right' };
            return;
        }
        var host = document.getElementById('klass-toasts');
        if (!host) {
            host = document.createElement('div');
            host.id = 'klass-toasts';
            host.setAttribute('data-testid', 'klass-toasts');
            host.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:10001;display:flex;flex-direction:column;gap:8px;width:min(380px,calc(100vw - 32px));';
            document.body.appendChild(host);
        }
        var toast = document.createElement('div');
        toast.setAttribute('role', 'status');
        toast.setAttribute('data-testid', 'klass-toast');
        toast.style.cssText = 'background:#0F172A;color:#F8FAFC;border-radius:12px;padding:12px 14px;box-shadow:0 8px 24px rgba(15,23,42,.18);font:600 14px/1.45 "DM Sans",system-ui,sans-serif;';
        var heading = document.createElement('div');
        heading.textContent = title;
        var body = document.createElement('div');
        body.style.cssText = 'font-weight:500;color:#CBD5E1;margin-top:4px;';
        body.textContent = message;
        toast.append(heading, body);
        host.appendChild(toast);
   }
   window.addEventListener('alert', klassShowToast);
   window.addEventListener('registeralert', klassShowToast);
</script>

    </body>
    <style>
    .page-loading .loading {
  margin: auto;
  height: 100px;
  width: 100px;
  animation: spinner 1.5s linear infinite !important;
}
.page-loading .loading > div {
  height: inherit;
  width: inherit;
  position: absolute;
  animation-name: opacity;
  animation-duration: 1.1s;
  animation-timing-function: ease;
  animation-iteration-count: infinite;
  opacity: 0;
}
.page-loading .loading > div > div {
  height: 11px;
  width: 11px;
  border-radius: 50%;
  background: #9b2c2c;
  position: absolute;
  top: 0%;
  right: 50%;
  transform: translate(50%, 0%);
}
.page-loading .loading > div:nth-child(2) {
  transform: rotate(30deg);
  animation-delay: 0.1s;
}
.page-loading .loading > div:nth-child(3) {
  transform: rotate(60deg);
  animation-delay: 0.2s;
}
.page-loading .loading > div:nth-child(4) {
  transform: rotate(90deg);
  animation-delay: 0.3s;
}
.page-loading .loading > div:nth-child(5) {
  transform: rotate(120deg);
  animation-delay: 0.4s;
}
.page-loading .loading > div:nth-child(6) {
  transform: rotate(150deg);
  animation-delay: 0.5s;
}
.page-loading .loading > div:nth-child(7) {
  transform: rotate(180deg);
  animation-delay: 0.6s;
}
.page-loading .loading > div:nth-child(8) {
  transform: rotate(210deg);
  animation-delay: 0.7s;
}
.page-loading .loading > div:nth-child(9) {
  transform: rotate(240deg);
  animation-delay: 0.8s;
}
.page-loading .loading > div:nth-child(10) {
  transform: rotate(270deg);
  animation-delay: 0.9s;
}
.page-loading .loading > div:nth-child(11) {
  transform: rotate(300deg);
  animation-delay: 1s;
}
.page-loading .loading > div:nth-child(12) {
  transform: rotate(330deg);
  animation-delay: 1.1s;
}
@keyframes opacity {
  0% {
    opacity: 0.2;
  }
  50% {
    opacity: 1;
  }
  100% {
    opacity: 0.2;
  }
}
    </style>
</html>
