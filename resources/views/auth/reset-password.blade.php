{{-- SPDX-License-Identifier: MIT --}}
{{-- Forgot password, step 3 of 3 (boards 23 and 24): one new password with Show, no confirm field. --}}
@extends('layouts.account')

@section('title', 'Choose a new password')
@section('screen', 'reset-newpw')
@section('eyebrow', 'Reset password · Step 3 of 3')
@section('heading', 'Choose a new password')
@section('lede', 'Use it the next time you log in.')

@section('content')
<form method="POST" action="{{ route('password.reset') }}" class="acct-form" aria-label="Choose a new password" data-testid="reset-newpw-form" novalidate>
  @csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <input type="hidden" name="email" value="{{ $email ?? old('email') }}" autocomplete="username">
  @if ($errors->has('email') || $errors->has('token'))
    <x-account.form-error :title="$errors->first('email') ?: $errors->first('token')">Start again from Forgot password.</x-account.form-error>
  @endif
  <x-form-group label="New password" name="password" type="password" input-class="acct-input" autocomplete="new-password"
      :reveal="true" :error="$errors->first('password') ?: null"
      :help="$errors->has('password') ? null : 'At least 8 characters. Use Show to check what you typed.'" required />
  <div class="acct-wide">
    <x-button type="submit" size="lg" loading-label="Saving password" data-testid="account-submit">Save password</x-button>
  </div>
</form>
@endsection
