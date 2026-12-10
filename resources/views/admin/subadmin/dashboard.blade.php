{{-- SPDX-License-Identifier: MIT --}}
{{-- Head teacher dashboard (Ledger handoff section 9, board D1-HT): the same page as the school admin's. --}}
@extends('layouts.admin.layout')

@section('content')
<div class="ka-dash" data-testid="head-teacher-dashboard">
    @include('partials.message')
    <header class="ka-dash-head" data-testid="dashboard-head">
        <h1>Dashboard</h1>
        <p data-testid="dashboard-subline">{{ $figures['subLine'] ?? now()->format('l j F Y') }}</p>
    </header>
    @include('dashboards._school', ['figures' => $figures])
</div>
@endsection
