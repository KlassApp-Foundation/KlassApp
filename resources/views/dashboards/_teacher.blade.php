{{-- SPDX-License-Identifier: MIT --}}
{{--
  Teacher dashboard body (Ledger handoff section 9). A class teacher sees board D2-CT for the stream they
  head; any other teacher sees board D3-ST for their own sheets. Figures come from
  App\Services\Dashboard\TeacherDashboardFigures; $figures is null when they could not be loaded.
--}}
@php
    $f = $figures;
    $plural = fn (int $n, string $one, string $many) => $n === 1 ? $one : $many;
    $names = function (array $list): string {
        if (count($list) <= 2) {
            return implode(' and ', $list);
        }

        return $list[0].', '.$list[1].' and '.(count($list) - 2).' more';
    };
    $marksUrl = route('teacher.exam.marks');
    $classUrl = route('teacher.class-stream.index');
    $reviewUrl = route('teacher.marks.approvals');
    $attention = [];
    $isClass = $f && $f['role'] === 'class';

    if ($isClass) {
        foreach ($f['toReview'] as $row) {
            $attention[] = ['state' => 'warn', 'word' => 'Waiting', 'title' => $row['subject'].' is waiting for you',
                'detail' => 'Submitted by '.$row['teacher'].($row['since'] ? ' on '.$row['since']->format('j F') : '').'.',
                'href' => route('teacher.marks.approvals.show', $row['exam_id']), 'link' => 'Review in Review marks, '.$row['subject'].' · '.$f['stream']];
        }
        foreach ($f['entering'] as $row) {
            $attention[] = ['state' => 'pencil', 'word' => 'Being entered', 'title' => $row['subject'].' is still being entered',
                'detail' => $row['teacher'].'.', 'href' => $marksUrl, 'link' => 'See in Marks, '.$row['subject'].' · '.$f['stream']];
        }
        $noPhone = $f['parentsWithoutPhone'];
        if (count($noPhone) > 3) {
            $attention[] = ['state' => 'phone', 'word' => 'No phone', 'title' => count($noPhone).' parents have no phone number',
                'detail' => 'They will not get report messages.', 'href' => $classUrl, 'link' => 'Open Class Streams'];
        } else {
            foreach ($noPhone as $row) {
                $attention[] = ['state' => 'phone', 'word' => 'No phone', 'title' => $row['learner']."'s parent has no phone number",
                    'detail' => 'They will not get report messages.', 'href' => $classUrl, 'link' => 'Open '.$row['learner'].' in Class Streams'];
            }
        }
    } elseif ($f) {
        // Sheets from more than one sitting this term name their sitting, so two rows never read the same.
        $sittings = array_unique(array_column(array_merge($f['sheets'], $f['returned']), 'sitting'));
        $at = fn (array $row) => $row['stream'].(count($sittings) > 1 && $row['sitting'] !== '' ? ' · '.$row['sitting'] : '');
        foreach ($f['sheets'] as $row) {
            if ($row['above']) {
                $attention[] = ['state' => 'err', 'word' => 'Needs action', 'title' => $row['above']['count'] === 1 ? 'Fix '.$row['above']['name']."'s mark" : 'Fix '.$row['above']['count'].' marks above 100',
                    'detail' => ($row['above']['count'] === 1 ? $row['above']['value'].' is above 100.' : 'Marks are out of 100.').' Submit waits for it.',
                    'href' => route('teacher.exam.marks.enter', $row['exam_id']), 'link' => 'Open in Marks, '.$row['subject'].' · '.$at($row)];
            }
        }
        foreach ($f['returned'] as $row) {
            $attention[] = ['state' => 'err', 'word' => 'Returned', 'title' => $row['subject'].', '.$at($row).' was returned',
                'detail' => $row['reason'] !== '' ? '"'.$row['reason'].'"' : 'Returned for fixing.',
                'href' => route('teacher.exam.marks.enter', $row['exam_id']), 'link' => 'Fix in Marks, '.$row['subject'].' · '.$at($row)];
        }
        foreach ($f['sheets'] as $row) {
            if (! $row['above'] && $row['count']['saved'] + $row['count']['no_mark'] > 0) {
                $attention[] = ['state' => 'pencil', 'word' => 'To submit', 'title' => 'Submit '.$row['subject'].', '.$at($row),
                    'detail' => $row['count']['saved'].' saved'.($row['count']['no_mark'] ? ', '.$row['count']['no_mark'].' no mark' : '').($row['count']['not_entered'] ? ', '.$row['count']['not_entered'].' not entered' : '').'.',
                    'href' => route('teacher.exam.marks.enter', $row['exam_id']), 'link' => 'Open in Marks, '.$row['subject'].' · '.$at($row)];
            }
        }
    }
    $sittingName = $f['sitting']?->name ?? 'this sitting';
    $termLine = $f && $f['term'] ? trim($f['term']->name.' '.$f['yearName']) : '';
