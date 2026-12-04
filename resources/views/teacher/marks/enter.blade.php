@extends('layouts.teacher.layout')

{{-- Marks entry sheet (Ledger handoff, section 3). Each mark saves by itself; one counting rule
     (App\Services\Marks\MarkSheetCount) drives the status line, the row words and the footer.
     public/js/marks-entry.js keeps them current while the teacher types, queues marks on this device
     while offline, and shows a conflict on the row when another device changed the same mark (D14). --}}
@section('content')
@php
    $total = $count['learners'];
    $offlineKey = 'ka-marks:'.$exam->school_id.':'.$exam->id.':'.auth()->id();
    $submitOn = $submitAllowed && $canWrite && $hasSavedWork;
@endphp
<div class="ledger-marks" data-marks-sheet
     data-exam="{{ $exam->id }}"
     data-save-base="{{ url('teacher/exam/'.$exam->id.'/marks/learner') }}"
     data-store-key="{{ $offlineKey }}"
     data-locked="{{ $locked ? '1' : '0' }}"
     data-can-write="{{ $canWrite ? '1' : '0' }}"
     data-has-saved-work="{{ $hasSavedWork ? '1' : '0' }}">

    <header class="ledger-marks__head">
        <div>
            <p class="ledger-marks__crumb"><a href="{{ route('teacher.exam.marks') }}">Marks</a> / {{ $subject }} · {{ $classLabel }}</p>
            <h1 class="ledger-marks__title">{{ $subject ?: 'Marks' }}<span class="ledger-marks__class">{{ $classLabel }}</span></h1>
            <p class="ledger-marks__context">Out of 100. Saves by itself. Tab or Enter moves down.</p>
        </div>
        @if(count($tabs) > 0)
            <nav class="ledger-tabs" aria-label="Exam sets" data-testid="exam-set-tabs">
                @foreach($tabs as $tab)
                    <a href="{{ $tab['url'] }}" @if($tab['current']) aria-current="page" @endif>
                        {{ $tab['label'] }}
                        <small>@if($tab['locked'])<span aria-hidden="true">🔒 </span>@endif{{ $tab['state'] }}</small>
                    </a>
                @endforeach
            </nav>
        @endif
    </header>

    @php $hasStreams = ($showStreamColumn ?? false) && count($entryStreams ?? []) > 0; @endphp
    @if($hasStreams || $canWrite)
    <div class="ledger-marks__tools">
        @if($hasStreams)
            <span role="radiogroup" aria-label="Stream" data-testid="marks-entry-stream-filter" style="display:inline-flex;gap:6px;flex-wrap:wrap">
                <a class="ledger-marks__chip" href="{{ route('teacher.exam.marks.enter', $exam) }}" role="radio" aria-checked="{{ empty($selectedStreamId) ? 'true' : 'false' }}">All · {{ $rosterTotal }}</a>
                @foreach($entryStreams as $stream)
                    <a class="ledger-marks__chip" href="{{ route('teacher.exam.marks.enter', ['exam' => $exam, 'stream' => $stream['id']]) }}" role="radio" aria-checked="{{ (int) ($selectedStreamId ?? 0) === (int) $stream['id'] ? 'true' : 'false' }}">{{ $stream['label'] }} · {{ $streamCounts[$stream['label']] ?? 0 }}</a>
                @endforeach
            </span>
        @endif
        @if($canWrite)
            <a class="ledger-marks__link" href="{{ route('teacher.exam.marks.import.page', $exam) }}" data-testid="marks-paste-upload">Paste or upload marks</a>
        @endif
    </div>
    @endif

    {{-- The banner slot: one block at a time. Error is role alert; offline and info are status. --}}
    <div data-banner-slot>
        @if($locked)
            <div class="ledger-banner" data-variant="info" role="status" data-testid="marks-banner">{{ $lockedBanner }}</div>
        @elseif($aboveBanner)
            <div class="ledger-banner" data-variant="error" role="alert" data-testid="marks-banner">{{ $aboveBanner }}</div>
        @elseif($returnNotice)
            <div class="ledger-banner" data-variant="info" role="status" data-testid="marks-return-reason">Sent back. {{ $returnNotice }}</div>
        @endif
    </div>

    <section class="ledger-sheet" aria-label="Marks">
        <p class="ledger-sheet__status" role="status" data-testid="marks-status-line">
            @if($badge)<span class="ledger-badge" @if($badge === 'Approved') data-variant="approved" @endif data-testid="marks-badge">{{ $badge }}</span>@endif
            <span data-status-line>{{ $statusLine }}</span>
        </p>

        @if($total === 0)
            <p style="padding:20px" data-testid="marks-empty">No learners in this class yet.</p>
        @else
        <table class="ledger-table" data-testid="marks-table">
            <thead>
                <tr><th scope="col">#</th><th scope="col">Learner</th><th scope="col">Mark out of 100</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        $words = [
                            'saved' => 'Saved', 'no_mark' => 'Saved · no mark', 'above_100' => 'Above 100',
                            'not_entered' => 'Not entered · counts as 0',
                        ][$row['state']] ?? '';
                        $meta = trim($row['kls'].($row['stream'] !== '' ? ($row['kls'] !== '' ? ' · ' : '').$row['stream'] : ''));
                        $shown = $row['value'] === '-' ? '–' : $row['value'];
                    @endphp
                    <tr data-row data-learner="{{ $row['id'] }}" data-name="{{ $row['name'] }}" data-saved="{{ $row['value'] }}" data-state="{{ $row['state'] }}" data-testid="mark-row-{{ $row['id'] }}">
                        <td class="ledger-table__num">{{ $row['number'] }}</td>
                        <td class="ledger-table__who">
                            <span class="ledger-table__name">{{ $row['name'] }}</span>
                            @if($meta !== '')<span class="ledger-table__kls">@if($row['kls'] !== '')<span data-testid="mark-kls-{{ $row['id'] }}">{{ $row['kls'] }}</span>@endif @if($row['kls'] !== '' && $row['stream'] !== '')· @endif @if($row['stream'] !== '')<span data-testid="mark-stream-{{ $row['id'] }}">{{ $row['stream'] }}</span>@endif</span>@endif
                            <span class="ledger-table__pos">{{ $row['number'] }} of {{ $total }}@if($meta !== '') · {{ $meta }}@endif</span>
                        </td>
                        <td class="ledger-table__mark">
                            @if($locked)
                                <span class="ledger-mark-locked" data-testid="mark-locked-{{ $row['id'] }}">{{ $shown === '' ? '–' : $shown }}</span>
                                <span class="ledger-save-status" data-state="locked">Locked</span>
                            @else
                                <input class="ledger-mark-field" type="text" inputmode="decimal" autocomplete="off" spellcheck="false"
                                       value="{{ $shown }}"
                                       aria-label="Mark for {{ $row['name'] }}, out of 100"
                                       aria-describedby="mark-status-{{ $row['id'] }}"
                                       aria-invalid="{{ $row['state'] === 'above_100' ? 'true' : 'false' }}"
                                       data-mark-field data-testid="mark-input-{{ $row['id'] }}">
                                <span class="ledger-save-status" id="mark-status-{{ $row['id'] }}" data-save-status data-state="{{ $row['state'] }}">{{ $words }}</span>
                                <div class="ledger-conflict" data-conflict role="group" aria-label="Choose a mark for {{ $row['name'] }}" hidden></div>
                            @endif
                        </td>
                        <td class="ledger-table__actions">
                            <button type="button" class="ledger-icon-btn" aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $row['name'] }}" data-row-menu>⋯</button>
                            <div class="ledger-menu" role="menu" hidden>
                                @unless($locked)
                                    <button type="button" role="menuitem" data-action="no-mark">No mark</button>
                                @endunless
                                <button type="button" role="menuitem" data-action="history" data-history-url="{{ route('teacher.exam.marks.learner.history', [$exam, $row['id']]) }}">See history</button>
                                @unless($locked)
                                    <button type="button" role="menuitem" data-action="clear" data-danger>Clear mark</button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <footer class="ledger-sheet__foot" data-testid="marks-footer">
            <div class="ledger-sheet__next">
                <p style="margin:0" data-next-step data-testid="marks-next-step">{{ $locked ? $lockedFooter : $nextStep }}</p>
                <p class="ledger-sheet__figures" data-figures>{{ $figures }}</p>
            </div>
            <div class="ledger-sheet__actions">
                @unless($locked)
                    <form method="POST" action="{{ route('teacher.exam.marks.submit', $exam) }}" data-submit-form>
                        @csrf
                        <button type="submit" class="ledger-btn" data-variant="primary" data-testid="marks-submit-button"
                                aria-describedby="marks-next-step-text" @disabled(! $submitOn)>Submit for approval</button>
                    </form>
                @endunless
                <button type="button" class="ledger-btn" data-ask-toshi hidden>Ask Toshi</button>
            </div>
            <span id="marks-next-step-text" hidden>{{ $locked ? $lockedFooter : $nextStep }}</span>
        </footer>
    </section>

    <dialog class="ledger-history" data-history-dialog aria-labelledby="mark-history-title">
        <h2 id="mark-history-title" data-history-title>History</h2>
        <ol data-history-list></ol>
        <button type="button" class="ledger-btn" data-history-close>Close</button>
    </dialog>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/marks-entry.js') }}?v={{ filemtime(public_path('js/marks-entry.js')) }}"></script>
<script>
    window.kaOnPageReady(function () {
        var root = document.querySelector('[data-marks-sheet]');
        if (root && window.KaMarksEntry) window.KaMarksEntry.mount(root);
    });
</script>
@endpush
