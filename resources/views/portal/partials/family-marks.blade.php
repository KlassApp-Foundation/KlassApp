{{-- SPDX-License-Identifier: MIT --}}
@php
    $groups = $bundle['grades']['exam_groups'] ?? [];
    $latest = $groups === [] ? null : $groups[array_key_last($groups)];
    $earlier = $groups === [] ? [] : array_slice($groups, 0, -1);
    $kls = trim((string) ($bundle['grades']['registration_number'] ?? ''));
    $released = array_map(fn ($group) => [
        'label' => $group['exam_type'],
        'average' => \App\Services\Results\ResultsPolicy::printWhole((float) $group['average']),
        'division' => $group['division'] ?? null,
        'aggregate' => $group['aggregate'] ?? null,
        'scores' => array_map(fn ($subject) => [$subject['name'], $subject['display'] ?? $subject['score']], $group['subjects']),
    ], $groups);
@endphp
<div data-released="{{ json_encode($released) }}">
    @if($latest)
        <div class="family-page-head">
            <div>
                <h1>Marks</h1>
                <p>Released results only · average across subjects</p>
                {{-- design review: the KLS number is required wherever a learner number is shown. ParentMarks.dc.html does not draw it. --}}
                @if($kls !== '')
                    <p data-testid="parent-marks-kls">{{ $kls }}</p>
                @endif
            </div>
            <a class="ds-btn ds-btn-outline ka-hit ka-report-download" href="{{ $links['report'] }}" data-testid="family-report-download">Download latest report card</a>
        </div>
        @include('portal.partials.results-year-filter', ['grades' => $bundle['grades']])
        @include('portal.partials.performance-chart', ['grades' => $bundle['grades']])
        <section class="family-table-card" data-testid="parent-marks-card">
            <h2>{{ $latest['exam_type'] }}</h2>
            @include('portal.partials.family-sitting-marks', ['group' => $latest, 'primary' => true, 'kls' => $kls])
        </section>
        {{-- Earlier released sittings, newest first: each starts closed and opens to its full marks table. --}}
        @foreach(array_reverse($earlier) as $group)
            <details class="family-table-card family-earlier" data-testid="parent-earlier-sitting">
                <summary>
                    <span>{{ $group['exam_type'] }}</span>
                    <span class="family-earlier__meta">Average {{ \App\Services\Results\ResultsPolicy::printWhole((float) $group['average']) }}</span>
                </summary>
                @include('portal.partials.family-sitting-marks', ['group' => $group])
            </details>
        @endforeach
        @if(!empty($bundle['headline']['has_unreleased']))
            <p class="family-card__note">More results appear here once the school releases them.</p>
        @endif
    @endif
</div>
