@extends($layout)

{{-- One exam set (board X2, 7 December 2026): one exam type in one term, a row per class. Every
     figure comes from App\Services\Academics\ExamSetOverview::detail(). Change dates refuses an
     overlap only with a set that shares a class (D18); Remove works only before any mark (D19). --}}
@section('content')
@php
    $setBadge = in_array($set['status'], ['Released', 'Open'], true) ? 'approved' : 'muted';
    $rowBadge = fn (string $status) => match ($status) {
        'Released', 'All approved' => 'approved',
        'No results yet' => 'muted',
        default => null,
    };
    $termName = $termLabel;
    $counts = $set['counts'];
    $statusLine = collect([
        $counts['approved'].' of '.$set['total'].' subject results approved',
        $counts['waiting'] > 0 ? $counts['waiting'].' waiting for approval' : null,
        $counts['entering'] > 0 ? $counts['entering'].' being entered' : null,
        $counts['not_started'] > 0 ? $counts['not_started'].' not started' : null,
    ])->filter()->implode(' · ');
    $dateErrors = $errors->getBag('dates');
    $openDialog = $dateErrors->any() ? 'dates' : (in_array(request('dialog'), ['dates', 'remove'], true) ? request('dialog') : null);
    $blocked = $blockers !== null && ($blockers['marks'] > 0 || $blockers['released']);
    $classCount = count($set['classes']);
