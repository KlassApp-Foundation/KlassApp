{{-- SPDX-License-Identifier: MIT --}}
{{-- Teacher class-setup link: the accept invite screen (Ledger account access, boards 19 and 20), then
     straight on to "Set up my class". --}}
@extends('layouts.account')

@php($schoolName = $school->name ?? 'KlassApp')

@section('title', 'Join '.$schoolName)
@section('screen', 'teacher-setup-password')
@section('eyebrow', 'Invite')
@section('heading', 'Join '.$schoolName)
@section('lede', 'Choose a password, then set up your class.')

@section('content')
<form method="POST" action="{{ route('teacher.setup.claim', $token) }}" class="acct-form" data-testid="teacher-setup-password" novalidate>
  @csrf
  <x-form-group label="Email" name="setup_email" id="email" type="email" input-class="acct-input" :value="$teacher->email"
      autocomplete="username" :readonly="true" help="The link was sent to this address." />
  <x-form-group label="Choose a password" name="password" type="password" input-class="acct-input" autocomplete="new-password"
      :reveal="true" :autofocus="true" :error="$errors->first('password') ?: null"
      :help="$errors->has('password') ? null : 'At least 8 characters. Use Show to check what you typed.'" required />
  @if (session('error'))
    <x-account.form-error :title="session('error')" />
  @endif
  <div class="acct-wide">
    <x-button type="submit" size="lg" loading-label="Setting password">Set password and continue</x-button>
  </div>
</form>
@endsection
