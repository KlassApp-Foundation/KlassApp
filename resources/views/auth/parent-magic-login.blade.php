{{-- SPDX-License-Identifier: MIT --}}
{{-- One-time parent link from WhatsApp: one press logs the parent in (account access layout). --}}
@extends('layouts.account')

@section('title', 'Open your dashboard')
@section('screen', 'parent-magic-login')
@section('eyebrow', 'Log in')
@section('heading', 'Open your dashboard')
@section('lede', 'Continue to log in as '.($parent->displayName ?: 'parent').'. This link works once.')

@section('content')
<form method="POST" action="{{ route('parent.magic-login.confirm') }}" class="acct-wide">
  @csrf
  <x-button type="submit" size="lg" loading-label="Logging in">Continue to dashboard</x-button>
</form>
@endsection
