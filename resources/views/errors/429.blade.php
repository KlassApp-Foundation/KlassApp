{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'Too many tries')
@section('screen', 'error-429')
@section('eyebrow', 'Error 429')
@section('heading', 'Too many tries')
@section('lede', 'Wait a minute, then try again.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="429">
  <x-button :href="url('/')" size="lg" data-testid="err-primary">Go to home</x-button>
</div>
@endsection
