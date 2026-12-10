{{-- SPDX-License-Identifier: MIT --}}
{{--
    Phone-drawer head tools (Ledger shell, screens/admin-shell Shell-Phone `dnew` block):
    school name + term stacked, a search field that opens the command palette, and the
    Ledger Year select. Rendered only inside #res_sidebar; only for ledger-shell layouts.

    Params:
      showYear  show the academic-year select (admin + head teacher; teachers have none)
--}}
@php
    $ledger = trim($__env->yieldContent('shell-class')) === 'ledger-shell';
    $dtUser = Auth::user();
    $dtSchool = $dtUser ? $dtUser->school : null;
    $dtTerm = \App\Support\SchoolHeaderLine::term($dtSchool?->id);
    $dtTitle = ucwords((string) ($dtSchool->name ?? ''));
    $showYear = $showYear ?? false;
    if ($showYear) {
        $dtYears = \App\Models\AcademicYear::query()
            ->where('school_id', $dtSchool?->id)
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
        $dtCurrentId = \App\Helpers\SiteHelper::getAcademicYear($dtSchool?->id)?->id;
    }
@endphp
@if($ledger && $dtUser)
<div class="ledger-drawer-tools" data-testid="ledger-drawer-tools">
    <div class="ledger-drawer-school">
        <b>{{ $dtTitle }}</b>
        @if($dtTerm !== '')<small>{{ $dtTerm }}</small>@endif
    </div>
    <button type="button" class="ledger-drawer-search"
            aria-label="Open the command palette"
            onclick="(function () {
                var mac = /Mac|iPhone|iPad/.test(navigator.platform || '');
                window.dispatchEvent(new KeyboardEvent('keydown', {
                    key: 'k', code: 'KeyK', bubbles: true, cancelable: true,
                    metaKey: mac, ctrlKey: ! mac
                }));
            })()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <span>Search</span>
    </button>
    @if($showYear)
        <label class="ledger-drawer-year" data-testid="drawer-academic-year">
            <span class="dashboard-ay-label">Year</span>
            <select id="academic_year_drawer" class="ds-input dashboard-ay-select" data-testid="drawer-academic-year-select" aria-label="Academic year">
                @foreach($dtYears as $year)
                    <option value="{{ $year->id }}" @selected((int) $year->id === (int) $dtCurrentId)>{{ $year->name }}@if((int) $year->status === 1 && ! str_contains((string) $year->name, 'current')) (current)@endif</option>
                @endforeach
            </select>
        </label>
    @endif
</div>
@endif
