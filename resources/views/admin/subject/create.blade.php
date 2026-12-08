{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.admin.layout')

@section('content')

<div class="w-full  ">
    <h1 class="admin-h1 mb-5 flex items-center">
      <a href="{{ url('/admin/subjects') }}" title="Back" class="rounded-full bg-gray-300 p-2">
          <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
      </a>
      <span class="mx-3">Add Subjects</span>
    </h1>
    <div class="flex items-center justify-center shadow-lg px-6">
        <div class="w-full">
            @include('partials.message')

            {{-- <add-subjects></add-subjects>  --}}
            @include("admin.subject.form")
        </div>
    </div> 
</div>

@endsection