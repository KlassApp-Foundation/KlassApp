{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', "You don't have access to this page")
@section('screen', 'error-403')
@section('eyebrow', 'Error 403')
@section('heading', "You don't have access to this page")
@section('lede', "Your role doesn't include this page. If you need it for your work, ask your school admin to change your role.")

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="403">
  <x-button :href="url('/')" size="lg" data-testid="err-primary">Go to home</x-button>
</div>
@endsection
