{{-- SPDX-License-Identifier: MIT --}}
{{-- Account access screens (Ledger handoff, account access boards 11 to 30): log in, accept invite,
     forgot password, verify email, change password and the system pages. One column on plain paper,
     with the Ledger dots in the margins only. Auth pages do not boot the Vue app (see layouts.empty). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @stack('head')
  @include('layouts.partials.favicon')
  <title>@yield('title') · {{ config('app.name', 'KlassApp') }}</title>
  @vite(['resources/assets/sass/app.scss', 'resources/css/tailwind.css'])
  <link href="{{ asset('css/dashboard-refresh.css') }}?v={{ filemtime(public_path('css/dashboard-refresh.css')) }}" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=Roboto:wght@500&display=swap" rel="stylesheet">
</head>
<body class="acct-page" data-screen="@yield('screen')">
  <div class="acct-dots acct-dots--fine acct-dots--top" aria-hidden="true"></div>
  <div class="acct-dots acct-dots--fine acct-dots--sides" aria-hidden="true"></div>
  <div class="acct-dots acct-dots--mid acct-dots--foot" aria-hidden="true"></div>
  <div class="acct-dots acct-dots--fine acct-dots--gutters" aria-hidden="true"></div>
  <header class="acct-head">
    <a href="{{ url('/') }}" aria-label="KlassApp home"><img src="{{ asset('images/klassapp-horizontal-light.svg') }}" width="1212" height="292" alt="KlassApp"></a>
  </header>
  <main class="acct-main">
    @hasSection('eyebrow')<span class="acct-eyebrow">@yield('eyebrow')</span>@endif
    <h1 class="acct-title">@yield('heading')</h1>
    @hasSection('lede')<p class="acct-lede">@yield('lede')</p>@endif
    @yield('content')
  </main>
  <script>
  (function () {
    'use strict';
    // Show or hide a password (gap G1): keeps the value and caret, never submits.
    document.querySelectorAll('[data-reveal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-reveal'));
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });
    // One-time code (gap G3): a pasted code keeps its digits only. No maxlength on the input: it would
    // cut "12 34-56" before this runs; this trims to 6 digits and the server checks the length.
    document.querySelectorAll('input[autocomplete="one-time-code"]').forEach(function (input) {
      input.addEventListener('input', function () {
        var digits = input.value.replace(/\D/g, '').slice(0, 6);
        if (digits !== input.value) input.value = digits;
      });
    });
    // Button loading (gap G6): the pressed button shows the action in progress until the page changes.
    document.querySelectorAll('form').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        var btn = e.submitter && e.submitter.matches('[data-loading-label]') ? e.submitter : form.querySelector('button[type="submit"][data-loading-label]');
        if (!btn || btn.classList.contains('is-loading')) return;
        var label = btn.querySelector('[data-btn-label]');
        btn.classList.add('is-loading');
        btn.setAttribute('aria-busy', 'true');
        var ring = document.createElement('span');
        ring.className = 'ds-btn-spinner';
        ring.setAttribute('aria-hidden', 'true');
        btn.insertBefore(ring, btn.firstChild);
        if (label) label.textContent = btn.getAttribute('data-loading-label');
      });
    });
    // A form error takes focus after a failed submit (gap G5).
    var formError = document.querySelector('.acct-error[tabindex]');
    if (formError) formError.focus();
  })();
  </script>
</body>
</html>
