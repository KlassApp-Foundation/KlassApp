{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.parent.layout')

@section('content')
<div class="ka-dash" data-testid="parent-dashboard">
    <header class="ka-dash-head">
        <h1>Home</h1>
        @if($figures)
            <p>{{ implode(' · ', array_filter([$figures['learner']['name'], $figures['learner']['stream'], $figures['termLine']])) }}</p>
        @endif
    </header>
    @include('partials.message')
    @if ($linkedChildCount === 0)
        <section class="family-empty" data-testid="parent-empty-children">
            <h2>No child linked to your account yet</h2>
            <p>{{ $emptyMessage ?? 'Ask the school to link your child, or send your child\'s KlassApp number to the school on WhatsApp.' }}</p>
            <a class="ds-btn ds-btn-primary" href="{{ route('parent.children') }}">Link a child</a>
        </section>
    @else
        @if(count($children) > 1)
            @include('portal.partials.child-switcher', ['children' => $children, 'selectedChild' => $selectedChild])
        @endif
        @include('dashboards._parent')
    @endif
</div>
@endsection
