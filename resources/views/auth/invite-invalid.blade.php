{{-- SPDX-License-Identifier: MIT --}}
{{-- Accept invite, link states (boards 19 and 20): expired, already used, replaced, too many tries, broken. --}}
@extends('layouts.account')

@php
    $hours = (int) config('invites.expiry_hours', 72);
    [$heading, $lede, $button] = match ($reason) {
        'expired' => ['This invite link has expired', "Invite links work for {$hours} hours. Ask an admin at your school to send you a new one.", 'Go to log in'],
        'claimed' => ['This invite link has already been used', 'Your account is set up. Log in with your email and the password you chose.', 'Log in'],
        'revoked' => ['This invite link was replaced', 'The school sent a newer invite, so this link no longer works. Use the latest email, or ask your school admin.', 'Go to log in'],
        'limited' => ['Too many tries', 'Wait an hour, then open the link from the email again.', 'Go to log in'],
        default => ["This invite link doesn't work", 'It may be incomplete. Open the link straight from the email rather than copying it.', 'Go to log in'],
    };
@endphp

@section('title', $heading)
@section('screen', 'invite-link')
@section('eyebrow', 'Invite')
@section('heading', $heading)
@section('lede', $lede)

@push('head')
  <meta name="referrer" content="no-referrer">
@endpush

@section('content')
<div class="acct-form" data-testid="invite-invalid-page" data-reason="{{ $reason }}">
  <div class="acct-wide"><x-button :href="route('login')" size="lg" data-testid="invite-goto-login">{{ $button }}</x-button></div>
  @if ($reason === 'claimed')
    <p class="acct-foot"><span>Forgot it?</span><a href="{{ route('password.email') }}" class="acct-link">Forgot password</a></p>
  @endif
</div>
@endsection
