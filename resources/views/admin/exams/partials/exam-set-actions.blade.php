{{-- The Actions menu of one exam set row (board X1). Change dates and Remove open their dialog on the set's page. --}}
@php $setUrl = route($routes['show'], ['term' => $set['term']->id, 'type' => $set['type']->id]); @endphp
<details class="ledger-actions relative inline-block text-left" data-testid="exam-set-actions">
    <summary class="ledger-btn" aria-label="Actions for {{ $set['name'] }}">Actions <span aria-hidden="true">▾</span></summary>
    <div class="ledger-menu" role="menu">
        <a role="menuitem" href="{{ $setUrl }}">Open</a>
        @unless($isTeacher)
            <a role="menuitem" href="{{ $setUrl }}?dialog=dates">Change dates</a>
            <a role="menuitem" href="{{ $setUrl }}?dialog=remove" data-danger>Remove</a>
        @endunless
    </div>
</details>
