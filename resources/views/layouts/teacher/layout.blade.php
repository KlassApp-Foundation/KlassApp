{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.app')

{{-- The teacher shell is the Ledger shell (design handoff 2026-12-02). No flag: the old shell is gone. --}}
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
