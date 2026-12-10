{{-- SPDX-License-Identifier: MIT --}}
{{-- Marks releases: the list, newest first. --}}
@extends($layout)

@section('content')
@include('partials.ka-screen')
<div class="ka-release" data-testid="marks-releases">
    <header class="ka-rel-list-head">
        <div class="ka-release-head">
            <h1 class="ka-h1">Report cards</h1>
            <p class="ka-sub">Every release of a class's report cards, newest first.</p>
        </div>
        <a class="ds-btn ds-btn-primary" style="min-height:44px" href="{{ route($area.'.marks.releases.create') }}" data-testid="release-marks-new">Release report cards</a>
    </header>
    <section class="ka-card ka-release-card">
        @if($list->isEmpty())
            <div class="ka-empty" data-testid="releases-empty"><h2 class="ka-h2">No releases yet</h2><p class="ka-sub" style="margin:0">When you release a sitting, it is listed here.</p></div>
        @else
            <div class="ka-sheet-table ka-release-table">
            <table class="ka-table">
                <thead><tr><th scope="col">Exam</th><th scope="col">Class</th><th scope="col">Status</th><th scope="col">WhatsApp</th><th scope="col">Reason</th><th scope="col"><span class="sr-only">Open</span></th></tr></thead>
                <tbody>
                @foreach($list as $r)
                    <tr>
                        <td>{{ $r->exam?->examType?->name ?? 'Exam' }}{{ $r->exam?->academicTerm?->name ? ' · '.$r->exam->academicTerm->name : '' }}</td>
                        <td>{{ $r->scope === 'school' ? 'All classes' : trim(($r->standardLink?->section?->name ?? '').' '.($r->standardLink?->stream ?? '')) }}</td>
                        <td>{{ ucfirst($r->status) }}</td>
                        <td>@if($r->whatsapp_send){{ (int) ($r->result['sent'] ?? 0) }} delivered @if((int) ($r->result['failed'] ?? 0) > 0) · {{ (int) $r->result['failed'] }} failed @endif @else Off @endif</td>
                        <td>@if(filled($r->release_reason))<span data-testid="release-history-reason">{{ $r->release_reason }}</span>@else – @endif</td>
                        <td><a href="{{ route($area.'.marks.releases.show', $r->id) }}" style="min-height:44px;display:inline-flex;align-items:center">View</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div class="ka-phone-cards" data-testid="release-history-cards">
                @foreach($list as $r)
                    <article class="ka-queue-card">
                        <div style="font-weight:700">{{ $r->exam?->examType?->name ?? 'Exam' }}{{ $r->exam?->academicTerm?->name ? ' · '.$r->exam->academicTerm->name : '' }}</div>
                        <div style="font-size:.82rem;color:#475569">{{ $r->scope === 'school' ? 'All classes' : trim(($r->standardLink?->section?->name ?? '').' '.($r->standardLink?->stream ?? '')) }} · {{ ucfirst($r->status) }}</div>
                        @if($r->status === \App\Models\MarksRelease::STATUS_RELEASED && $r->released_at)
                            @include('partials.ka-released-lock', ['lock' => [
                                'at' => $r->released_at,
                                'timezone' => $r->timezone ?: 'Africa/Kampala',
                                'name' => $releaserNames[(int) $r->created_by] ?? 'Unknown',
                            ]])
                        @endif
                        @if(filled($r->release_reason))
                            <div data-testid="release-history-reason">{{ $r->release_reason }}</div>
                        @endif
                        <a class="ds-btn ds-btn-outline" style="min-height:44px" href="{{ route($area.'.marks.releases.show', $r->id) }}">View</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
