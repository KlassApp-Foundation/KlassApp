{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.app')

{{-- The admin and head teacher shell is the Ledger shell (screens/admin-shell). No flag: the old shell is gone. --}}
@section('shell-class', 'ledger-shell')

@section('base-navigation')
  @include('layouts.partials.navigation', ['chromeInSidebar' => true, 'showAcademicYear' => $navShowAcademicYear ?? true])
@endsection


@section('base-sidebar')
  @include('layouts.admin.sidebar')
@endsection

@section('base-content')
  @yield('content')
@endsection
