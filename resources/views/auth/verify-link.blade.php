{{-- SPDX-License-Identifier: MIT --}}
{{-- The emailed "Confirm email" link (verify email, boards 25 and 26). States: confirm, confirmed,
     expired, invalid. --}}
@extends('layouts.account')

@php
    $copy = match ($state) {
        'confirm' => ['Confirm your email', 'Press the button to confirm the email address you signed up with.'],
        'confirmed' => ['Email verified', 'Your account is ready.'],
        'expired' => ['This link has expired', 'Confirmation links work once, for a limited time. Send a new code and we will email you again.'],
        default => ["This link doesn't work", 'It may have been cut off when copied. Open the email again and press Confirm email, or enter the 6-digit code instead.'],
    };
@endphp

@section('title', $copy[0])
@section('screen', 'verify-link')
@section('eyebrow', 'Verify email')
@section('heading', $copy[0])
@section('lede', $copy[1])

@section('content')
<div class="acct-form" data-testid="verify-link-{{ $state }}" data-state="{{ $state }}">
  @if ($state === 'confirm')
    <form method="POST" action="{{ $postUrl }}" class="acct-wide" data-testid="verify-link-form">
      @csrf
      <x-button type="submit" size="lg" loading-label="Confirming" data-testid="account-submit">Confirm email</x-button>
    </form>
  @elseif ($state === 'confirmed')
    <x-account.banner title="Email verified.">{{ $email }} is confirmed.</x-account.banner>
    <p class="acct-lede">Go back to the device where you signed up: that page continues by itself. You can close this page.</p>
    <div class="acct-wide"><x-button :href="route('login')" size="lg" data-testid="verify-link-signin">Log in on this device</x-button></div>
  @elseif ($state === 'expired')
    <div class="acct-wide"><x-button :href="route('register.verify')" size="lg" data-testid="verify-link-new-code">Send a new code</x-button></div>
    <p class="acct-foot"><span>Already verified?</span><a href="{{ route('login') }}" class="acct-link">Log in</a></p>
  @else
    <div class="acct-wide"><x-button :href="route('register.verify')" size="lg" data-testid="verify-link-enter-code">Enter the code</x-button></div>
  @endif
</div>
@endsection