@endphp

@if($f === null)
    <div class="ka-dash-error" role="alert" data-testid="dashboard-error">
        <strong>Couldn't load the dashboard.</strong> Check your connection. We will try again by ourselves.
    </div>
@endif

<div class="ka-kpis" data-testid="dashboard-kpis">
    @if($f === null)
        @foreach(['Learners', 'Subjects approved', 'To review', 'Parents with no phone'] as $label)
            <x-ka-kpi :label="$label" status="error" />
        @endforeach
    @elseif($isClass)
        @php $s = $f['subjects']; $firstReview = $f['toReview'][0] ?? null; $noPhone = $f['parentsWithoutPhone']; @endphp
        <x-ka-kpi label="Learners" :value="$f['learners']" :context="$f['stream']" testid="kpi-learners" :href="$classUrl" link="View class" />
        <x-ka-kpi label="Subjects approved" :value="$s['total'] ? $s['approved'] : null" testid="kpi-subjects-approved"
            :context="$s['total'] ? 'of '.$s['total'].', '.$sittingName : null"
            :state="$s['total'] ? ($s['notApproved'] === [] ? 'ok' : 'info') : null"
            :state-text="$s['total'] ? ($s['notApproved'] === [] ? 'All approved' : $names($s['notApproved']).' not yet') : null"
            :href="$s['total'] ? $marksUrl : null" link="View subjects" />
        <x-ka-kpi label="To review" :value="count($f['toReview'])" testid="kpi-to-review"
            :context="$firstReview ? $firstReview['subject'].', from '.$firstReview['teacher'] : 'Nothing to review'"
            :state="$firstReview ? 'warn' : null" :state-text="$firstReview ? 'Waiting for you' : null"
            :href="$firstReview ? $reviewUrl : null" link="Review" />
        <x-ka-kpi label="Parents with no phone" :value="count($noPhone)" testid="kpi-parents-no-phone"
            :context="count($noPhone) === 1 ? $noPhone[0]['learner'].'\'s parent' : (count($noPhone) > 1 ? count($noPhone).' learners\' parents' : 'Every parent has one')"
            :state="$noPhone ? 'warn' : 'ok'" :state-text="$noPhone ? 'Won\'t get messages' : 'All reachable'"
            :href="$noPhone ? $classUrl : null" link="Add a number" />
    @elseif($f['streams'] === 0 && $f['sheets'] === [] && $f['waiting'] === [] && $f['ownSubjects'] === 0)
        @foreach(['Sheets to submit', 'Waiting for approval', 'Approved', 'Learners'] as $label)
            <x-ka-kpi :label="$label" status="empty" />
        @endforeach
    @else
        @php $first = $f['sheets'][0] ?? null; $wait = $f['waiting'][0] ?? null; @endphp
        <x-ka-kpi label="Sheets to submit" :value="count($f['sheets'])" testid="kpi-sheets-to-submit"
            :context="$first ? $first['subject'].', '.$first['stream'] : 'Nothing to submit'"
            :state="$first ? ($first['above'] ? 'err' : 'info') : 'ok'"
            :state-text="$first ? ($first['count']['saved'].' of '.$first['count']['learners'].' saved'.($first['above'] ? ', '.$first['above']['count'].' '.$plural($first['above']['count'], 'mark', 'marks').' above 100' : '')) : 'All submitted'"
            :href="$first ? route('teacher.exam.marks.enter', $first['exam_id']) : null" link="Open sheet" />
        <x-ka-kpi label="Waiting for approval" :value="count($f['waiting'])" testid="kpi-waiting"
            :context="$wait ? $wait['subject'].', with '.$wait['classTeacher'] : 'Nothing waiting'"
            :state="$wait && $wait['since'] ? 'warn' : null" :state-text="$wait && $wait['since'] ? 'Since '.$wait['since']->format('j F') : null"
            :href="$wait ? $marksUrl : null" link="View" />
        <x-ka-kpi label="Approved" :value="$f['ownSubjects'] ? $f['approved'] : null" testid="kpi-approved"
            :context="$f['ownSubjects'] ? 'of your '.$f['ownSubjects'].' '.$plural($f['ownSubjects'], 'subject', 'subjects').', '.$sittingName : null"
            :state="$f['ownSubjects'] ? ($f['approved'] === 0 ? 'neutral' : 'ok') : null"
            :state-text="$f['ownSubjects'] ? ($f['approved'] === 0 ? 'None yet' : ($f['approved'] === $f['ownSubjects'] ? 'All approved' : null)) : null" />
        <x-ka-kpi label="Learners" :value="$f['streams'] ? $f['learners'] : null" testid="kpi-learners"
            :context="$f['streams'] ? 'you teach, in '.$f['streams'].' '.$plural($f['streams'], 'stream', 'streams') : null"
            :href="$classUrl" link="View class" />
    @endif
