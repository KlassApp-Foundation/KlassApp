{{-- SPDX-License-Identifier: MIT --}}
{{-- Verify email (Ledger account access, boards 25 and 26): the same code field as the password reset.
     The emailed link also confirms the address; this page notices that and carries on by itself. --}}
@extends('layouts.account')

@php
    $codeError = $errors->first('code') ?: null;
    $expired = $codeError === \App\Http\Controllers\Auth\EmailVerificationCodeController::EXPIRED_CODE;
@endphp

@section('title', 'Check your email')
@section('screen', 'verify-code')
@section('eyebrow', 'Verify email')
@section('heading', 'Check your email')
@section('lede')We sent a 6-digit code to <strong>{{ $email }}</strong>. Enter it to confirm this email is yours.@endsection

@section('content')
@if (session('status'))
  <x-account.banner title="Code sent." data-testid="verify-code-status">{{ session('status') }}</x-account.banner>
@endif
@if (! $codeError && $errors->any())
  <x-account.form-error :title="$errors->first()" />
@endif
@if ($expired)
  <form method="POST" action="{{ route('register.verify.resend') }}" class="acct-form" data-testid="verify-code-form">
    @csrf
    <x-form-group label="6-digit code" name="code" input-class="acct-input acct-code" autocomplete="one-time-code"
        inputmode="numeric" :error="$codeError" data-testid="verify-code-input" />
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Sending code" data-testid="account-submit">Send a new code</x-button>
    </div>
  </form>
@else
  <form method="POST" action="{{ route('register.verify.submit') }}" class="acct-form" data-testid="verify-code-form" novalidate>
    @csrf
    <x-form-group label="6-digit code" name="code" input-class="acct-input acct-code" autocomplete="one-time-code"
        inputmode="numeric" :error="$codeError" :help="$codeError ? null : 'You can paste the whole code.'"
        :autofocus="true" data-testid="verify-code-input" required />
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Checking code" data-testid="account-submit">Verify email</x-button>
    </div>
  </form>
  <form method="POST" action="{{ route('register.verify.resend') }}" class="acct-actions">
    @csrf
    <x-button type="submit" variant="ghost" loading-label="Sending code" data-testid="verify-code-resend">Send a new code</x-button>
  </form>
@endif

{{-- Confirmed from the emailed link on another device: this tab moves on by itself. --}}
<p class="sr-only" role="status" data-testid="verify-code-waiting" data-verify-poll
   data-status-url="{{ route('register.verify.status') }}" data-expires-at="{{ $expiresAt }}"></p>
<form method="POST" action="{{ route('register.verify.continue') }}" id="verify-continue-form" hidden>
  @csrf
</form>
<script>
(function () {
  var box = document.querySelector('[data-verify-poll]');
  if (!box) { return; }
  var url = box.getAttribute('data-status-url');
  var expiresAt = parseInt(box.getAttribute('data-expires-at'), 10) * 1000;
  var timer = null;
  var stopped = false;
  function stop() { stopped = true; if (timer) { clearInterval(timer); timer = null; } }
  function check() {
    if (stopped) { return; }
    if (Date.now() >= expiresAt) { stop(); return; }
    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (data && data.confirmed === true) {
          stop();
          box.textContent = 'Email confirmed. Continuing.';
          document.getElementById('verify-continue-form').submit();
        }
      })
      .catch(function () { /* offline or transient: try again on the next tick */ });
  }
  function start() { if (!timer && !stopped) { timer = setInterval(check, 5000); } }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') { check(); start(); }
    else if (timer) { clearInterval(timer); timer = null; }
  });
  if (document.visibilityState === 'visible') { start(); }
})();
</script>
@endsection
