{{-- SPDX-License-Identifier: MIT --}}
{{--
    Admin dashboard. Built from concepts/admin-mvp. This is the only
    school-admin dashboard.

    One count: the setup bar and the sidebar chip read OnboardingStepsService
    (neutral step names via displayLabel — K25). The setup bar's "What's set up"
    list is the finished steps of that same count, one line each. No promo carousel,
    no Toshi slide, no Connected tools card.
--}}
@extends('layouts.admin.layout')

@section('content')
@php
    $v2 = $v2Data ?? [];
    $v2User = auth()->user();
    $school = $v2User?->school;
    $schoolLabel = $v2['schoolName'] ?? ($school?->name ?? ($greeting['name'] ?? 'KlassApp'));
    $setup = $v2['setup'] ?? ['total' => 0, 'done' => 0, 'percent' => 100, 'next' => null, 'labels' => [], 'incomplete' => [], 'dismissed' => false, 'routes' => [], 'summary' => [], 'done_labels' => [], 'destination' => null];

    $wizardUrl = url('/admin/onboarding/wizard');
    $dismissUrl = url('/dismiss-onboarding');
    $setupShown = ! $setup['dismissed'] && $setup['total'] > 0 && $setup['done'] < $setup['total'];
    $nextHref = $setup['destination'] ?? $wizardUrl;

    $toshiSwitch = app(\App\Services\Toshi\ToshiUiSwitch::class);
    $toshiMode = $school ? $toshiSwitch->mode($v2User) : \App\Enums\ToshiMode::Preview;
    $toshiPathOpen = $school && app(\App\Services\Toshi\ToshiOnboardingPath::class)->openFor($school);

@endphp
<link rel="stylesheet" href="{{ \App\Support\PublicAsset::url('css/dashboard-v2.css') }}">
<div class="dv2-shell" data-testid="dashboard-v2-shell">
    <div class="ka-dash" data-testid="dashboard-v2-panel">
        @include('partials.message')

        <header class="ka-dash-head" data-testid="dashboard-head">
            <h1>Dashboard</h1>
            <p data-testid="dashboard-subline">{{ $figures['subLine'] ?? now()->format('l j F Y') }}</p>
        </header>

        {{-- 2 · Setup bar (only while incomplete) --}}
        @if($setupShown)
            <div class="dv2-setup" data-testid="dashboard-v2-setup-bar" role="region" aria-label="School setup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#14532D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8M13 12h8M13 18h8"/></svg>
                <b data-testid="dashboard-v2-setup-count">Setup {{ $setup['done'] }} of {{ $setup['total'] }} done</b>
                <span class="dv2-setup-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $setup['total'] }}" aria-valuenow="{{ $setup['done'] }}" aria-label="Setup progress" data-testid="dashboard-v2-setup-progress" data-setup-done="{{ $setup['done'] }}" data-setup-total="{{ $setup['total'] }}">
                    <i style="width:{{ $setup['percent'] }}%"></i>
                </span>
                @if($setup['next'])
                    <span class="dv2-setup-next" data-testid="dashboard-v2-setup-next">Next: {{ $setup['next']['label'] }}</span>
                @endif
                <a href="{{ $nextHref }}" class="dv2-btn" data-testid="dashboard-v2-setup-continue">Continue setup</a>
                @if($toshiMode === \App\Enums\ToshiMode::Onboarding)
                    @if($toshiPathOpen)
                    <button type="button" class="dv2-btn dv2-btn--ghost" data-testid="dashboard-v2-toshi-setup"
                            onclick="window.toshiSetCollapsed && window.toshiSetCollapsed(false); window.dispatchEvent(new CustomEvent('toshi-maximize'));">
                        Set up with Toshi
                    </button>
                    @else
                    <button type="button" disabled class="dv2-btn dv2-btn--ghost" data-testid="dashboard-v2-toshi-setup" aria-disabled="true">
                        Set up with Toshi
                        <span data-testid="dashboard-v2-toshi-soon">Coming soon</span>
                    </button>
                    @endif
                @endif
                {{-- The × sits in the bar's top-right corner at every width, never on a row of its own. --}}
                <form method="POST" action="{{ $dismissUrl }}" class="dv2-setup-close" onsubmit="return confirm('Hide the setup bar? Your progress stays in the sidebar.');">
                    @csrf
                    <button type="submit" class="dv2-x" data-testid="dashboard-v2-setup-dismiss" aria-label="Hide setup bar. Progress stays in the sidebar.">✕</button>
                </form>
                @php $setupLines = array_values($setup['done_labels'] ?? []); @endphp
                @if($setupLines !== [])
                    <details class="dv2-setup-summary" data-testid="dashboard-v2-setup-summary">
                        <summary>What's set up ({{ count($setupLines) }})</summary>
                        <ul>
                            @foreach($setupLines as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </div>
        @endif

        {{-- Hidden poller: a new link request still toasts, and the sidebar badge still updates. --}}
        @if((int) ($v2User->usergroup_id ?? 0) === 3)
            <livewire:admin.whatsapp-dashboard-card />
        @endif

        @include('dashboards._school', ['figures' => $figures])

        @if(!empty($connectedTools['driveConnected']))
            <p class="dv2-drive" data-testid="dashboard-connected-drive">Reports filed to Drive</p>
        @endif

        {{-- 7 · Toshi line --}}
        @if($toshiMode === \App\Enums\ToshiMode::Assistant)
            <p class="dv2-soon" data-testid="dashboard-v2-toshi-line">
                <span class="dv2-early" data-testid="dashboard-v2-early-pill">Early access</span>
                Toshi is on for this school.
            </p>
        @else
            <p class="dv2-soon" data-testid="dashboard-v2-toshi-line">
                <img src="{{ asset('images/klassapp-icon.svg') }}" alt="" width="16" height="16">
                <span data-testid="dashboard-v2-toshi-coming">Toshi, your school&#8217;s AI assistant, is coming soon.</span>
            </p>
        @endif
    </div>
</div>
@endsection
