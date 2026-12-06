{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'Log in to see this page')
@section('screen', 'error-401')
@section('eyebrow', 'Error 401')
@section('heading', 'Log in to see this page')
@section('lede', 'This page is for people who are logged in.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="401">
  <x-button :href="route('login')" size="lg" data-testid="err-primary">Log in</x-button>
</div>
@endsection
