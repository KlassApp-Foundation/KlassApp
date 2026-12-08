{{-- SPDX-License-Identifier: MIT --}}
{{--
  Head teacher and school admin dashboard body (Ledger handoff section 9, board D1-HT): four KPI cards,
  then a 2:1 grid of chart cards and Needs attention. Figures come from
  App\Services\Dashboard\SchoolDashboardFigures. $figures is null when they could not be loaded.
--}}
@php
    $f = $figures;
    $hasResults = $f && $f['results']['total'] > 0;
    $r = $f['results'] ?? ['approved' => 0, 'waiting' => 0, 'entering' => 0, 'none' => 0, 'total' => 0];
    $sittingName = $f['sitting']?->name ?? 'this sitting';
    $termLine = trim(($f['term']?->name ?? '').' '.(\App\Helpers\SiteHelper::getAcademicYear((int) auth()->user()->school_id)?->name ?? ''));
    $plural = fn (int $n, string $one, string $many) => $n === 1 ? $one : $many;

    $attention = [];
    if ($f) {
        $noTeacher = $f['noClassTeacher'];
        if (count($noTeacher) > 3) {
            $attention[] = ['state' => 'err', 'word' => 'Needs action', 'title' => count($noTeacher).' streams have no class teacher',
                'detail' => implode(', ', array_slice(array_column($noTeacher, 'stream'), 0, 3)).' and '.(count($noTeacher) - 3).' more. Report cards need a class teacher to release.',
                'href' => url('/admin/classes'), 'link' => 'Assign in Classes and streams'];
        } else {
            foreach ($noTeacher as $row) {
                $attention[] = ['state' => 'err', 'word' => 'Needs action', 'title' => $row['stream'].' has no class teacher',
                    'detail' => $row['learners'].' '.$plural($row['learners'], 'learner', 'learners').'. Report cards need a class teacher to release.',
                    'href' => url('/admin/classes'), 'link' => 'Assign in Classes and streams, '.$row['stream']];
            }
        }
        if ($f['oldestWaiting']) {
            $w = $f['oldestWaiting'];
            $attention[] = ['state' => 'warn', 'word' => 'Waiting', 'title' => $w['subject'].', '.$w['stream'].' is waiting for approval',
                'detail' => $w['since'] ? 'Submitted on '.$w['since']->format('j F').'.' : 'Submitted for approval.',
                'href' => route('admin.marks.submissions'), 'link' => 'Open in Exams and marks, '.$w['subject'].' · '.$w['stream']];
        }
        $empty = $f['noResultStreams'];
        if (count($empty) > 3) {
            // One line for many streams, so Needs attention stays short.
            $attention[] = ['state' => 'neutral', 'word' => 'No results', 'title' => count($empty).' streams have no results this term',
                'detail' => implode(', ', array_slice($empty, 0, 3)).' and '.(count($empty) - 3).' more. No subject has been entered yet.',
                'href' => route('admin.marks.submissions'), 'link' => 'Open in Exams and marks'];
        } else {
            foreach ($empty as $stream) {
                $attention[] = ['state' => 'neutral', 'word' => 'No results', 'title' => $stream.' has no results this term',
                    'detail' => 'No subject has been entered yet.',
                    'href' => route('admin.marks.submissions'), 'link' => 'Open in Exams and marks, '.$stream];
            }
        }
        $linkWaiting = (int) ($connectedTools['whatsappPending'] ?? 0);
        if ($linkWaiting > 0) {
            $attention[] = ['state' => 'warn', 'word' => 'Waiting', 'testid' => 'dashboard-whatsapp-waiting',
                'title' => $linkWaiting.' '.$plural($linkWaiting, 'parent is', 'parents are').' waiting to link WhatsApp',
                'detail' => 'A parent asked to link their WhatsApp number. Approve or decline it.',
                'href' => route('whatsapp.dashboard'), 'link' => 'Open in WhatsApp'];
        }
        if ($f['parentsWithoutPhone'] > 0) {
            $n = $f['parentsWithoutPhone'];
            $attention[] = ['state' => 'warn', 'word' => 'No phone', 'title' => $n.' '.$plural($n, 'parent has', 'parents have').' no phone number',
                'detail' => 'They won\'t get messages.',
                'href' => url('/admin/parents'), 'link' => 'Add in Parents'];
        }
    }
    $icons = [
        'ok' => '<path d="M20 6 9 17l-5-5"/>',
        'warn' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'err' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'neutral' => '<path d="M5 12h14"/>',
        'pencil' => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
    ];
    $segments = [
        ['key' => 'approved', 'label' => 'Approved', 'color' => '#15803D', 'icon' => 'ok'],
        ['key' => 'waiting', 'label' => 'Waiting for approval', 'color' => '#B45309', 'icon' => 'warn'],
        ['key' => 'entering', 'label' => 'Being entered', 'color' => '#1E6FD9', 'icon' => 'pencil'],
        ['key' => 'none', 'label' => 'No results yet', 'color' => '#64748B', 'icon' => 'neutral'],
    ];
    $low = $f['lowAverages'] ?? [];
    $lowMax = max(1, ...array_column($low, 'count') ?: [1]);
