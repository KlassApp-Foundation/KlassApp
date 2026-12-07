{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'Something went wrong on our side')
@section('screen', 'error-500')
@section('eyebrow', 'Error 500')
@section('heading', 'Something went wrong on our side')
@section('lede', 'It was not something you did. Try again in a few minutes.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="500">
  <x-button :href="url('/')" size="lg" data-testid="err-primary">Go to home</x-button>
</div>
@endsection
