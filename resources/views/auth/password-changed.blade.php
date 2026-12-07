{{-- SPDX-License-Identifier: MIT --}}
{{-- Forgot password, done (boards 23 and 24): not logged in; the old password no longer works. --}}
@extends('layouts.account')

@section('title', 'Password changed')
@section('screen', 'password-changed')
@section('eyebrow', 'Reset password')
@section('heading', 'Password changed')
@section('lede', 'Your old password no longer works.')

@section('content')
<x-account.banner title="Password changed." data-testid="password-changed">Log in with your email and your new password.</x-account.banner>
<div class="acct-wide"><x-button :href="route('login')" size="lg" data-testid="account-submit">Log in</x-button></div>
<p class="ds-form-help">Typed it wrong? Start again from Forgot password. Each new code replaces the last.</p>
@endsection