@endphp
<div class="px-4 md:px-6 py-4" data-testid="exam-set-page">
    <nav class="ledger-marks__crumb" aria-label="Breadcrumb">
        @unless($isTeacher)<a href="{{ route('admin.marks') }}">Exams and marks</a> / @endunless<a href="{{ route($routes['index'], ['term' => $set['term']->id]) }}">Exam sets</a> / <span aria-current="page">{{ $set['name'] }}</span>
    </nav>
    <header class="mt-3 mb-4">
        <h1 class="ledger-marks__title flex flex-wrap items-center gap-3">{{ $set['name'] }} <span class="ledger-badge" data-variant="{{ $setBadge }}" data-testid="exam-set-status">{{ $set['status'] }}</span></h1>
        <p class="ledger-marks__context">{{ $termName }}@if($set['starts_on']) · {{ $set['dates'] }}@endif · marks out of 100</p>
    </header>

    @if(session('successmessage'))
        <div class="ledger-banner" data-variant="verified" role="status" data-testid="exam-set-flash">{{ session('successmessage') }}</div>
        @php session()->forget('successmessage'); @endphp
    @endif
    @if(session('failmessage'))
        <div class="ledger-banner" data-variant="error" role="alert" data-testid="exam-set-flash-error">{{ session('failmessage') }}</div>
        @php session()->forget('failmessage'); @endphp
    @endif

    <section class="ledger-sheet">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 md:px-5 py-3 border-b border-slate-200">
            <p class="m-0 text-sm text-slate-700" data-testid="exam-set-opening">{{ $set['opening'] }}</p>
            @if($canManage)
                <div class="flex items-center gap-2">
                    <button type="button" class="ledger-btn" data-open-dialog="dates" data-testid="exam-set-change-dates">{{ $set['starts_on'] ? 'Change dates' : 'Set dates' }}</button>
                    <details class="ledger-actions relative inline-block text-left">
                        <summary class="ledger-btn" aria-label="More actions for {{ $set['name'] }}">More <span aria-hidden="true">▾</span></summary>
                        <div class="ledger-menu" role="menu">
                            <button type="button" role="menuitem" data-open-dialog="remove" data-danger data-testid="exam-set-remove-open">Remove exam set</button>
                        </div>
                    </details>
                </div>
            @endif
        </div>

        <dl class="grid grid-cols-2 gap-4 md:flex md:flex-wrap md:gap-x-10 px-4 md:px-5 py-4 border-b border-slate-200 m-0" data-testid="exam-set-facts">
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Dates</dt><dd class="m-0 mt-1 font-semibold">{{ $set['dates'] }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Marks out of</dt><dd class="m-0 mt-1 font-semibold">100</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Counts in the term total</dt><dd class="m-0 mt-1 font-semibold">{{ $set['on_report'] ? 'Yes' : 'No' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-600">Classes</dt><dd class="m-0 mt-1 font-semibold">{{ $classCount }}</dd></div>
        </dl>

        <div class="ledger-sheet__status justify-between">
            <span data-testid="exam-set-status-line">{{ $set['started'] ? $statusLine : 'No marks yet' }}</span>
            <span>{{ $set['name'] }}</span>
        </div>

        @if($set['started'])
            <div class="hidden md:block overflow-x-auto">
                <table class="ledger-table" data-testid="exam-set-classes">
                    <thead><tr><th scope="col">Class</th><th scope="col">Class teacher</th><th scope="col">Subjects approved</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach($set['classes'] as $class)
                            <tr data-testid="exam-set-class-row">
                                <th scope="row" class="py-3 text-left font-semibold">{{ $class['name'] }}</th>
                                <td>{{ $class['teacher'] !== '' ? $class['teacher'] : 'No class teacher' }}</td>
                                <td>{{ $class['approved'] }} of {{ $class['total'] }}</td>
                                <td><span class="ledger-badge" @if($rowBadge($class['status'])) data-variant="{{ $rowBadge($class['status']) }}" @endif>{{ $class['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <ul class="md:hidden divide-y divide-slate-200 m-0 p-0 list-none" data-testid="exam-set-class-cards">
                @foreach($set['classes'] as $class)
                    <li class="px-4 py-3">
                        <p class="m-0 font-semibold">{{ $class['name'] }}</p>
                        <dl class="mt-1 grid grid-cols-[8.5rem_1fr] gap-x-3 gap-y-1 text-sm m-0">
                            <dt class="text-slate-600">Class teacher</dt><dd class="m-0">{{ $class['teacher'] !== '' ? $class['teacher'] : 'No class teacher' }}</dd>
                            <dt class="text-slate-600">Subjects approved</dt><dd class="m-0">{{ $class['approved'] }} of {{ $class['total'] }}</dd>
                            <dt class="text-slate-600">Status</dt><dd class="m-0"><span class="ledger-badge" @if($rowBadge($class['status'])) data-variant="{{ $rowBadge($class['status']) }}" @endif>{{ $class['status'] }}</span></dd>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="flex flex-col items-center text-center gap-1 px-6 py-16" data-testid="exam-set-empty">
                <h2 class="text-base font-semibold text-slate-900 m-0">No marks yet</h2>
                <p class="max-w-sm text-sm text-slate-600 m-0">{{ $set['opening'] }}</p>
            </div>
        @endif

        <footer class="ledger-sheet__foot">
            <p class="ledger-sheet__next" data-testid="exam-set-footer">
                @if($set['status'] === 'Released')
                    Every class has its results. Parents see them from the release.
                @elseif($set['started'])
                    Class teachers and the head approve marks; the school releases them from Release marks. This page shows how far each class is.
                @else
                    Nothing to do now. {{ $set['opening'] }}
                @endif
            </p>
        </footer>
    </section>

    @if($canManage)
        <dialog class="ledger-dialog" data-dialog="dates" aria-labelledby="dates-title" @if($openDialog === 'dates') data-open-on-load @endif>
            <form method="POST" action="{{ route('admin.exam-sets.dates', ['term' => $set['term']->id, 'type' => $set['type']->id]) }}" novalidate>
                @csrf
                @method('PATCH')
                <h2 id="dates-title" class="ledger-dialog__title">{{ $set['starts_on'] ? 'Change dates for' : 'Set dates for' }} {{ $set['name'] }}</h2>
                <p class="ledger-dialog__text">Teachers enter marks for this exam set between these dates. Exam sets for different classes may overlap; sets that share a class cannot.</p>
                <label class="ledger-dialog__label" for="starts_on">Start date <span aria-hidden="true">*</span></label>
                <input id="starts_on" name="starts_on" type="date" class="ds-input w-full" required value="{{ old('starts_on', $set['starts_on']?->format('Y-m-d')) }}" @if($dateErrors->has('starts_on')) aria-invalid="true" aria-describedby="starts_on-error" @endif>
                @if($dateErrors->has('starts_on'))<p id="starts_on-error" class="ledger-dialog__error" role="alert">{{ $dateErrors->first('starts_on') }}</p>@endif
                <label class="ledger-dialog__label" for="ends_on">End date <span aria-hidden="true">*</span></label>
                <input id="ends_on" name="ends_on" type="date" class="ds-input w-full" required value="{{ old('ends_on', $set['ends_on']?->format('Y-m-d')) }}" @if($dateErrors->has('ends_on')) aria-invalid="true" aria-describedby="ends_on-error" @endif>
                @if($dateErrors->has('ends_on'))<p id="ends_on-error" class="ledger-dialog__error" role="alert" data-testid="exam-set-dates-error">{{ $dateErrors->first('ends_on') }}</p>@endif
                <div class="ledger-dialog__actions">
                    <button type="button" class="ledger-btn" data-close-dialog>Cancel</button>
                    <button type="submit" class="ledger-btn" data-variant="primary">Save dates</button>
                </div>
            </form>
        </dialog>

        <dialog class="ledger-dialog" data-dialog="remove" aria-labelledby="remove-title" @if($openDialog === 'remove') data-open-on-load @endif data-testid="exam-set-remove-dialog">
            @if($blocked)
                <h2 id="remove-title" class="ledger-dialog__title">{{ $set['name'] }} can't be removed</h2>
                <p class="ledger-dialog__text">
                    @if($blockers['marks'] > 0)
                        It holds marks for {{ $blockers['marks'] }} subject {{ $blockers['marks'] === 1 ? 'result' : 'results' }}{{ $blockers['approved'] > 0 ? ', and '.$blockers['approved'].' '.($blockers['approved'] === 1 ? 'is' : 'are').' approved' : '' }}. Removing it would delete them.
                    @else
                        Its results have been released.
                    @endif
                    An exam set can be removed only before any mark is entered.
                </p>
                <div class="ledger-dialog__actions"><button type="button" class="ledger-btn" data-close-dialog>Close</button></div>
            @else
                <form method="POST" action="{{ route('admin.exam-sets.destroy', ['term' => $set['term']->id, 'type' => $set['type']->id]) }}">
                    @csrf
                    @method('DELETE')
                    <h2 id="remove-title" class="ledger-dialog__title">Remove {{ $set['name'] }}?</h2>
                    <p class="ledger-dialog__text">It has no marks yet. Teachers will no longer see it in Marks, and {{ $termName }} will have {{ max(0, $termSetCount - 1) }} exam {{ $termSetCount - 1 === 1 ? 'set' : 'sets' }}.</p>
                    <div class="ledger-dialog__actions">
                        <button type="button" class="ledger-btn" data-close-dialog>Cancel</button>
                        <button type="submit" class="ledger-btn" data-variant="danger" data-testid="exam-set-remove-confirm">Remove {{ $set['name'] }}</button>
                    </div>
                </form>
            @endif
        </dialog>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/exam-set-dialogs.js') }}?v={{ filemtime(public_path('js/exam-set-dialogs.js')) }}" defer></script>
@endpush
