{{-- SPDX-License-Identifier: MIT --}}
{{-- System page (Ledger account access, boards 29 and 30): one heading that says what happened, one
     line on what to do, one button. Static words only: never the exception message, except 503's
     maintenance note. --}}
@extends('layouts.account')

@section('title', 'This report card link has expired')
@section('screen', 'error-report-link-expired')
@section('eyebrow', 'Report card')
@section('heading', 'This report card link has expired')
@section('lede', "For privacy, report card links only work for a short time. The report is safe. Reply to the school's WhatsApp message to get a new link.")

@section('content')
<div class="acct-wide" data-testid="error-page" data-code="report-link-expired">
  <x-button :href="route('login')" size="lg" data-testid="err-primary">Log in to see the report</x-button>
</div>
@endsection
