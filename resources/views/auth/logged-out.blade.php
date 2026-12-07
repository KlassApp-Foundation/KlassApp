{{-- SPDX-License-Identifier: MIT --}}
{{-- Logged out (account access, system pages "Signed out"): shown once, right after logging out. --}}
@extends('layouts.account')

@section('title', "You've logged out")
@section('screen', 'logged-out')
@section('eyebrow', 'Logged out')
@section('heading', "You've logged out")
@section('lede', 'You can close this tab. To keep working, log in again.')

@section('content')
<div class="acct-wide" data-testid="logged-out"><x-button :href="route('login')" size="lg" data-testid="account-submit">Log in</x-button></div>
@endsection
