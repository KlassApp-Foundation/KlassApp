{{-- SPDX-License-Identifier: MIT --}}
{{-- One released sitting's marks on the parent and learner Marks page: its division and aggregate, the table
     (wide screens) and the subject rows (phones). Used for the latest sitting and for each earlier one. --}}
@php
    $primary = $primary ?? false;
    $shown = fn (array $subject) => $subject['display'] ?? \App\Services\Results\ResultsPolicy::printWhole((float) ($subject['score'] ?? 0));
@endphp
{{-- Division and aggregate are this sitting's own, from its released marks. --}}
<p{!! $primary ? ' data-testid="family-division"' : '' !!}>Division {{ $group['division'] ?? '—' }}</p>
@if(($group['aggregate'] ?? null) !== null)
    <p{!! $primary ? ' data-testid="family-aggregate"' : '' !!}>Aggregate {{ \App\Services\Results\ResultsPolicy::printWhole((float) $group['aggregate']) }}</p>
@endif
<div class="ka-sheet-table">
    <table>
        <thead>
            <tr><th>Subject</th><th>Mark / 100</th></tr>
        </thead>
        <tbody>
            @foreach($group['subjects'] as $subject)
                <tr>
                    <th scope="row">{{ $subject['name'] }}</th>
                    <td>{{ $shown($subject) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="ka-phone-cards"{!! $primary ? ' data-testid="parent-marks-phone"' : '' !!}>
    @if($primary && ($kls ?? '') !== '')
        <p data-testid="parent-marks-phone-kls">{{ $kls }}</p>
    @endif
    @foreach($group['subjects'] as $subject)
        <div class="ka-mark-row"><span>{{ $subject['name'] }}</span><strong>{{ $shown($subject) }}</strong></div>
    @endforeach
</div>
