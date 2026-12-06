{{-- SPDX-License-Identifier: MIT --}}
{{-- Log in (Ledger account access, boards 11 and 12). Wrong details are one message above the button
     that never says which field was wrong, so it does not reveal whether an email has an account. --}}
@extends('layouts.account')

@section('title', 'Log in')
@section('screen', 'login')
@section('eyebrow', 'Log in')
@section('heading', 'Log in to KlassApp')
@section('lede', 'Use the email your school added you with.')

@section('content')
@php
    $loginError = $errors->first('email') ?: $errors->first('password');
    $flashError = session('failmessage') ?? ($failmessage ?? null);
@endphp
@if (\Config::get('settings.login_status', 1) == 0)
  <div class="ledger-banner" data-variant="offline" role="status">Log in is closed for maintenance. Try again later.</div>
@endif
@if (session('successmessage'))
  <x-account.banner title="Done." data-testid="auth-flash-success">{{ session('successmessage') }}</x-account.banner>
@endif
<form method="POST" action="{{ url('/login') }}" class="acct-form" aria-label="Log in" data-testid="login-form" novalidate>
  @csrf
  <x-form-group label="Email, phone or registration number" name="email" type="text" input-class="acct-input" autocomplete="username"
      autocapitalize="none" spellcheck="false" required />
  <x-form-group label="Password" name="password" type="password" input-class="acct-input"
      autocomplete="current-password" :reveal="true" required>
    <x-slot:aside><a href="{{ route('password.email') }}" class="acct-link acct-link--aside">Forgot password</a></x-slot:aside>
  </x-form-group>
  @if ($loginError)
    <x-account.form-error :title="$loginError" data-testid="login-error">@if ($loginError === trans('auth.failed'))Check both and try again, or use Forgot password.@endif</x-account.form-error>
  @elseif ($flashError)
    <x-account.form-error :title="$flashError" data-testid="auth-flash-error" />
  @endif
  <div class="acct-wide">
    <x-button type="submit" size="lg" loading-label="Logging in" data-testid="account-submit">Log in</x-button>
  </div>
  <div class="acct-or" aria-hidden="true"><span></span>or<span></span></div>
  <x-account.google data-testid="login-google" />
  <p class="acct-foot">
    @if (config('klassapp.signup_enabled'))
      <span>New to KlassApp?</span><a href="{{ route('register') }}" class="acct-link">Create an account</a>
    @else
      <span>New to KlassApp?</span><a href="{{ route('early-access.show') }}" class="acct-link" data-testid="login-early-access">Request early access</a>
    @endif
  </p>
</form>
@endsection
