{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.app')

{{-- Ledger shell opt-in (design handoff 2026-12-02): teacher only in PR 0. --}}
@section('shell-class', 'ledger-shell')

@section('base-navigation')
  @include('layouts.partials.navigation', ['notifyMode' => 'teacher', 'showAcademicYear' => false, 'brandRoute' => 'teacher.dashboard', 'chromeInSidebar' => true])
@endsection

@section('base-sidebar')
  @include('layouts.teacher.sidebar')
@endsection

@section('base-content')
    @yield('content')
@endsection
