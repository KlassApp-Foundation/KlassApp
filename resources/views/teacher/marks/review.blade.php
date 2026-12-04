@extends('layouts.teacher.layout')

{{-- Review one submitted subject (Ledger handoff, section 5): the saved marks read-only with grades,
     then Approve, or Send back with a required note. Approve and send back post to
     ExamMarksSubmissionController, shared with the admin review. The note needs 10 characters
     (MarksSubmissionService::reason); Send back stays disabled until it has them. --}}
@section('content')
@php
    $total = $count['learners'];
    $noteError = $errors->first('return_reason') ?: $errors->first('rejection_reason');
    $noteOpen = $reviewable && $noteError !== '';
@endphp
<div class="ledger-marks" data-review-sheet data-testid="marks-review">
    <header class="ledger-marks__head">
        <div>
            <p class="ledger-marks__crumb"><a href="{{ route('teacher.marks.approvals') }}">Review marks</a> / {{ $subject }} · {{ $classLabel }}</p>
            <h1 class="ledger-marks__title">{{ $subject }}<span class="ledger-marks__class">{{ $classLabel }}</span></h1>
            <p class="ledger-marks__context" data-testid="review-context">{{ $context }}</p>
        </div>
    </header>

    <div data-banner-slot>
        @if($noteError !== '')
            <div class="ledger-banner" data-variant="error" role="alert" data-testid="review-error">{{ $noteError }}</div>
        @elseif($approved)
            <div class="ledger-banner" data-variant="verified" role="status" data-testid="review-approved">{{ $approvedBanner }}</div>
        @elseif(! $reviewable)
            <div class="ledger-banner" data-variant="info" role="status" data-testid="review-not-waiting">These marks are not waiting for review.</div>
        @endif
    </div>

    <section class="ledger-sheet" aria-label="Marks to review">
        <p class="ledger-sheet__status" role="status" data-testid="review-status-line">
            @if($approved)
                <span class="ledger-badge" data-variant="approved" data-testid="review-badge">Approved</span>
            @elseif($reviewable)
                <span class="ledger-badge" data-testid="review-badge">Waiting for you</span>
            @endif
            <span>{{ $statusLine }}</span>
        </p>

        @if($total === 0)
            <p style="padding:20px" data-testid="review-empty">No learners in this class yet.</p>
        @else
        <table class="ledger-table" data-review data-testid="review-table">
            <thead>
                <tr><th scope="col">#</th><th scope="col">Learner</th><th scope="col">{{ $subject }}</th><th scope="col">Grade</th></tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr data-testid="review-row-{{ $row['id'] }}">
                        <td class="ledger-table__num">{{ $row['number'] }}</td>
                        <td class="ledger-table__who">
                            <span class="ledger-table__name">{{ $row['name'] }}</span>
                            @if($row['kls'] !== '')<span class="ledger-table__kls">{{ $row['kls'] }}</span>@endif
                            <span class="ledger-table__pos">{{ $row['number'] }} of {{ $total }}@if($row['kls'] !== '') · {{ $row['kls'] }}@endif</span>
                        </td>
                        <td class="ledger-table__mark">
                            <span class="ledger-mark-locked" aria-label="{{ $row['name'] }}: {{ $row['state'] === 'no_mark' ? 'no mark' : ($row['shown'] === '–' ? 'not entered' : $row['shown']) }}" data-testid="review-mark-{{ $row['id'] }}">{{ $row['shown'] }}</span>
                        </td>
                        <td class="ledger-table__grade" data-testid="review-grade-{{ $row['id'] }}">{{ $row['grade'] !== '' ? $row['grade'] : '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        @if($reviewable)
            <form method="POST" action="{{ route('teacher.marks.approvals.reject', $exam) }}" id="send-back-form-{{ $exam->id }}" class="ledger-note" data-send-back-form data-testid="send-back-form" @unless($noteOpen) hidden @endunless>
                @csrf
                <input type="hidden" name="class_id" value="{{ $exam->section_id }}">
                <input type="hidden" name="subject_id" value="{{ $exam->subject_id }}">
                <label for="send-back-note">Note for {{ $teacherName }}</label>
                <textarea id="send-back-note" name="return_reason" maxlength="500" required minlength="10"
                          aria-describedby="send-back-help" @if($noteError !== '') aria-invalid="true" @endif
                          data-send-back-note data-testid="send-back-note">{{ old('return_reason') }}</textarea>
                <p class="ledger-note__help" id="send-back-help">{{ $teacherName }} sees this note on the marks sheet. At least 10 characters.</p>
            </form>
        @endif

        <footer class="ledger-sheet__foot" data-testid="review-footer">
            <div class="ledger-sheet__next">
                @if($approved)
                    <p style="margin:0" data-testid="review-next-step">{{ $approvedFooter }}</p>
                @elseif($reviewable)
                    <p style="margin:0" data-testid="review-next-step" data-review-step="to-review" @if($noteOpen) hidden @endif>Check the marks, then approve them or send them back with a note.</p>
                    <p style="margin:0" data-review-step="send-back" @unless($noteOpen) hidden @endunless>The marks go back to {{ $teacherName }} with your note. Nothing is approved.</p>
                @endif
                <p class="ledger-sheet__figures">{{ $figures }}</p>
            </div>
            <div class="ledger-sheet__actions">
                @if($approved)
                    <a class="ledger-btn" data-variant="primary" href="{{ route('teacher.reports.cards.index') }}" data-testid="review-report-cards">Go to report cards</a>
                @elseif($reviewable)
                        <button type="button" class="ledger-btn" data-send-back-open data-testid="send-back-open" @if($noteOpen) hidden @endif>Send back</button>
                        <form method="POST" action="{{ route('teacher.marks.approvals.approve', $exam) }}" data-approve-form @if($noteOpen) hidden @endif>
                            @csrf
                            <input type="hidden" name="class_id" value="{{ $exam->section_id }}">
                            <input type="hidden" name="subject_id" value="{{ $exam->subject_id }}">
                            <button type="submit" class="ledger-btn" data-variant="primary" data-testid="approve-button">Approve</button>
                        </form>
                    <button type="button" class="ledger-btn" data-send-back-cancel data-testid="send-back-cancel" @unless($noteOpen) hidden @endunless>Cancel</button>
                    <button type="submit" form="send-back-form-{{ $exam->id }}" class="ledger-btn" data-variant="primary" data-send-back-submit data-testid="send-back-submit"
                            @unless($noteOpen) hidden @endunless @if(mb_strlen(trim((string) old('return_reason'))) < 10) disabled @endif>Send back to {{ $teacherName }}</button>
                @endif
            </div>
        </footer>
    </section>
</div>
@endsection

@push('scripts')
<script>
    window.kaOnPageReady(function () {
        var root = document.querySelector('[data-review-sheet]');
        if (!root) return;
        var form = root.querySelector('[data-send-back-form]');
        if (!form) return;
        var note = form.querySelector('[data-send-back-note]');
        var open = root.querySelector('[data-send-back-open]');
        var approve = root.querySelector('[data-approve-form]');
        var cancel = root.querySelector('[data-send-back-cancel]');
        var submit = root.querySelector('[data-send-back-submit]');
        var steps = root.querySelectorAll('[data-review-step]');

        function sendBackMode(on) {
            form.hidden = !on;
            open.hidden = on;
            approve.hidden = on;
            cancel.hidden = !on;
            submit.hidden = !on;
            steps.forEach(function (p) { p.hidden = (p.getAttribute('data-review-step') === 'send-back') !== on; });
        }
        function ready() { submit.disabled = note.value.trim().length < 10; }

        open.addEventListener('click', function () {
            sendBackMode(true); ready();
            // The sticky footer would cover the note: bring it to the middle of the screen, then focus it.
            note.focus({ preventScroll: true });
            form.scrollIntoView({ block: 'center' });
        });
        cancel.addEventListener('click', function () { sendBackMode(false); open.focus(); });
        note.addEventListener('input', ready);
        note.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); cancel.click(); } });
    });
</script>
@endpush
