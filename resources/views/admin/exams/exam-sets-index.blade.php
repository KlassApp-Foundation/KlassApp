@extends($layout)

{{-- Exam sets list (board X1, 7 December 2026). One row per exam set: one exam type in the chosen
     term. Every figure comes from App\Services\Academics\ExamSetOverview. --}}
@section('content')
@php
    $badge = fn (string $status) => match ($status) {
        'Released', 'Open' => 'approved',
        default => 'muted',
    };
@endphp
<div class="px-4 md:px-6 py-4" data-testid="exam-sets-index">
    <nav class="ledger-marks__crumb" aria-label="Breadcrumb">
        @unless($isTeacher)<a href="{{ route('admin.marks') }}">Exams and marks</a> / @endunless<span aria-current="page">Exam sets</span>
    </nav>
    <header class="mt-3 mb-4">
        <h1 class="ledger-marks__title">Exam sets</h1>
        <p class="ledger-marks__context">{{ $term ? trim($term->name.' '.($term->academicYear->name ?? '')) : 'No term yet' }} · {{ $school->name }}</p>
    </header>

    @if(session('successmessage'))
        <div class="ledger-banner" data-variant="verified" role="status" data-testid="exam-sets-flash">{{ session('successmessage') }}</div>
        @php session()->forget('successmessage'); @endphp
    @endif

    <section class="ledger-sheet" aria-labelledby="exam-sets-summary">
        <form method="GET" action="{{ route($routes['index']) }}" class="flex flex-wrap items-end justify-between gap-3 px-4 md:px-5 py-4 border-b border-slate-200">
            <label class="flex flex-col gap-1 text-sm font-semibold text-slate-800 w-full md:w-64">
                Term
                <select name="term" class="ds-input" onchange="this.form.submit()" data-testid="exam-sets-term">
                    @foreach($terms as $option)
                        <option value="{{ $option->id }}" @selected($term && $option->id === $term->id)>{{ trim($option->name.' '.($option->academicYear->name ?? '')) }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="ledger-btn">Show</button></noscript>
            @if($term)
                <a href="{{ route($routes['create'], ['term' => $term->id]) }}" class="ledger-btn" data-variant="primary" data-testid="exam-sets-add">Add exam set</a>
            @endif
        </form>

        <div class="ledger-sheet__status justify-between" id="exam-sets-summary">
            <span data-testid="exam-sets-summary">{{ $summary }}</span>
            @if($term)<span>{{ trim($term->name.' '.($term->academicYear->name ?? '')) }}</span>@endif
        </div>

        @if($sets === [])
            <div class="flex flex-col items-center text-center gap-2 px-6 py-16" data-testid="exam-sets-empty">
                <h2 class="text-base font-semibold text-slate-900">No exam sets for {{ $term ? trim($term->name.' '.($term->academicYear->name ?? '')) : 'this term' }} yet</h2>
                <p class="max-w-sm text-sm text-slate-600">Add the sittings this term will have, for example a mid-term and an end-of-term exam. Teachers enter marks into an exam set.</p>
                @if($term)
                    <a href="{{ route($routes['create'], ['term' => $term->id]) }}" class="ledger-btn mt-2" data-variant="primary">Add exam set</a>
                @endif
            </div>
        @else
            {{-- From 1280px: a table, with Dates and Status on one line. Narrower (phones, tablets, 1024
                 with the sidebar open): one card per set, because the six columns do not fit on one line.
                 No overflow wrapper: it would clip the Actions menu. --}}
            <div class="hidden xl:block">
                <table class="ledger-table" data-testid="exam-sets-table">
                    <thead>
                        <tr><th scope="col">Exam set</th><th scope="col">Dates</th><th scope="col">Marks out of</th><th scope="col">Results</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach($sets as $set)
                            <tr data-testid="exam-set-row">
                                <th scope="row" class="py-4 text-left"><a class="ledger-table__name" href="{{ route($routes['show'], ['term' => $set['term']->id, 'type' => $set['type']->id]) }}">{{ $set['name'] }}</a></th>
                                <td class="whitespace-nowrap">{{ $set['dates'] }}</td>
                                <td>100</td>
                                <td>{{ $set['results'] }}</td>
                                <td class="whitespace-nowrap"><span class="ledger-badge" data-variant="{{ $badge($set['status']) }}">{{ $set['status'] }}</span></td>
                                <td>@include('admin.exams.partials.exam-set-actions', ['set' => $set])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <ul class="xl:hidden divide-y divide-slate-200" data-testid="exam-sets-cards">
                @foreach($sets as $set)
                    <li class="px-4 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <a class="ledger-table__name" href="{{ route($routes['show'], ['term' => $set['term']->id, 'type' => $set['type']->id]) }}">{{ $set['name'] }}</a>
                            @include('admin.exams.partials.exam-set-actions', ['set' => $set])
                        </div>
                        <dl class="mt-2 grid grid-cols-[7rem_1fr] gap-x-3 gap-y-1 text-sm">
                            <dt class="text-slate-600">Dates</dt><dd>{{ $set['dates'] }}</dd>
                            <dt class="text-slate-600">Marks out of</dt><dd>100</dd>
                            <dt class="text-slate-600">Results</dt><dd>{{ $set['results'] }}</dd>
                            <dt class="text-slate-600">Status</dt><dd><span class="ledger-badge" data-variant="{{ $badge($set['status']) }}">{{ $set['status'] }}</span></dd>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif

        <footer class="ledger-sheet__foot">
            <p class="ledger-sheet__next" data-testid="exam-sets-footer">{{ $footer }}</p>
        </footer>
    </section>
</div>
@endsection
