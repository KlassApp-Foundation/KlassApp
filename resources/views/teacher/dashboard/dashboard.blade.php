{{-- SPDX-License-Identifier: MIT --}}
{{-- Teacher dashboard (Ledger handoff section 9, boards D2-CT and D3-ST). --}}
@extends('layouts.teacher.layout')

@section('content')
<div class="ka-dash" data-testid="teacher-dashboard">
    @include('partials.message')
    <header class="ka-dash-head" data-testid="dashboard-head">
        <h1>Dashboard</h1>
        <p data-testid="dashboard-subline">{{ $figures['subLine'] ?? now()->format('l j F Y') }}</p>
    </header>
    @include('dashboards._teacher', ['figures' => $figures])
</div>
@endsection
