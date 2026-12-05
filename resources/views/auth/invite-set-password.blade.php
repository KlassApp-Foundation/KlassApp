{{-- SPDX-License-Identifier: MIT --}}
{{-- Accept invite (Ledger account access, boards 19 and 20): the invited email read-only, one password
     with Show, no confirm field. Used by teacher, co-admin, parent and student invites. --}}
@extends('layouts.account')

@php
    $schoolName = $school->name ?? 'KlassApp';
    $role = $className ? 'as class teacher for '.$className : ($roleLabel ?: 'as a teacher');
@endphp

@section('title', 'Join '.$schoolName)
@section('screen', 'invite-set-password')
@section('eyebrow', 'Invite')
@section('heading', 'Join '.$schoolName)
@section('lede'){{ $schoolName }} invited you {{ $role }}. Choose a password to finish setting up your account.@endsection

@push('head')
  <meta name="referrer" content="no-referrer">
@endpush

@section('content')
<div data-testid="invite-password-form">
  <form method="POST" action="{{ route($claimRoute, $token) }}" class="acct-form" data-testid="invite-password-form-el" novalidate>
    @csrf
    <x-form-group label="Email" name="invite_email" id="email" type="email" input-class="acct-input" :value="$invite->email"
        autocomplete="username" :readonly="true" help="The invite was sent to this address." />
    <x-form-group label="Choose a password" name="password" type="password" input-class="acct-input" autocomplete="new-password"
        :reveal="true" :autofocus="true" :error="$errors->first('password') ?: null"
        :help="$errors->has('password') ? null : 'At least 8 characters. Use Show to check what you typed.'"
        data-testid="invite-password-input" required />
    @if (session('error'))
      <x-account.form-error :title="session('error')" data-testid="invite-error" />
    @elseif ($errors->any() && ! $errors->has('password'))
      <x-account.form-error :title="$errors->first()" data-testid="invite-validation-errors" />
    @endif
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Setting password" data-testid="invite-submit-btn">Set password</x-button>
    </div>
    <p class="ds-form-help">This link works once and expires on {{ $invite->expires_at->format('j F') }} at {{ $invite->expires_at->format('H:i') }}.</p>
  </form>
</div>
@endsection