</div>

@if($f === null || $isClass)
    <div class="ka-dash-grid">
        <div class="ka-dash-main">
            @php $spread = $f['gradeSpread'] ?? null; @endphp
            <section class="ka-chart-card" data-testid="chart-grade-spread" aria-labelledby="chart-spread-title">
                @if($spread)
                    @php $max = max(1, ...array_column($spread['bars'], 'count')); @endphp
                    <h3 id="chart-spread-title">How are {{ $f['stream'] }}'s {{ $spread['subject'] }} marks spread across grades?</h3>
                    <p class="ka-chart-card__sub">{{ $sittingName }} {{ $spread['subject'] }}, approved, {{ $spread['learners'] }} {{ $plural($spread['learners'], 'learner', 'learners') }}. One bar per grade.</p>
                    <ol class="ka-vbars" role="img" aria-label="{{ collect($spread['bars'])->map(fn ($b) => $b['grade'].' '.$b['count'])->implode(', ') }}">
                        @foreach($spread['bars'] as $bar)
                            <li><b>{{ $bar['count'] }}</b><span class="ka-vbars__bar" style="height:{{ round($bar['count'] / $max * 140) }}px"></span></li>
                        @endforeach
                    </ol>
                    <ol class="ka-vbars-labels" aria-hidden="true">@foreach($spread['bars'] as $bar)<li>{{ $bar['grade'] }}</li>@endforeach</ol>
                    <details class="ka-chart-table">
                        <summary class="ds-btn ds-btn-outline ds-btn-sm">Show as a table</summary>
                        <table class="ka-table"><thead><tr><th>Grade</th><th>Learners</th></tr></thead><tbody>
                            @foreach($spread['bars'] as $bar)<tr><td>{{ $bar['grade'] }}</td><td>{{ $bar['count'] }}</td></tr>@endforeach
                        </tbody></table>
                    </details>
                @else
                    <h3 id="chart-spread-title">How are this term's {{ $sittingName }} marks spread across grades?</h3>
                    @if($f === null)
                        <p class="ka-kpi__state is-err">Couldn't load the results. Check your connection.</p>
                    @else
                        <div class="ka-chart-card__empty" data-testid="chart-grade-spread-empty"><strong>No results yet</strong><span>The chart appears after the first subject is approved this term.</span></div>
                    @endif
                @endif
            </section>
        </div>
        <div class="ka-dash-side">
            @include('dashboards._attention', ['items' => $attention, 'loaded' => $f !== null])
            @if($f && $f['lowest'] !== [])
                <section class="ka-chart-card ka-lowest" data-testid="lowest-averages" aria-labelledby="lowest-title">
                    <h3 id="lowest-title">Lowest averages so far</h3>
                    <p class="ka-chart-card__sub">Approved subjects only ({{ $sittingName }}). A dash counts as 0.</p>
                    <ul>
                        @foreach($f['lowest'] as $row)
                            @php $initials = collect(explode(' ', $row['name']))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''); @endphp
                            <li data-testid="lowest-learner">
                                <span class="ka-lowest__avatar" aria-hidden="true">{{ $initials }}</span>
                                <div><p class="ka-lowest__name">{{ $row['name'] }}</p><p class="ka-lowest__detail">Average {{ $row['average'] }} over {{ $f['subjects']['approved'] }} approved {{ $plural($f['subjects']['approved'], 'subject', 'subjects') }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@else
    <div class="ka-dash-grid ka-dash-grid--single">
        @include('dashboards._attention', ['items' => $attention, 'loaded' => true])
    </div>
@endif
