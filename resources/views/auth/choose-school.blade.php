{{-- SPDX-License-Identifier: MIT --}}
{{-- Choose a school: shown only after the password matched, when the phone number belongs to
     accounts in more than one school (owner decision 2026-12-08). Lists only those accounts. --}}
@extends('layouts.account')

@section('title', 'Choose your school')
@section('screen', 'choose-school')
@section('eyebrow', 'Log in')
@section('heading', 'Choose your school')
@section('lede', 'This phone number is used at more than one school. Choose where to log in.')

@section('content')
<form method="POST" action="{{ route('login.choose-school') }}" class="acct-form" aria-label="Choose your school" data-testid="choose-school-form">
  @csrf
  <ul class="acct-choices" role="list">
    @foreach ($accounts as $account)
      <li>
        <button type="submit" name="account" value="{{ $account->id }}" class="acct-choice" data-testid="choose-school-option">
          <span class="acct-choice__name">{{ $account->school?->name ?? 'KlassApp' }}</span>
          <span class="acct-choice__role">{{ \App\Support\RoleShell::roleLabel($account) }}</span>
        </button>
      </li>
    @endforeach
  </ul>
  <p class="acct-foot"><a href="{{ route('login') }}" class="acct-link">Use a different email or phone number</a></p>
</form>
@endsection
