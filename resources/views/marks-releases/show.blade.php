{{-- SPDX-License-Identifier: MIT --}}
{{-- One release of a class's report cards (R7 states 3, 5, 6 and 7): what happened, to whom, and what can still be done. --}}
@extends($layout)

@section('content')
@include('partials.ka-screen')
@php
    $tz = $release->timezone ?: 'Africa/Kampala';
    $at = fn ($t) => $t ? $t->copy()->setTimezone($tz) : null;
    $longWhen = fn ($t) => $t ? $at($t)->format('H:i \o\n l j F') : '';
    $className = $release->scope === 'school'
        ? 'All classes'
        : trim(($release->standardLink?->section?->name ?? '').' '.($release->standardLink?->stream ? '· '.$release->standardLink->stream : ''));
    $examName = $release->exam?->examType?->name ?? 'Exam';
    $termName = $release->exam?->academicTerm?->name;
    $result = is_array($release->result) ? $release->result : [];
    $whatsapp = (bool) $release->whatsapp_send;
    $sent = (int) ($result['sent'] ?? 0);
    $queued = (int) ($result['queued'] ?? 0);
    $failed = (int) ($result['failed'] ?? 0);
    $skipped = (int) ($result['skipped'] ?? 0);
    $reached = $sent + $queued + $failed;
    // A release that was not meant to message anyone, and messaged no one, says nothing about messages.
    $showMessages = $whatsapp || $reached > 0;
    $messages = $showMessages ? array_values($result['messages'] ?? []) : [];
    $failedRows = array_values(array_filter($messages, fn ($m) => ($m['status'] ?? '') === 'failed'));
    $status = $release->status;
    $isPilot = is_array($release->pilot_recipients);
    $phone = fn ($m) => ($m['to'] ?? '') !== '' ? $m['to'] : '—';
    $whatsappPill = fn ($m) => match ($m['status'] ?? '') {
        'sent' => ['Delivered', 'ka-pill-green'],
        'queued' => ['Sending…', 'ka-pill-blue'],
        'retrying' => ['Trying again', 'ka-pill-amber'],
        'failed' => ['Failed', 'ka-pill-red'],
        default => ['Not sent', 'ka-pill-muted'],
    };
@endphp
<div class="ka-release" data-testid="marks-release-show">
    @if(!empty($canReopen))
        <input type="checkbox" id="ka-release-reopen" class="ka-sr ka-release-open" aria-label="Toggle reopen-marks dialog" @checked(!empty($reopenOpen))>
    @endif

    <nav class="ka-crumb" aria-label="Breadcrumb">
        <a href="{{ route($area.'.marks.releases.index') }}">Report cards</a><span aria-hidden="true">/</span><span>{{ $className }}</span>
    </nav>
    <header class="ka-release-head">
        <h1 class="ka-h1">Report cards · {{ $className }}</h1>
        <p class="ka-sub">{{ $examName }}@if($termName) · {{ $termName }}@endif @if($classTeacher) · class teacher {{ $classTeacher }}@endif</p>
    </header>

    @if(session('status'))
        <p class="ka-release-banner is-info" role="status" data-testid="release-flash">{{ session('status') }}</p>
    @endif

    {{-- One banner for the state the release is in. --}}
    @if($status === \App\Models\MarksRelease::STATUS_SCHEDULED)
        <p class="ka-release-banner is-info" data-testid="release-banner">
            <strong>Release scheduled for {{ $longWhen($release->scheduled_at) }}.</strong>
            @if($whatsapp) Parents get a WhatsApp message then, and everyone can see it in the app. @else Everyone can see it in the app then. @endif
            Marks are locked until then, so the report cards cannot change.
        </p>
    @elseif($status === \App\Models\MarksRelease::STATUS_SENDING)
        <p class="ka-release-banner is-info" data-testid="release-banner"><strong>Releasing now.</strong> Refresh this page in a moment.</p>
    @elseif($status === \App\Models\MarksRelease::STATUS_CANCELLED)
        <p class="ka-release-banner is-muted" data-testid="release-banner"><strong>Schedule cancelled.</strong> Nothing was sent, and the marks can be changed again.</p>
    @elseif($status === \App\Models\MarksRelease::STATUS_FAILED)
        <p class="ka-release-banner is-error" role="alert" data-testid="release-error"><strong>The release failed.</strong> Nothing was released. Try releasing again from Report cards.</p>
    @elseif(in_array($status, [\App\Models\MarksRelease::STATUS_RELEASED, \App\Models\MarksRelease::STATUS_REOPENED], true) && $release->released_at)
        <p class="ka-release-banner {{ $status === \App\Models\MarksRelease::STATUS_REOPENED ? 'is-warn' : 'is-done' }}" data-testid="release-banner">
            <strong>Released at {{ $at($release->released_at)->format('H:i') }} on {{ $at($release->released_at)->format('l j F') }}@if($releasedBy) by {{ $releasedBy }}@endif.</strong>
            @if($reached > 0) {{ $sent }} of {{ $reached }} WhatsApp messages delivered. @endif
            @if($isPilot) Only the people who were chosen get it for now. @else Everyone can see the report cards in the app. @endif
            @if($status === \App\Models\MarksRelease::STATUS_REOPENED) The marks were reopened for a correction; families keep these results until the next release. @endif
        </p>
    @endif

    <section class="ka-card ka-release-card">
        <div class="ka-release-line">
            <p>
                @if($reached > 0)
                    <span data-testid="release-sent">{{ $sent }}</span> delivered
                    @if($queued > 0) · <span data-testid="release-queued">{{ $queued }}</span> sending @endif
                    @if($failed > 0) · <span data-testid="release-failed">{{ $failed }}</span> failed @endif
                    @if($skipped > 0) · <span data-testid="release-skipped">{{ $skipped }}</span> not sent @endif
                @elseif($whatsapp)
                    WhatsApp on · <span data-testid="release-skipped">{{ $skipped }}</span> not sent
                @else
                    <span data-testid="release-whatsapp">WhatsApp off</span> · families see it in the app
                @endif
                @if($isPilot) · <span data-testid="release-pilot">Pilot group</span>@endif
            </p>
            <strong>{{ $examName }}</strong>
        </div>

        @if(filled($release->release_reason))
            <p class="ka-release-note">Reason for releasing again: <span data-testid="release-history-reason">{{ $release->release_reason }}</span></p>
        @endif

        @if($queued > 0)
            <p class="ka-release-note" data-testid="release-in-progress">{{ $queued }} still sending. Refresh this page to update.</p>
        @endif

        @if($failedRows !== [])
            <div class="ka-release-banner is-error ka-release-failure" role="alert" data-testid="release-failure">
                <strong>{{ count($failedRows) === 1 ? '1 message failed.' : count($failedRows).' messages failed.' }}</strong>
                They can still see the report card in the app.
                <ul class="ka-release-failed-list">
                    @foreach($failedRows as $m)
                        <li data-testid="release-failed-row">
                            <span>{{ \App\Support\DisplayName::proper($m['name'] ?? $m['student']) }}'s parent · {{ $phone($m) }}: {{ $m['reason'] ?? 'not delivered' }}</span>
                            @if(!empty($m['key']) && !empty($m['send']))
                                <form method="POST" action="{{ route($area.'.marks.releases.retry', $release) }}">
                                    @csrf
                                    <input type="hidden" name="key" value="{{ $m['key'] }}">
                                    <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm" data-testid="release-retry">Try again</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($messages !== [])
            <div class="ka-sheet-table ka-release-table">
                <table class="ka-table">
                    <thead><tr><th scope="col">Learner</th><th scope="col">Parent phone</th><th scope="col">WhatsApp</th><th scope="col">Time</th></tr></thead>
                    <tbody>
                    @foreach($messages as $m)
                        @php [$label, $tone] = $whatsappPill($m); @endphp
                        <tr>
                            <th scope="row">
                                <span data-testid="release-student-name">{{ \App\Support\DisplayName::proper($m['name'] ?? $m['student']) }}</span>
                                @if(($m['class'] ?? '') !== '' && $release->scope === 'school')<span class="ka-release-class" data-testid="release-student-class">{{ $m['class'] }}</span>@endif
                                @if(!empty($m['parent']))<span class="ka-release-class" data-testid="release-recipient">{{ $m['parent'] }}</span>@endif
                            </th>
                            <td>{{ $phone($m) }}</td>
                            <td><span class="ka-pill {{ $tone }}">{{ $label }}</span>@if(in_array($m['status'] ?? '', ['failed', 'skipped', 'retrying'], true) && !empty($m['reason']))<span class="ka-release-class">{{ $m['reason'] }}</span>@endif</td>
                            <td>{{ !empty($m['sent_at']) ? \Carbon\CarbonImmutable::parse($m['sent_at'], 'UTC')->setTimezone($tz)->format('H:i') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ka-phone-cards">
                @foreach($messages as $m)
                    @php [$label, $tone] = $whatsappPill($m); @endphp
                    <div class="ka-mark-row"><span>{{ \App\Support\DisplayName::proper($m['name'] ?? $m['student']) }} · {{ $phone($m) }}</span><span class="ka-pill {{ $tone }}">{{ $label }}</span></div>
                @endforeach
            </div>
        @endif

        <footer class="ka-release-foot">
            @if($status === \App\Models\MarksRelease::STATUS_SCHEDULED && $canManageSchedule)
                <p>Nothing to do now. You can change or cancel the schedule until {{ $longWhen($release->scheduled_at) }}.</p>
                <div class="ka-release-actions">
                    <form method="POST" action="{{ route($area.'.marks.releases.cancel', $release) }}">
                        @csrf
                        <button type="submit" class="ds-btn ds-btn-outline" data-testid="release-cancel">Cancel schedule</button>
                    </form>
                    <details class="ka-release-change" @if($errors->has('scheduled_for')) open @endif>
                        <summary class="ds-btn ds-btn-outline" data-testid="release-change">Change schedule</summary>
                        <form method="POST" action="{{ route($area.'.marks.releases.schedule', $release) }}" class="ka-release-change-form">
                            @csrf
                            <input type="hidden" name="when" value="later">
                            <label for="release-new-time">New date and time</label>
                            <input id="release-new-time" type="datetime-local" name="scheduled_for" class="ds-input" required value="{{ old('scheduled_for', $at($release->scheduled_at)?->format('Y-m-d\TH:i')) }}">
                            @error('scheduled_for')<p class="ka-alert ka-alert-error" role="alert">{{ $message }}</p>@enderror
                            <button type="submit" class="ds-btn ds-btn-primary">Save new time</button>
                        </form>
                    </details>
                </div>
            @elseif($status === \App\Models\MarksRelease::STATUS_RELEASED)
                <p>Nothing else to do. Marks are locked.</p>
                @include('partials.ka-released-lock', ['lock' => ['at' => $release->released_at, 'timezone' => $tz, 'name' => $releasedBy ?: 'Unknown']])
            @elseif($status === \App\Models\MarksRelease::STATUS_CANCELLED)
                <p>To release these report cards, start again from Report cards.</p>
            @endif
            @error('release')<p class="ka-alert ka-alert-error" role="alert">{{ $message }}</p>@enderror
            <a class="ds-btn ds-btn-outline" href="{{ route($area.'.marks.releases.index') }}">All releases</a>
        </footer>
    </section>

    @if(!empty($canReopen))
        @php
            $reopenClass = trim((string) ($release->standardLink?->section?->name ?? $release->exam?->section?->name ?? ''));
            if ($release->scope === 'school' || $reopenClass === '') {
                $reopenClass = $release->scope === 'school' ? 'All classes' : 'this class';
            }
        @endphp
        <section class="ka-release-reopen" role="dialog" aria-labelledby="h-reopen" data-testid="release-reopen">
            <h2 id="h-reopen">Reopen {{ $reopenClass }} · {{ $examName }}?</h2>
            <ul>
                <li>The marks unlock so the class teacher can correct them.</li>
                <li>Families keep seeing the released results until you release again.</li>
                <li>Your reason is kept in this history. It isn't sent to families.</li>
            </ul>
            <form method="POST" action="{{ route('admin.marks.releases.reopen', $release) }}">
                @csrf
                <label for="why">Why are you reopening it? <span class="ka-release-required">Required</span></label>
                <textarea id="why" name="reason" rows="3" required minlength="10" maxlength="500">{{ old('reason') }}</textarea>
                @error('reason')
                    <p class="ka-alert ka-alert-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="ka-release-reopen-actions">
                    <label for="ka-release-reopen" class="ds-btn ds-btn-outline">Cancel</label>
                    <button type="submit" class="ds-btn ds-btn-primary">Reopen {{ $reopenClass }} marks</button>
                </div>
            </form>
        </section>
        <div class="ka-release-reopen-bar">
            <label for="ka-release-reopen" class="ds-btn ds-btn-outline" aria-haspopup="dialog">Reopen marks</label>
            <span>Admins and head teachers only</span>
        </div>
    @endif
</div>
@endsection
