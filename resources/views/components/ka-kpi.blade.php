{{-- SPDX-License-Identifier: MIT --}}
{{--
  KPI card (Ledger handoff, section 10): label, value, context, optional state, optional link.
  The one KPI card in the app; it replaces ds-kpi-card and dv2-kpi (AGENTS rule 51).

  <x-ka-kpi label="Learners" :value="1215" context="in 21 streams, Term 2 2026"
            :href="route('admin.students.index')" link="View students" />
  <x-ka-kpi label="Waiting for approval" :value="1" context="Science, Primary Four · A"
            state="warn" state-text="Waiting since 1 December" href="..." link="Open" />

  status: ready (default) | loading | empty | error. A null value shows a dash with aria-label "No figure".
  state:  ok | warn | err | info | neutral, always an icon plus words, never colour alone.
--}}
@props([
    'label' => '',
    'value' => null,
    'context' => null,
    'state' => null,
    'stateText' => null,
    'href' => null,
    'link' => null,
    'status' => 'ready',
    'emptyText' => 'Nothing yet this term. Figures appear after the first results.',
    'testid' => null,
])
@php
    $icons = [
        'ok' => '<path d="M20 6 9 17l-5-5"/>',
        'warn' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'err' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'neutral' => '<path d="M5 12h14"/>',
    ];
    $shown = is_numeric($value) ? number_format((float) $value) : $value;
@endphp
<article {{ $attributes->class(['ka-kpi', 'is-'.$status]) }} @if($testid) data-testid="{{ $testid }}" @endif @if($status === 'loading') aria-busy="true" @endif>
    <h3 class="ka-kpi__label">{{ $label }}</h3>
    @if($status === 'loading')
        <div class="ka-skel ka-skel--value"></div>
        <div class="ka-skel ka-skel--line"></div>
        <div class="ka-skel ka-skel--line ka-skel--short"></div>
    @elseif($status === 'empty' || $status === 'error' || $value === null || $value === '')
        <p class="ka-kpi__value" aria-label="No figure">–</p>
        @if($status === 'error')
            <p class="ka-kpi__state is-err"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons['err'] !!}</svg>Couldn't load this figure.</p>
            <a class="ds-btn ds-btn-outline ds-btn-sm ka-kpi__retry" href="{{ request()->fullUrlWithoutQuery(['state']) }}">Try again</a>
        @else
            <p class="ka-kpi__context">{{ $status === 'empty' ? $emptyText : ($context ?? $emptyText) }}</p>
        @endif
    @else
        <p class="ka-kpi__value">{{ $shown }}</p>
        @if(filled($context))<p class="ka-kpi__context">{{ $context }}</p>@endif
        @if($state && filled($stateText))
            <p class="ka-kpi__state is-{{ $state }}"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$state] ?? $icons['neutral'] !!}</svg>{{ $stateText }}</p>
        @endif
        @if($href && $link)
            <a class="ka-kpi__link" href="{{ $href }}">{{ $link }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        @endif
    @endif
</article>
