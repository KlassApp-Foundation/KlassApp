{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'KlassApp is being updated')
@section('screen', 'error-503')
@section('eyebrow', 'Back soon')
@section('heading', 'KlassApp is being updated')
@section('lede', (isset($exception) && $exception->getMessage() !== '') ? $exception->getMessage() : 'We will be back in a few minutes. Nothing you saved is lost.')

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="503">
  <x-button :href="url('/')" size="lg" data-testid="err-primary">Try again</x-button>
</div>
@endsection
