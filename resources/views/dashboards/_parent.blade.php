{{-- SPDX-License-Identifier: MIT --}}
{{--
  Parent Home body (Ledger handoff section 9, board D4-PA): four KPI cards for the child's latest
  released sitting, the learner card, and notices and events. Figures come from
  App\Services\Dashboard\ParentDashboardFigures; $figures is null when they could not be loaded.
--}}
@php
    $f = $figures;
    $latest = $f['latest'] ?? null;
    $status = $loading ? 'loading' : (($f === null || $f['marksFailed']) ? 'error' : ($latest ? 'ready' : 'empty'));
    $sittingLabel = $latest['sitting'] ?? 'Mid Term';
    $learner = $f['learner'] ?? null;
@endphp
@if($status === 'error')
    <div class="ka-dash-error" role="alert" data-testid="dashboard-error">
        <strong>Couldn't load the dashboard.</strong> Check your connection. We will try again by ourselves.
    </div>
@endif
<section class="ka-kpis" aria-label="Results" data-testid="parent-kpis">
    <x-ka-kpi :label="$sittingLabel.' total'" testid="kpi-total" :status="$status"
        :value="$latest['total'] ?? null" :context="$latest ? 'of '.number_format($latest['outOf']) : null"
        :href="$links['report'] ?? null" link="Open report" />
    <x-ka-kpi label="Aggregate" testid="kpi-aggregate" :status="$status"
        :value="$latest['aggregate'] ?? null"
        :context="$latest ? $latest['subjects'].' '.($latest['subjects'] === 1 ? 'subject' : 'subjects') : null" />
    <x-ka-kpi label="Division" testid="kpi-division" :status="$status"
        :value="$latest['division'] ?? null"
        :context="$latest ? trim($latest['sitting'].', '.$latest['term'], ', ') : null"
        :state="($latest['releasedAt'] ?? null) ? 'ok' : null"
        :state-text="($latest['releasedAt'] ?? null) ? 'Released '.$latest['releasedAt']->format('j F') : null" />
    <x-ka-kpi label="Reports released" testid="kpi-reports" :status="$status"
        :value="$latest ? ($f['reportsThisTerm'] ?? 0) : null" context="this term"
        :href="$links['marks'] ?? null" link="View all" />
</section>
@if($status !== 'loading' && $learner)
    <div class="ka-dash-grid">
        <x-ka-person testid="learner-card" :person-id="$learner['id']" :name="$learner['name']" :initials="$learner['initials']"
            role="Learner" id-label="KLS number" :id-value="$learner['kls']"
            :where="trim(($learner['stream'] ?? '').($learner['classTeacher'] ? ' · class teacher '.$learner['classTeacher'] : ''), ' ·')"
            :contact="$whatsappPhone ? 'Your phone: '.$whatsappPhone : null"
            :status="$learner['active'] ? 'active' : 'archived'">
            <x-slot:actions>
                <a class="ds-btn ds-btn-outline ds-btn-sm" href="{{ $links['report'] }}">Open report</a>
            </x-slot:actions>
        </x-ka-person>
        <section class="ka-attention" aria-labelledby="notices-title" data-testid="notices">
            <h3 id="notices-title">Notices and events</h3>
            @if($f['notices'] === [])
                <p class="ka-attention__none">No notices yet.</p>
            @else
                <ul>
                    @foreach($f['notices'] as $row)
                        <li data-testid="notice-item">
                            <div>
                                <p class="ka-attention__title"><span class="ka-attention__word">{{ $row['kind'] }}.</span> {{ $row['title'] }}</p>
                                <p class="ka-attention__detail">{{ $row['date']->format('j F Y') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endif
