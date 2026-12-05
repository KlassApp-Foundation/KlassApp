{{-- SPDX-License-Identifier: MIT --}}
{{-- Forgot password, step 1 of 3 (Ledger account access, boards 21 and 22). --}}
@extends('layouts.account')

@section('title', 'Reset your password')
@section('screen', 'reset-request')
@section('eyebrow', 'Reset password · Step 1 of 3')
@section('heading', 'Reset your password')
@section('lede', 'Enter your email and we will send you a 6-digit code.')

@section('content')
<form method="POST" action="{{ url('/password/reset') }}" class="acct-form" aria-label="Reset your password" data-testid="reset-request-form" novalidate>
  @csrf
  <x-form-group label="Email" name="email" type="email" input-class="acct-input" autocomplete="username"
      inputmode="email" autocapitalize="none" spellcheck="false" :error="$errors->first('email') ?: null" required />
  <div class="acct-wide">
    <x-button type="submit" size="lg" loading-label="Sending code" data-testid="account-submit">Send code</x-button>
  </div>
  <p class="acct-foot"><a href="{{ route('login') }}" class="acct-link">Back to log in</a></p>
</form>
@endsection
