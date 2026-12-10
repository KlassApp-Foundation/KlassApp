{{-- SPDX-License-Identifier: MIT --}}
{{-- Release marks: controls, the combined mark sheet, and one example of the WhatsApp message. --}}
@extends($layout)

@section('content')
@php
    $examId = (int) ($old['exam_id'] ?? 0);
    $when = $old['when'] ?? 'now';
    $selectedClass = (string) ($old['class'] ?? '');
    $selectedStream = (string) ($old['stream'] ?? '');
@endphp
@include('partials.ka-screen')
<div class="ka-release" data-testid="marks-release-create">
    @if(($area ?? '') === 'admin')
        @include('partials.ka-marks-nav', ['marksNav' => 'release'])
        @include('partials.ka-lifecycle', ['current' => 'approved'])
    @endif
    <header class="ka-release-head">
        <h1 class="ka-h1">Release report cards</h1>
        <p class="ka-sub">Choose the exam and who receives it. The sheet shows the marks that will be sent.</p>
    </header>
    @if($errors->any())
        <div class="ka-alert ka-alert-error" role="alert" data-testid="release-error">{{ $errors->first() }}</div>
    @endif
    <!-- design review: class choice stays the existing class and stream selects, not a second checkbox release flow -->
    <!-- design review: loading stays a normal page load; there is no fake progress spinner -->
    @if(!empty($exams) && $exams->isNotEmpty())
        <ol class="ka-life" data-testid="release-steps" aria-label="Release steps">
            <li class="{{ ($subjectsApproved ?? false) ? 'is-done' : 'is-now' }}"><span>1</span><span><strong>All subjects approved</strong><br><span style="font-size:.75rem;color:#475569">{{ collect($approvals ?? [])->where('state', 'approved')->count() }} of {{ count($approvals ?? []) }} approved</span></span></li>
            <li class="{{ ($confirming ?? false) ? 'is-now' : '' }}" data-testid="release-step-preview" @if(($old['pilot'] ?? 'class') !== 'chosen') hidden @endif><span>2</span><span><strong>Preview</strong><br><span style="font-size:.75rem;color:#475569">Check the sheet and the message</span></span></li>
            <li><span data-testid="release-step-release-number">{{ ($old['pilot'] ?? 'class') === 'chosen' ? 3 : 2 }}</span><span><strong>Release</strong><br><span style="font-size:.75rem;color:#475569">Families are told only from this step</span></span></li>
        </ol>
    @endif

    @if($exams->isEmpty())
        <div class="ka-card ka-empty"><p class="ka-sub" style="margin:0">No exam has marks in your classes yet.</p></div>
    @else
    <div class="ka-rel-page">
        <div class="ka-rel-filters">
            <div class="ka-rel-bar" data-testid="marks-release-controls" id="release-filters" data-ka-filters>
                <button type="button" class="ka-filter-launch ds-btn ds-btn-outline" data-ka-open-filters="release-filters" data-testid="marks-filters-open">Filters</button>
                <div class="ka-filter-backdrop" data-ka-close-filters></div>
                <form class="ka-rel-scope ka-filter-panel" method="GET" action="{{ route($area.'.marks.releases.create') }}">
                    <h2 class="ka-h2 ka-filter-launch">Filters</h2>
                    <label class="ka-rel-control">
                        <span>Exam</span>
                        <select name="exam_id" onchange="this.form.submit()">
                            @foreach($exams as $e)
                                <option value="{{ $e['id'] }}" @selected($examId === $e['id'])>{{ $e['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="ka-rel-control">
                        <span>Class</span>
                        <select name="class" data-testid="release-class" onchange="this.form.submit()">
                            @if($isAdmin)<option value="">All classes</option>@endif
                            @foreach($classOptions as $className)
                                <option value="{{ $className }}" @selected($selectedClass === $className)>{{ $className }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="ka-rel-control">
                        <span>Stream</span>
                        <select name="stream" data-testid="release-stream" onchange="this.form.submit()">
                            <option value="">All streams</option>
                            @foreach($streamOptions as $streamName)
                                <option value="{{ $streamName }}" @selected($selectedStream === $streamName)>{{ $streamName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <input type="hidden" name="when" id="ka-rel-when-keep" value="{{ $when }}">
                    <input type="hidden" name="scheduled_for" id="ka-rel-when-at" value="{{ $old['scheduled_for'] ?? '' }}">
                </form>
            </div>
        </div>

        <form class="ka-rel-go" method="POST" action="{{ ($confirming ?? false) || (($old['pilot'] ?? 'class') !== 'chosen') ? route($area.'.marks.releases.store') : route($area.'.marks.releases.preview') }}" data-store-action="{{ route($area.'.marks.releases.store') }}" data-preview-action="{{ route($area.'.marks.releases.preview') }}" data-confirming="{{ ($confirming ?? false) ? '1' : '0' }}" style="display:contents">
            @csrf
            <div class="ka-rel-reason">
                <input type="hidden" name="exam_id" value="{{ $examId }}">
                <input type="hidden" name="class" value="{{ $selectedClass }}">
                <input type="hidden" name="stream" value="{{ $selectedStream }}">
                @if(!empty($old['standard_link_id']))
                    <input type="hidden" name="standard_link_id" value="{{ (int) $old['standard_link_id'] }}">
                @endif
                <input type="hidden" name="timezone" class="ka-rel-timezone" value="{{ $old['timezone'] ?? 'Africa/Kampala' }}">
                @if(($needsReason ?? false) || $errors->has('release_reason'))
                    <label class="ka-rel-reason-box" data-testid="release-reason">
                        <span>{{ $releaseReasonPrompt ?? 'Why release this sitting again?' }}</span>
                        <textarea name="release_reason" maxlength="500" required>{{ old('release_reason') }}</textarea>
                    </label>
                    <p class="ka-sub" style="margin:8px 0 0">Required. Families get a short note that results were updated. Your reason is kept in the release history, not sent to families.</p>
                @endif
                @error('release_reason')<p class="ka-rel-error ka-alert ka-alert-error" role="alert" data-testid="release-reason-error">{{ $message }}</p>@enderror
            </div>

            <aside class="ka-rel-aside" data-testid="release-aside">
                <h2 class="ka-h2">Who will be told</h2>
                <fieldset class="ka-rel-pilot" data-testid="release-pilot">
                    <legend>Who receives this release</legend>
                    <label><input type="radio" name="pilot" value="class" @checked(($old['pilot'] ?? 'class') !== 'chosen')> Everyone in this class</label>
                    <label><input type="radio" name="pilot" value="chosen" @checked(($old['pilot'] ?? 'class') === 'chosen')> Only the people I choose</label>
                </fieldset>
                <div data-testid="release-pilot-list" @if(($old['pilot'] ?? 'class') !== 'chosen') hidden @endif @if($confirming ?? false) hidden @endif>
                @if(!($confirming ?? false))
                    <p class="ka-sub" style="margin:0" data-testid="release-pilot-scope">Only the people you choose are told. The rest of the class is not.</p>
                    @forelse(($pilotChoices ?? []) as $choice)
                        <div class="ka-rel-pilot-learner">
                            <strong>{{ $choice['name'] }}</strong>
                            @if($choice['parents'] === [])
                                <label>
                                    <input type="checkbox" name="pilot_parents[]" value="{{ $choice['student_id'] }}:0" @checked(in_array($choice['student_id'].':0', $old['pilot_parents'] ?? [], true) || in_array($choice['student_id'], $old['pilot_learners'] ?? [], true))>
                                    This learner has no linked parent
                                </label>
                            @else
                                <label>
                                    <input type="checkbox" name="pilot_learners[]" value="{{ $choice['student_id'] }}" @checked(in_array($choice['student_id'], array_map('intval', $old['pilot_learners'] ?? []), true))>
                                    Every linked parent of this learner
                                </label>
                                @foreach($choice['parents'] as $parent)
                                    <label>
                                        <input type="checkbox" name="pilot_parents[]" value="{{ $choice['student_id'] }}:{{ $parent['id'] }}" @checked(in_array($choice['student_id'].':'.$parent['id'], $old['pilot_parents'] ?? [], true))>
                                        {{ $parent['name'] }} · {{ $parent['number'] }}
                                    </label>
                                @endforeach
                            @endif
                        </div>
                    @empty
                        <p class="ka-sub" style="margin:0">No learners in this class yet.</p>
                    @endforelse
                @endif
                </div>
                @error('pilot')<p class="ka-rel-error" data-testid="release-pilot-error">{{ $message }}</p>@enderror
                @if($confirming && ($old['pilot'] ?? 'class') === 'chosen')
                    <input type="hidden" name="pilot_confirmed" value="1">
                    @foreach(($old['pilot_learners'] ?? []) as $learnerId)
                        <input type="hidden" name="pilot_learners[]" value="{{ (int) $learnerId }}">
                    @endforeach
                    @foreach(($old['pilot_parents'] ?? []) as $token)
                        <input type="hidden" name="pilot_parents[]" value="{{ $token }}">
                    @endforeach
                    <div data-testid="release-pilot-preview">
                        <p class="ka-sub" style="margin:0">The rest of the class is not told.</p>
                        @foreach(($pilotLines ?? []) as $line)
                            <article data-testid="release-pilot-person">
                                <p><strong>{{ $line['learner'] }}</strong> · {{ $line['parent'] }} · {{ $line['number'] }}</p>
                                <p>{{ $line['told'] ? 'Will be told' : 'Will not be told' }}@if($line['reason']) — {{ $line['reason'] }}@endif</p>
                                @if($line['message'] !== '')
                                    <div data-testid="release-pilot-message">{!! \App\Support\WhatsAppMessagePreview::html($line['message']) !!}</div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
                <p class="ka-sub" style="margin:0" data-testid="release-audience">Nothing is sent until you release, and KlassApp does not message a parent first.</p>
                @if(($old['pilot'] ?? 'class') !== 'chosen')
                @forelse(($audience['classes'] ?? []) as $classRow)
                    <div data-testid="release-audience-class">{{ $classRow['name'] }} · {{ $classRow['parents'] }} {{ \Illuminate\Support\Str::plural('parent', $classRow['parents']) }}</div>
                @empty
                    <div>No students in this selection yet.</div>
                @endforelse
                <div><strong>{{ $audience['parents'] ?? 0 }}</strong> parents · <strong>{{ $audience['whatsapp'] ?? 0 }}</strong> on WhatsApp</div>
                @endif
                <details class="ka-rel-wa" data-testid="what-parents-receive">
                    <summary>What parents receive</summary>
                    @if($confirming)
                        <p class="ka-rel-when-label">Send these marks?</p>
                    @endif
                    <div class="ka-rel-wa-body" data-testid="release-marks-message">{!! \App\Support\WhatsAppMessagePreview::html($previewMessage) !!}</div>
                </details>
                <div class="ka-rel-seg" role="radiogroup" aria-label="When">
                    <label><input type="radio" name="when" value="now" @checked($when !== 'schedule')> Release now</label>
                    <label><input type="radio" name="when" value="schedule" @checked($when === 'schedule')> Schedule</label>
                </div>
                <label class="ka-rel-control ka-rel-when-at" @if($when !== 'schedule') hidden @endif>
                    <span class="sr-only">Date and time</span>
                    <input type="datetime-local" name="scheduled_for" value="{{ $old['scheduled_for'] ?? '' }}" aria-label="Date and time">
                </label>
                @if($confirming)
                    <p class="ka-rel-when-label" data-testid="release-when">{{ $whenLabel }}</p>
                @endif
                @if($pastSitting ?? false)
                    <label class="ka-rel-check" data-testid="release-confirm-past">
                        <span><input type="checkbox" name="confirm_past" value="1" @checked(old('confirm_past'))> This sitting is from an earlier term or year. Release it anyway.</span>
                    </label>
                @endif
                <label class="ka-rel-check" data-testid="release-whatsapp-send">
                    <span><input type="checkbox" name="whatsapp_send" value="1" @checked(old('whatsapp_send', $old['whatsapp_send'] ?? false))> Send these results on WhatsApp</span>
                </label>
                <p class="ka-sub" style="margin:0">Off by default. With it off, the release still happens and opens the portal, Toshi and the report cards, and nothing is sent. A send also waits until <code>results_released</code> is approved by Meta.</p>
                @error('scheduled_for')<p class="ka-rel-error ka-alert ka-alert-error" role="alert">{{ $message }}</p>@enderror
                @error('exam_id')<p class="ka-rel-error">{{ $message }}</p>@enderror
                @error('standard_link_id')<p class="ka-rel-error">{{ $message }}</p>@enderror
                @error('approval')<p class="ka-rel-error ka-alert ka-alert-error" role="alert" data-testid="release-approval-error">{{ $message }}</p>@enderror
                @error('confirm_past')<p class="ka-rel-error ka-alert ka-alert-error" role="alert" data-testid="release-confirm-past-error">{{ $message }}</p>@enderror
                @if(!empty($releasedLock))
                    @include('partials.ka-released-lock', ['lock' => $releasedLock])
                @endif
                <div class="ka-release-go">
                @php
                    $notApproved = collect($approvals ?? [])->where('state', '!=', 'approved')->count();
                    $blocked = ! ($subjectsApproved ?? false);
                @endphp
                @if($blocked)
                    <p class="ka-rel-blocked" id="release-blocked-reason" data-testid="release-blocked-reason">
                        @if(($approvals ?? []) === [])
                            Nothing to release yet: no subject in this selection has approved marks.
                        @else
                            {{ $notApproved === 1 ? '1 subject is' : $notApproved.' subjects are' }} not approved yet. Release opens once every subject is approved.
                        @endif
                    </p>
                @endif
                <button type="submit" class="ds-btn ds-btn-primary" @if($blocked) disabled aria-describedby="release-blocked-reason" @endif data-testid="release-marks-confirm" data-exam-name="{{ $examName }}" data-class-count="{{ $classCount }}" data-release-to="{{ $releaseTo }}">{{ $confirming ? ($when === 'schedule' ? 'Confirm schedule' : 'Confirm and release') : ((($old['pilot'] ?? 'class') === 'chosen') ? 'Preview who will be told' : $buttonLabel) }}</button>
                </div>
                @if(($releaseHistory ?? collect())->isNotEmpty())
                    <div data-testid="release-history">
                        <div style="font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#64748B">Release history</div>
                        @foreach($releaseHistory as $past)
                            <div style="font-size:.82rem;color:#334155">
                                {{ $past->released_at?->timezone($past->timezone ?: 'Africa/Kampala')->format('j M Y') ?? '—' }}
                                · {{ $past->exam?->examType?->name ?? 'Exam' }}
                                · {{ $past->scope === 'school' ? 'All classes' : trim(($past->standardLink?->section?->name ?? '').' '.($past->standardLink?->stream ?? '')) }}
                                · {{ $releaserNames[(int) $past->created_by] ?? 'Unknown' }}
                                @if(filled($past->release_reason))
                                    <div data-testid="release-history-reason">{{ $past->release_reason }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </aside>
        </form>

    @if(!empty($approvals))
        <div class="ka-rel-approvals">
            <x-fold-list tag="ul" class="ka-card" data-testid="release-subject-approvals">
                @foreach($approvals as $row)
                    <li class="ka-row" data-testid="release-subject-approval" data-state="{{ $row['state'] }}">{{ $row['name'] }}@if($row['class_name'] !== '') · {{ $row['class_name'] }}@endif — {{ $row['label'] }}</li>
                @endforeach
            </x-fold-list>
        </div>
    @endif

    @if(($missingCount ?? 0) > 0)
        <p data-testid="release-missing-fact">{{ $missingCount === 1 ? '1 mark is missing and will count as 0' : $missingCount.' marks are missing and will count as 0' }}.</p>
    @endif

    <div class="ka-rel-sheet {{ $wide ? 'ka-rel-sheet--wide' : '' }}" data-testid="marks-release-sheet">
        <table class="ka-rel-grid">
            <thead>
                <tr>
                    <th><button type="button" data-sort="name">Student</button></th>
                    @foreach($sheet['subjects'] as $subject)
                        <th class="ka-rel-num"><button type="button" data-sort="subject" data-subject="{{ $subject['key'] }}">{{ $subject['name'] }}</button></th>
                    @endforeach
                    <th class="ka-rel-num"><button type="button" data-sort="total">Total</button></th>
                    <th class="ka-rel-num"><button type="button" data-sort="average">Average</button></th>
                    <th class="ka-rel-num">AGG</th>
                    <th class="ka-rel-num">Division</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sheet['groups'] as $group)
                    <tr class="ka-rel-group" data-class="{{ $group['class_name'] }}" data-stream="{{ $group['stream'] }}">
                        <th colspan="{{ 5 + count($sheet['subjects']) }}">
                            {{ $group['class_name'] !== '' ? $group['class_name'] : 'Class' }}
                            @if($group['stream'] !== '') · {{ $group['stream'] }} @endif
                            · {{ $group['count'] }} {{ $group['count'] === 1 ? 'student' : 'students' }}
                        </th>
                    </tr>
                    @foreach($group['students'] as $student)
                        <tr class="ka-rel-student" data-testid="sheet-student" data-class="{{ $group['class_name'] }}" data-stream="{{ $group['stream'] }}" data-name="{{ $student['name'] }}" data-total="{{ $student['sort_total'] }}" data-average="{{ $student['sort_average'] }}">
                            <th scope="row">{{ $student['name'] }}</th>
                            @foreach($sheet['subjects'] as $subject)
                                @php $cell = $student['cells'][$subject['key']] ?? null; @endphp
                                <td class="ka-rel-num" data-subject="{{ $subject['key'] }}" data-value="{{ $cell['mark'] ?? '' }}">
                                    @if(in_array(strtoupper((string) ($cell['mark'] ?? '')), ['AB', 'ABS'], true))
                                        <span class="ka-rel-mark" data-testid="release-cell-absent">ABS</span>
                                    @elseif($cell)
                                        <span class="ka-rel-mark">{{ $cell['mark'] }}</span>
                                        <span class="ka-rel-grade">{{ $cell['grade'] }}</span>
                                    @else
                                        <span class="ka-rel-mark" data-testid="release-cell-missing">Missing</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="ka-rel-num">{{ $student['total'] }}</td>
                            <td class="ka-rel-num">{{ $student['average'] }}</td>
                            <td class="ka-rel-num"><strong>{{ $student['agg'] }}</strong></td>
                            <td class="ka-rel-num"><strong>{{ $student['division'] }}</strong></td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="{{ 5 + count($sheet['subjects']) }}">No students in this exam yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    function timezone() {
        try { return Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { return ''; }
    }
    document.addEventListener('submit', function (e) {
        var input = e.target && e.target.querySelector ? e.target.querySelector('input.ka-rel-timezone') : null;
        var tz = timezone();
        if (input && tz) { input.value = tz; }
    }, true);

    // Delegate. Vue remounts #app after this script runs, so listeners on the
    // original nodes would never see a click.
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || !input.matches) { return; }
        if (input.matches('.ka-rel-seg input[name="when"]')) {
            var schedule = input.value === 'schedule' && input.checked;
            var field = document.querySelector('label.ka-rel-when-at');
            if (field) { field.hidden = !schedule; }
            var keep = document.getElementById('ka-rel-when-keep');
            if (keep) { keep.value = input.value; }
            var button = document.querySelector('[data-testid="release-marks-confirm"]');
            var pilotChosen = document.querySelector('input[name="pilot"][value="chosen"]');
            if (button && button.getAttribute('data-exam-name') && !button.textContent.startsWith('Confirm') && !(pilotChosen && pilotChosen.checked)) {
                var total = button.getAttribute('data-class-count') || '0';
                var noun = total === '1' ? 'class' : 'classes';
                button.textContent = (schedule ? 'Schedule ' : 'Release ') + button.getAttribute('data-exam-name') + ' marks to ' + total + ' ' + noun;
            }
        }
        if (input.matches('label.ka-rel-when-at input')) {
            var keepAt = document.getElementById('ka-rel-when-at');
            if (keepAt) { keepAt.value = input.value; }
        }
        if (input.matches('input[name="pilot"]')) {
            var chosen = input.value === 'chosen' && input.checked;
            var list = document.querySelector('[data-testid="release-pilot-list"]');
            if (list) { list.hidden = !chosen; }
            var previewStep = document.querySelector('[data-testid="release-step-preview"]');
            if (previewStep) { previewStep.hidden = !chosen; }
            var releaseNumber = document.querySelector('[data-testid="release-step-release-number"]');
            if (releaseNumber) { releaseNumber.textContent = chosen ? '3' : '2'; }
            var form = input.closest('form');
            if (form && form.getAttribute('data-confirming') !== '1') {
                form.action = chosen ? form.getAttribute('data-preview-action') : form.getAttribute('data-store-action');
            }
            var pilotButton = document.querySelector('[data-testid="release-marks-confirm"]');
            if (pilotButton && !pilotButton.textContent.startsWith('Confirm')) {
                pilotButton.textContent = chosen ? 'Preview who will be told' : ('Release to ' + (pilotButton.getAttribute('data-release-to') || ''));
            }
        }
    });

    var dir = {};
    document.addEventListener('click', function (e) {
        var button = e.target && e.target.closest ? e.target.closest('[data-testid="marks-release-sheet"] button[data-sort]') : null;
        if (!button) { return; }
        var sheet = button.closest('[data-testid="marks-release-sheet"]');
        var key = button.getAttribute('data-sort') + ':' + (button.getAttribute('data-subject') || '');
        dir[key] = dir[key] === 'asc' ? 'desc' : 'asc';
        var subject = button.getAttribute('data-subject');
        sheet.querySelectorAll('tr.ka-rel-group').forEach(function (header) {
                var rows = [];
                var next = header.nextElementSibling;
                while (next && next.classList.contains('ka-rel-student')) {
                    rows.push(next);
                    next = next.nextElementSibling;
                }
                rows.sort(function (a, b) {
                    var av, bv;
                    if (button.getAttribute('data-sort') === 'name') {
                        av = a.getAttribute('data-name') || '';
                        bv = b.getAttribute('data-name') || '';
                        return dir[key] === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
                    }
                    if (subject) {
                        var ac = a.querySelector('[data-subject="' + subject + '"]');
                        var bc = b.querySelector('[data-subject="' + subject + '"]');
                        av = parseFloat(ac ? ac.getAttribute('data-value') : '');
                        bv = parseFloat(bc ? bc.getAttribute('data-value') : '');
                    } else {
                        av = parseFloat(a.getAttribute('data-' + button.getAttribute('data-sort')) || '');
                        bv = parseFloat(b.getAttribute('data-' + button.getAttribute('data-sort')) || '');
                    }
                    if (isNaN(av)) { av = -1; }
                    if (isNaN(bv)) { bv = -1; }
                    return dir[key] === 'asc' ? av - bv : bv - av;
                });
                rows.forEach(function (row) { header.parentNode.insertBefore(row, next); });
            });
    });
})();
</script>
@endpush
