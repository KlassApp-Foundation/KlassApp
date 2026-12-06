{{-- SPDX-License-Identifier: MIT --}}
{{-- Teacher setup or staff link that no longer works (account access link states, boards 19 and 20). --}}
@extends('layouts.account')

@section('title', "This link doesn't work")
@section('screen', 'teacher-setup-invalid')
@section('eyebrow', 'Invite')
@section('heading', "This link doesn't work")
@section('lede', ($reason ?? 'This link is invalid or has expired.').' Ask your school admin for a new one.')

@section('content')
<div class="acct-wide" data-testid="teacher-setup-invalid">
  <x-button :href="url('/login')" size="lg">Go to log in</x-button>
</div>
@endsection