@endphp

@if($f === null)
    <div class="ka-dash-error" role="alert" data-testid="dashboard-error">
        <strong>Couldn't load the dashboard.</strong> Check your connection. We will try again by ourselves.
    </div>
@endif

<div class="ka-kpis" data-testid="dashboard-kpis">
    @if($f === null)
        @foreach(['Learners', 'Results approved', 'Waiting for approval', 'Streams without a class teacher'] as $label)
            <x-ka-kpi :label="$label" status="error" />
        @endforeach
    @else
        <x-ka-kpi label="Learners" :value="$f['streams'] ? $f['learners'] : null" testid="kpi-learners"
            :context="$f['streams'] ? 'in '.$f['streams'].' '.$plural($f['streams'], 'stream', 'streams').($termLine !== '' ? ', '.$termLine : '') : null"
            :href="url('/admin/students')" link="View students" />
        <x-ka-kpi label="Results approved" :value="$hasResults ? $r['approved'] : null" testid="kpi-results-approved"
            :context="$hasResults ? 'of '.$r['total'].' subject '.$plural($r['total'], 'result', 'results').', '.$sittingName : null"
            :state="$hasResults ? ($r['approved'] === $r['total'] ? 'ok' : 'info') : null"
            :state-text="$hasResults ? ($r['approved'] === $r['total'] ? 'All approved' : ($r['total'] - $r['approved']).' not approved yet') : null"
            :href="route('admin.marks.submissions')" link="View results" />
        <x-ka-kpi label="Waiting for approval" :value="($hasResults || $f['waitingForApproval'] > 0) ? $f['waitingForApproval'] : null" testid="kpi-waiting"
            :context="$f['oldestWaiting'] ? $f['oldestWaiting']['subject'].', '.$f['oldestWaiting']['stream'] : ($hasResults ? 'Nothing waiting' : null)"
            :state="$f['oldestWaiting'] && $f['oldestWaiting']['since'] ? 'warn' : null"
            :state-text="$f['oldestWaiting'] && $f['oldestWaiting']['since'] ? 'Waiting since '.$f['oldestWaiting']['since']->format('j F') : null"
            :href="$f['waitingForApproval'] > 0 ? route('admin.marks.submissions') : null" link="Open" />
        <x-ka-kpi label="Streams without a class teacher" :value="$f['streams'] ? count($f['noClassTeacher']) : null" testid="kpi-no-class-teacher"
            :context="$f['noClassTeacher'] ? implode(', ', array_column(array_slice($f['noClassTeacher'], 0, 2), 'stream')) : ($f['streams'] ? 'Every stream has one' : null)"
            :state="$f['noClassTeacher'] ? 'err' : ($f['streams'] ? 'ok' : null)"
            :state-text="$f['noClassTeacher'] ? 'Needs a class teacher' : ($f['streams'] ? 'All assigned' : null)"
            :href="$f['noClassTeacher'] ? url('/admin/classes') : null" link="Assign one" />
    @endif
</div>

