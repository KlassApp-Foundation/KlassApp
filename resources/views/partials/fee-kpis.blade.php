{{-- SPDX-License-Identifier: MIT --}}
{{--
  The fee balance strip on the admin and bursar payments pages (FeePositionService::kpis()):
  collected this term, outstanding, learners in arrears with the change since term start, collection rate.
--}}
@php
    $direction = $kpis['arrears_direction'] ?? null;
    $change = abs((int) ($kpis['arrears_delta_label'] ?? 0));
    [$arrearsState, $arrearsText] = match ($direction) {
        'down' => ['ok', $change.' fewer than at term start'],
        'up' => ['warn', $change.' more than at term start'],
        'flat' => ['neutral', 'Same as at term start'],
        default => [null, null],
    };
@endphp
<div class="ka-kpis" data-testid="{{ $testid }}" style="margin-bottom:20px">
    <x-ka-kpi label="Collected this term" :value="$kpis['collected_label']" context="in recorded payments" />
    <x-ka-kpi label="Outstanding" :value="$kpis['outstanding_label']" context="still to collect" />
    <x-ka-kpi label="Learners in arrears" :value="$kpis['arrears_label']" context="owe fees" :state="$arrearsState" :state-text="$arrearsText" />
    <x-ka-kpi label="Collection rate" :value="$kpis['rate_label']" context="of fees due" />
</div>
