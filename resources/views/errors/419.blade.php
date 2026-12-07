{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'Your session has ended')
@section('screen', 'error-419')
@section('eyebrow', 'Session ended')
@section('heading', 'Your session has ended')
@section('lede', 'For your security, KlassApp logs you out after a while with no activity. Log in to carry on.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="419">
  <x-button :href="route('login')" size="lg" data-testid="err-primary">Log in again</x-button>
</div>
@endsection
