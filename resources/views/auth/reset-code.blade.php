{{-- SPDX-License-Identifier: MIT --}}
{{-- Forgot password, step 2 of 3 (boards 23 and 24). The page never confirms that an account exists:
     known and unknown emails see the same words. On an expired code the main button sends a new one. --}}
@extends('layouts.account')

@php
    [$local, $domain] = array_pad(explode('@', (string) $email, 2), 2, '');
    $masked = $domain !== '' ? mb_substr($local, 0, 1).'••••@'.$domain : $email;
    $codeError = $errors->first('code') ?: null;
    $expired = $codeError === \App\Http\Controllers\Auth\PasswordResetCodeController::EXPIRED_CODE;
    $minutes = \App\Services\Auth\PasswordResetCodeIssuer::MINUTES;
@endphp

@section('title', 'Enter your code')
@section('screen', 'reset-code')
@section('eyebrow', 'Reset password · Step 2 of 3')
@section('heading', 'Enter your code')
@section('lede')If an account uses <strong>{{ $masked }}</strong>, we sent a 6-digit code to it. The code works for {{ $minutes }} minutes.@endsection

@section('content')
@if ($errors->first('email'))
  <x-account.form-error :title="$errors->first('email')" />
@endif
@if ($expired)
  <form method="POST" action="{{ route('password.reset.code.resend') }}" class="acct-form" data-testid="reset-code-form">
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">
    <x-form-group label="6-digit code" name="code" input-class="acct-input acct-code" autocomplete="one-time-code"
        inputmode="numeric" :error="$codeError" data-testid="reset-code-input" />
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Sending code" data-testid="account-submit">Send a new code</x-button>
    </div>
  </form>
@else
  <form method="POST" action="{{ route('password.reset.code.verify') }}" class="acct-form" data-testid="reset-code-form" novalidate>
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">
    <x-form-group label="6-digit code" name="code" input-class="acct-input acct-code" autocomplete="one-time-code"
        inputmode="numeric" :error="$codeError" :help="$codeError ? null : 'You can paste the whole code.'"
        :autofocus="true" required />
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Checking code" data-testid="account-submit">Continue</x-button>
    </div>
  </form>
  <form method="POST" action="{{ route('password.reset.code.resend') }}" class="acct-actions">
    @csrf
    <input type="hidden" name="email" value="{{ $email }}">
    <x-button type="submit" variant="ghost" loading-label="Sending code" data-testid="reset-code-resend">Send a new code</x-button>
  </form>
@endif
@endsection
