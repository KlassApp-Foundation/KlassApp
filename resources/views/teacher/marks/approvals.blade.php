{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.teacher.layout')

{{-- Subjects waiting for the class teacher. Each row opens the review (teacher/marks/review), where
     the marks are checked and approved or sent back with a note. --}}
@section('content')
<div class="ledger-marks" data-testid="teacher-approvals">
    <header class="ledger-marks__head">
        <div>
            <h1 class="ledger-marks__title">Review marks</h1>
            <p class="ledger-marks__context">Marks submitted for the class you head. Open a subject to approve it or send it back with a note.</p>
        </div>
    </header>

    @if(session('successmessage'))
        <div class="ledger-banner" data-variant="info" role="status" data-testid="teacher-approvals-message">{{ session('successmessage') }}</div>
    @endif

    <section class="ledger-sheet" aria-label="Subjects to review">
        <p class="ledger-sheet__status" role="status" data-testid="teacher-approvals-count">
            @if($pendingCount > 0)<span class="ledger-badge">Waiting for you</span>@endif
            <span>{{ $pendingCount }} {{ $pendingCount === 1 ? 'subject is' : 'subjects are' }} waiting for your review</span>
        </p>

        @if($submissions->isEmpty())
            <div style="padding:20px" data-testid="teacher-approvals-empty">
                <p style="margin:0;font-weight:600">Nothing to review</p>
                <p class="ledger-sheet__figures">When a teacher submits marks for your class, they appear here.</p>
            </div>
        @else
            <table class="ledger-table" data-review>
                <thead>
                    <tr><th scope="col">#</th><th scope="col">Subject</th><th scope="col">Submitted</th><th scope="col"><span class="sr-only">Open</span></th></tr>
                </thead>
                <tbody>
                    @foreach($submissions as $submission)
                        @php
                            $subjectName = \App\Support\DisplayName::proper((string) ($submission->subject?->name ?? 'Subject'));
                            $classLabel = $submission->class?->name ?? 'Class';
                            $who = \App\Support\DisplayName::proper((string) ($submission->teacher?->name ?? ''));
                            $when = optional($submission->submitted_at)->timezone(config('app.timezone'))->format('j F \a\t H:i');
                        @endphp
                        <tr data-testid="teacher-approval-row-{{ $submission->id }}">
                            <td class="ledger-table__num">{{ $submissions->firstItem() + $loop->index }}</td>
                            <td class="ledger-table__who">
                                <span class="ledger-table__name">{{ $subjectName }} · {{ $classLabel }}</span>
                                <span class="ledger-table__kls">{{ $submission->exam?->examType?->name ?? 'Exam' }} · {{ $submission->exam?->academicTerm?->name ?? 'Term' }}</span>
                                <span class="ledger-table__pos">{{ $submission->exam?->examType?->name ?? 'Exam' }}@if($who !== '') · {{ $who }}@endif</span>
                            </td>
                            <td class="ledger-table__mark" style="white-space:normal">{{ $who !== '' ? $who : '—' }}@if($when)<span class="ledger-table__kls">{{ $when }}</span>@endif</td>
                            <td class="ledger-table__grade" style="text-align:right">
                                <a class="ledger-btn" href="{{ route('teacher.marks.approvals.show', $submission->exam_id) }}" data-testid="review-{{ $submission->id }}">Review<span class="sr-only"> {{ $subjectName }} · {{ $classLabel }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if($submissions->hasPages())
        <div style="margin-top:12px">{{ $submissions->links() }}</div>
    @endif
</div>
@endsection