<div class="ka-dash-grid">
    <div class="ka-dash-main">
        <section class="ka-chart-card" data-testid="chart-results-progress" aria-labelledby="chart-progress-title">
            <h3 id="chart-progress-title">How far along are this term's {{ $sittingName }} results?</h3>
            @if($f === null)
                <p class="ka-chart-card__sub">Every subject in every stream.</p>
                <p class="ka-kpi__state is-err"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons['err'] !!}</svg>Couldn't load the results. Check your connection.</p>
                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" data-ka-retry>Try again</button>
            @elseif(! $hasResults)
                <p class="ka-chart-card__sub">Every subject in every stream.</p>
                <div class="ka-chart-card__empty" data-testid="chart-results-empty"><strong>No results yet</strong><span>The chart appears after the first subject is approved this term.</span></div>
            @else
                <p class="ka-chart-card__sub">Every subject in every stream: {{ $r['total'] }} subject {{ $plural($r['total'], 'result', 'results') }}.</p>
                <div class="ka-seg" role="img" aria-label="{{ collect($segments)->map(fn ($s) => $r[$s['key']].' '.strtolower($s['label']))->implode(', ') }}">
                    @foreach($segments as $s)
                        @if($r[$s['key']] > 0)
                            <span style="flex:{{ $r[$s['key']] }};background:{{ $s['color'] }}" data-testid="seg-{{ $s['key'] }}"></span>
                        @endif
                    @endforeach
                </div>
                <ul class="ka-seg-legend">
                    @foreach($segments as $s)
                        <li style="color:{{ $s['color'] === '#64748B' ? '#475569' : $s['color'] }}"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$s['icon']] !!}</svg><b data-testid="legend-{{ $s['key'] }}">{{ $r[$s['key']] }}</b><span>{{ $s['label'] }}</span></li>
                    @endforeach
                </ul>
                <details class="ka-chart-table">
                    <summary class="ds-btn ds-btn-outline ds-btn-sm">Show as a table</summary>
                    <table class="ka-table"><thead><tr><th>Status</th><th>Subject results</th></tr></thead><tbody>
                        @foreach($segments as $s)<tr><td>{{ $s['label'] }}</td><td>{{ $r[$s['key']] }}</td></tr>@endforeach
                        <tr><td><strong>Total</strong></td><td><strong>{{ $r['total'] }}</strong></td></tr>
                    </tbody></table>
                </details>
            @endif
        </section>

        <section class="ka-chart-card" data-testid="chart-low-averages" aria-labelledby="chart-low-title">
            <h3 id="chart-low-title">Which streams have the most learners averaging below {{ \App\Services\Dashboard\SchoolDashboardFigures::LOW_AVERAGE }} (grade P7 or lower)?</h3>
            <p class="ka-chart-card__sub">{{ $sittingName }}, approved subjects only. A dash counts as 0. Pending subjects do not count.</p>
            @if($f === null)
                <p class="ka-kpi__state is-err"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons['err'] !!}</svg>Couldn't load the results. Check your connection.</p>
            @elseif($low === [])
                <div class="ka-chart-card__empty"><strong>No results yet</strong><span>The chart appears after the first subject is approved this term.</span></div>
            @else
                <ol class="ka-hbars" data-testid="low-average-bars">
                    @foreach($low as $i => $row)
                        <li @if($i >= 6) class="ka-hbars__more" @endif><span class="ka-hbars__name">{{ $row['stream'] }}</span><span class="ka-hbars__track"><span style="width:{{ round($row['count'] / $lowMax * 100, 1) }}%"></span></span><b>{{ $row['count'] }}</b></li>
                    @endforeach
                </ol>
                @if(count($low) > 6)<p class="ka-chart-card__note">Top 6 of {{ count($low) }} streams on a phone. The table lists all.</p>@endif
                <details class="ka-chart-table">
                    <summary class="ds-btn ds-btn-outline ds-btn-sm">Show as a table</summary>
                    <table class="ka-table"><thead><tr><th>Stream</th><th>Learners below {{ \App\Services\Dashboard\SchoolDashboardFigures::LOW_AVERAGE }}</th></tr></thead><tbody>
                        @foreach($low as $row)<tr><td>{{ $row['stream'] }}</td><td>{{ $row['count'] }}</td></tr>@endforeach
                    </tbody></table>
                </details>
            @endif
        </section>
    </div>

    <section class="ka-attention" data-testid="needs-attention" aria-labelledby="needs-attention-title">
        <h3 id="needs-attention-title">Needs attention</h3>
        @if($f === null)
            <p class="ka-attention__none">Not loaded.</p>
        @elseif($attention === [])
            <p class="ka-attention__none">Nothing needs attention.</p>
        @else
            <ul>
                @foreach($attention as $item)
                    <li class="is-{{ $item['state'] }}" data-testid="attention-item" @if(! empty($item['testid'])) data-item="{{ $item['testid'] }}" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$item['state']] !!}</svg>
                        <div>
                            <p class="ka-attention__title"><span class="ka-attention__word">{{ $item['word'] }}:</span> {{ $item['title'] }}</p>
                            <p class="ka-attention__detail">{{ $item['detail'] }}</p>
                            <a href="{{ $item['href'] }}">{{ $item['link'] }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
