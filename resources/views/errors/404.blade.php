{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', "We can't find that page")
@section('screen', 'error-404')
@section('eyebrow', 'Error 404')
@section('heading', "We can't find that page")
@section('lede', 'The link may be wrong, or the page may have moved.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="404">
  <x-button :href="url('/')" size="lg" data-testid="err-primary">Go to home</x-button>
</div>
@endsection
