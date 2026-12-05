{{-- SPDX-License-Identifier: MIT --}}
{{-- Change password (Ledger account access, boards 27 and 28): current and new, each with Show, no
     confirm field. Two ways in: the account card (with "← Back") and the first log in after an invite
     with a temporary password ($forced: no way out until it is changed). --}}
@extends('layouts.account')

@section('title', 'Change password')
@section('screen', $forced ? 'force-change-password' : 'change-password')
@section('eyebrow', 'Account')
@section('heading', 'Change password')
@section('lede', $forced ? 'Your account was set up with a temporary password. Choose your own to carry on.' : 'Use your new password the next time you log in.')

@section('content')
@if (session('status'))
  <x-account.banner title="Password changed." data-testid="account-password-success">You stay logged in on this device. Use the new password next time.</x-account.banner>
  <div class="acct-wide"><x-button :href="$homeUrl" size="lg">Back to dashboard</x-button></div>
  <p class="acct-lede">Typed it wrong? Change it again now, while you are still logged in.</p>
@else
  @unless ($forced)
    <div class="acct-actions"><x-button :href="$backUrl" variant="ghost" size="sm">← Back</x-button></div>
  @endunless
  <form method="POST" action="{{ $action }}" class="acct-form" aria-label="Change password" data-testid="change-password-form" novalidate>
    @csrf
    <x-form-group label="Current password" :name="$currentField" type="password" input-class="acct-input"
        autocomplete="current-password" :reveal="true" :error="$errors->first($currentField) ?: null" required />
    <x-form-group label="New password" :name="$newField" type="password" input-class="acct-input"
        autocomplete="new-password" :reveal="true" :error="$errors->first($newField) ?: null"
        :help="$errors->has($newField) ? null : 'At least 8 characters. Use Show to check what you typed.'" required />
    <div class="acct-wide">
      <x-button type="submit" size="lg" loading-label="Changing password" data-testid="account-submit">Change password</x-button>
    </div>
  </form>
@endif
@endsection
