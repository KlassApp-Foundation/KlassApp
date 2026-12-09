{{-- SPDX-License-Identifier: MIT --}}
{{--
    Dashboard v2 setup chip — handoff-2026-09-30 profiles, Part B.
    After the setup banner is dismissed, progress moves to this chip at the
    bottom of the sidebar, directly above the account trigger. The dismissal
    is stored per user and school (user_preferences), so it holds across
    devices. Both the banner and this chip read OnboardingStepsService::progress()
    — one count, never two.
--}}
@php
    $dv2ChipUser = auth()->user();
    $dv2ChipActive = $dv2ChipUser
        && (int) $dv2ChipUser->usergroup_id === 3
        && $dv2ChipUser->school;
@endphp
@if($dv2ChipActive)
    @php
        $dv2ChipSchool = $dv2ChipUser->school;
        $dv2ChipDismissed = \App\Models\UserPreference::get(
            $dv2ChipUser,
            \App\Models\UserPreference::setupBannerDismissedKey((int) $dv2ChipSchool->id),
        ) !== null;
        $dv2ChipProgress = \App\Services\OnboardingStepsService::progress($dv2ChipSchool, $dv2ChipUser->id);
        // K25: neutral step names on the chip, from the one service.
        $dv2ChipNextLabel = $dv2ChipProgress['next']
            ? \App\Services\OnboardingStepsService::displayLabel(
                $dv2ChipProgress['next']['key'],
                ['label' => $dv2ChipProgress['next']['label']],
                $dv2ChipSchool,
            )
            : null;
    @endphp
    @if($dv2ChipDismissed && $dv2ChipProgress['done'] < $dv2ChipProgress['total'])
        <a class="dv2-chip" data-testid="dashboard-v2-chip"
           href="{{ \App\Services\OnboardingEngine::setupDestination($dv2ChipSchool, $dv2ChipUser->id) ?? url('/admin/onboarding/wizard') }}"
           aria-label="Finish setup, {{ $dv2ChipProgress['done'] }} of {{ $dv2ChipProgress['total'] }} steps done">
            <span class="dv2-chip-row">
                <b>Finish setup</b>
                <span class="dv2-chip-pill">{{ $dv2ChipProgress['done'] }}/{{ $dv2ChipProgress['total'] }}</span>
            </span>
            @if($dv2ChipNextLabel !== null)
                <small class="dv2-chip-next">Next: {{ $dv2ChipNextLabel }}</small>
            @endif
            <span class="dv2-chip-bar" aria-hidden="true"><i style="width:{{ $dv2ChipProgress['percent'] }}%"></i></span>
        </a>
    @endif
@endif
