@extends('layouts.teacher.layout')

{{-- Nursery assessments: one rating per learning domain, not a mark out of 100. The Ledger marks entry sheet
     (teacher/marks/enter) is for numeric marks; this screen keeps its own form until it gets a design. --}}
@section('content')
@include('partials.ka-screen')
<div class="container-fluid w-full py-3 lg:mx-2">
<main class="ka-main">
    @include('partials.message')
    @if($errors->any())
        <div class="ka-alert ka-alert-error" role="alert" data-testid="marks-submit-error">{{ $errors->first() }}</div>
    @endif

    <h1 class="ka-h1">{{ trim(($exam->section->name ?? $exam->standard->name ?? '').' '.($exam->subject?->name ?? '')) ?: 'Enter assessments' }}</h1>
    <p class="ka-sub">{{ $exam->standard->name ?? 'Nursery' }} · {{ $exam->academicTerm->name ?? '' }}</p>

    @if(!empty($submissionState))
        <p class="mb-4 text-sm font-medium text-gray-800" data-testid="marks-entry-state">{{ $submissionState }}</p>
    @endif

    @if(!empty($returnNotice))
        <div role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-950" data-testid="marks-return-reason">
            <strong>Returned.</strong> {{ $returnNotice }}
        </div>
    @endif

    @if(($savedMarkCount ?? 0) > 0)
        <div role="status" class="mb-4 rounded-lg border border-blue-300 bg-blue-50 p-4 text-blue-900" data-testid="saved-marks-note">
            <strong>{{ $savedMarkCount }}</strong> {{ \Illuminate\Support\Str::plural('mark', $savedMarkCount) }} already saved.
            <a href="{{ route('teacher.exam.marks.view', $exam) }}" class="font-semibold underline">View them</a>
        </div>
    @endif

    @php
        $life = 'saved';
        $stateText = strtolower((string) ($submissionState ?? ''));
        if (str_contains($stateText, 'approv')) { $life = 'approved'; }
        elseif (str_contains($stateText, 'submit') || str_contains($stateText, 'return')) { $life = 'submitted'; }
    @endphp
    @include('partials.ka-lifecycle', ['current' => $life])

    <div class="flex flex-wrap gap-2.5 mb-4">
        <button type="submit" form="marks-save-form" class="ds-btn ds-btn-outline" data-testid="marks-save-draft">Save Assessments</button>
    </div>

    <form id="marks-save-form" action="{{ route('teacher.exam.marks.save', $exam) }}" method="POST">
        @csrf
        <div class="bg-white shadow-sm rounded-xl border border-gray-200">
            <div class="px-6 py-5 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Nursery Domain Assessments</h2>
                <p>{{ $total }} students</p>
            </div>
            @if($allStudents->isEmpty())
                <div class="ka-empty" data-testid="marks-empty"><h2 class="ka-h2">No learners in this class yet.</h2></div>
            @else
            <div class="p-6 text-sm overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr class="text-left uppercase font-semibold text-gray-700">
                            <th class="py-3 px-2">Student</th>
                            @if($showStreamColumn ?? false)
                                <th class="py-3 px-2">Stream</th>
                            @endif
                            @foreach($domains as $domain)
                                <th class="py-3 px-2">{{ $domain }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($allStudents as $student)
                        <tr>
                            <td class="py-3 px-2 text-gray-900 whitespace-nowrap">
                                <span>{{ $student->userprofile->firstname }}</span>
                                <span>{{ $student->userprofile->lastname }}</span>
                            </td>
                            @if($showStreamColumn ?? false)
                                <td class="py-3 px-2" data-testid="mark-stream-{{ $student->id }}">{{ $student->stream_label }}</td>
                            @endif
                            @foreach($domains as $domain)
                                @php $currentRating = $existingAssessments->get($student->id)?->get($domain)?->rating; @endphp
                                <td class="py-3 px-2">
                                    <select name="assessments[{{ $student->id }}][{{ $domain }}]" class="tw-form-control w-44 text-sm">
                                        <option value="">-- Select --</option>
                                        @foreach($ratings as $rating)
                                            <option value="{{ $rating }}" {{ $currentRating === $rating ? 'selected' : '' }}>{{ $rating }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @if($correctionReasonRequired ?? false)
                <div class="mx-6 mb-6 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3">
                    <label for="correction_reason" class="block text-sm font-medium mb-1" style="color:#92400E;">
                        Reason for correcting submitted marks <span class="text-red-500">*</span>
                    </label>
                    <textarea id="correction_reason" name="correction_reason" rows="3" minlength="10" maxlength="500" required class="tw-form-control w-full"
                              placeholder="e.g. Marks were entered against the wrong column.">{{ old('correction_reason') }}</textarea>
                    <p class="mt-1 text-xs" style="color:#92400E;">Recorded in the marks audit log and sent to your school admin.</p>
                </div>
            @endif
        </div>
    </form>
</main>
</div>
@endsection
