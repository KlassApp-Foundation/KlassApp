{{-- SPDX-License-Identifier: MIT --}}
@extends('layouts.admin.layout')

@section('content')
<div class="dashboard-shell appr" data-testid="approvals-inbox">
    <div class="dashboard-heading appr-pgh">
        <div>
            <h1 class="dashboard-section-title">Approvals</h1>
            <p class="dashboard-subtitle">{{ $school?->name ?? 'The school' }} · requests from parents and staff. Admins and the head teacher decide.</p>
        </div>
    </div>

    <div class="appr-lc">
        <div class="appr-lt">
            <form method="GET" action="{{ route('admin.approvals.inbox') }}" class="appr-show">
                <div class="ds-form-group" style="margin:0;min-width:220px">
                    <label for="appr-show" class="ds-form-label">Show</label>
                    <select id="appr-show" name="show" class="ds-form-input ds-form-select" onchange="this.form.submit()" data-testid="approvals-filter">
                        @foreach($options as $key => $label)
                            <option value="{{ $key }}" @selected($show === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        <div class="appr-sl" role="status" data-testid="approvals-status">
            @if($counts['all'] === 0)
                <span>Nothing waiting</span>
            @else
                <span>{{ $counts['all'] }} waiting</span>
                @foreach(['link' => 'link request', 'change' => 'change request', 'leave' => 'leave request', 'lesson' => 'lesson plan', 'task' => 'task'] as $kind => $word)
                    @if($counts[$kind] > 0)
                        · <span>{{ $counts[$kind] }} {{ $word }}{{ $counts[$kind] === 1 ? '' : 's' }}</span>
                    @endif
                @endforeach
            @endif
            <span class="appr-sp"></span>
            @if($oldest)
                <span class="appr-tt">Oldest: {{ $oldest->format('j F') }}</span>
            @endif
        </div>

        @if($rows->isEmpty())
            <div class="ds-empty-state" style="padding:48px 16px;text-align:center" data-testid="approvals-empty-state">
                <p class="ds-empty-state-title">No requests waiting</p>
                <p class="ds-empty-state-desc">Parents ask to be linked to their children on WhatsApp, and staff ask for record changes. Their requests wait here for an admin or the head teacher.</p>
            </div>
        @else
            <x-table :headers="['Request', 'From', 'About', 'Received', 'Check', 'Actions']" density="compact">
                @foreach($rows as $row)
                    <tr>
                        <td data-label="Request"><x-badge variant="pending">{{ $row['badge'] }}</x-badge></td>
                        <td data-label="From">
                            <div class="appr-who">
                                <b>{{ $row['from_name'] }}</b>
                                @if($row['from_sub'] !== '')<span>{{ $row['from_sub'] }}</span>@endif
                            </div>
                        </td>
                        <td data-label="About">
                            <div class="appr-who">
                                <b>{{ $row['about_name'] }}</b>
                                @if($row['about_sub'] !== '')<span>{{ $row['about_sub'] }}</span>@endif
                            </div>
                        </td>
                        <td data-label="Received" class="whitespace-nowrap">{{ $row['received'] }}</td>
                        <td data-label="Check">
                            @if($row['check']['text'] !== '')
                                <span class="appr-chkl appr-chkl--{{ $row['check']['tone'] }}" data-testid="approvals-check-{{ $row['check']['tone'] }}">{{ $row['check']['text'] }}</span>
                            @endif
                        </td>
                        <td data-label="Actions">
                            <x-button variant="outline" size="sm"
                                      :href="route('admin.approvals.inbox', ['show' => $show, 'approval' => $row['id']])"
                                      data-testid="approvals-open-{{ $row['id'] }}">Open</x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="appr-lf">
                <span>Open a request to approve it or decline it with a reason. The person hears back on WhatsApp.</span>
            </div>
        @endif
    </div>

    @if($open)
        @php
            $detail = $open;
            $backToList = route('admin.approvals.inbox', ['show' => $show]);
            $declineUrl = route('admin.approvals.inbox', ['show' => $show, 'approval' => $detail['id'], 'decline' => 1]);
            $openUrl = route('admin.approvals.inbox', ['show' => $show, 'approval' => $detail['id']]);
            $request = $detail['link_request'];
        @endphp
        <div class="appr-scr" data-testid="approvals-scr" data-back-url="{{ $backToList }}">
            <div class="appr-dialog" role="dialog" aria-modal="true" aria-labelledby="appr-dlg-t">
                @if(! $detail['decline'])
                    <h2 class="appr-dialog__title" id="appr-dlg-t">{{ $detail['title'] }}</h2>
                    <p class="appr-dialog__text">{{ $detail['text'] }}</p>
                    <dl class="appr-kvd">
                        @foreach($detail['fields'] as $label => $value)
                            <dt>{{ $label }}</dt>
                            <dd>
                                @if($label === 'Check')
                                    <span class="appr-chkl appr-chkl--{{ $detail['check']['tone'] }}">{{ $detail['check']['text'] }}</span>
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        @endforeach
                    </dl>
                    <div class="appr-dialog__actions">
                        <x-button variant="outline" :href="$declineUrl" data-testid="approvals-decline">Decline</x-button>
                        <form method="POST" action="{{ route('admin.approvals.approve', $detail['id']) }}" class="appr-inline-form">
                            @csrf
                            <input type="hidden" name="show" value="{{ $show }}">
                            @if($detail['needs_student'])
                                @if($detail['candidate_students']->isNotEmpty())
                                    <label class="sr-only" for="appr-student">Learner</label>
                                    <select id="appr-student" name="matched_student_id" required class="ds-form-select" data-testid="approvals-student-select">
                                        @foreach($detail['candidate_students'] as $candidate)
                                            <option value="{{ $candidate->id }}" @selected($request && $candidate->id == $request->suggested_student_id)>
                                                {{ $candidate->displayName ?: $candidate->name }} ({{ $candidate->studentAcademicLatest?->standardLink?->StandardSection ?? 'class n/a' }})
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <livewire:admin.parent-link-student-picker
                                        :school-id="$request?->school_id"
                                        :initial-query="$request?->child_name ?? ''"
                                        :key="'plp-'.$detail['id']"
                                    />
                                @endif
                            @endif
                            <x-button type="submit" variant="primary" data-testid="approvals-approve">{{ $detail['approve_label'] }}</x-button>
                        </form>
                    </div>
                @else
                    <h2 class="appr-dialog__title" id="appr-dlg-t">Decline this request?</h2>
                    <p class="appr-dialog__text">{{ $detail['text'] }}</p>
                    <form method="POST" action="{{ route('admin.approvals.reject', $detail['id']) }}" data-testid="approvals-decline-form">
                        @csrf
                        <input type="hidden" name="show" value="{{ $show }}">
                        @if($detail['reason_options'])
                            <div class="ds-form-group" style="margin:0 0 12px">
                                <label for="appr-reason" class="ds-form-label">Reason</label>
                                <select id="appr-reason" name="reason_pick" class="ds-form-input ds-form-select" data-testid="approvals-reason-pick">
                                    @foreach($detail['reason_options'] as $key => $label)
                                        <option value="{{ $key }}" data-text="{{ $key === 'other' ? '' : $label }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ds-form-group" id="appr-reason-text-wrap" style="margin:0 0 12px" hidden>
                                <label for="appr-reason-text" class="ds-form-label">Write the reason</label>
                                <input type="text" id="appr-reason-text" class="ds-form-input" maxlength="255" data-testid="approvals-reason-text">
                            </div>
                        @else
                            <div class="ds-form-group" style="margin:0 0 12px">
                                <label for="appr-reason-free" class="ds-form-label ds-form-label-required">Reason</label>
                                <input type="text" id="appr-reason-free" name="reason_pick" class="ds-form-input" maxlength="255" required data-testid="approvals-reason-free" placeholder="Why is it declined?">
                            </div>
                        @endif
                        <input type="hidden" name="comments" id="appr-comments" value="">
                        @if($detail['whatsapp_preview'] === 'link' && $request)
                            <div class="appr-msgp" data-testid="approvals-wa-preview" data-template="{{ \App\Services\Approvals\ApprovalInbox::declinePreview($request, 'REASON_PLACEHOLDER') }}">
                                <b>{{ $request->cardParentName() !== '' ? $request->cardParentName() : 'The parent' }} gets this on WhatsApp</b>
                                <span id="appr-wa-text"></span>
                            </div>
                        @else
                            <p class="appr-msgp" data-testid="approvals-decline-note">The reason is saved with the decision.</p>
                        @endif
                        <div class="appr-dialog__actions">
                            <x-button variant="ghost" :href="$openUrl" data-testid="approvals-decline-cancel">Cancel</x-button>
                            <x-button type="submit" variant="danger" data-testid="approvals-decline-submit">Decline request</x-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if(session('success') || session('error'))
        <div class="appr-tst" data-testid="approvals-toast">
            <div class="appr-toast appr-toast--{{ session('success') ? 'success' : 'error' }}" role="status">
                <div class="appr-toast__text">
                    <div class="appr-toast__title">{{ session('success') ? 'Done' : 'Not done' }}</div>
                    {{ session('success') ?? session('error') }}
                </div>
                <button type="button" class="appr-toast__close" aria-label="Close" data-testid="approvals-toast-close">✕</button>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ \App\Support\PublicAsset::url('js/approvals-inbox.js') }}" defer></script>
@endpush
