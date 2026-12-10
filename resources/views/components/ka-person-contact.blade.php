{{-- SPDX-License-Identifier: MIT --}}
{{-- Contact and status lines of <x-ka-person>, shared by both sizes. --}}
@if(filled($contact))
    <p class="ka-person__line" data-person="contact">{{ $contact }}</p>
@else
    <p class="ka-person__line is-warn" data-person="contact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M8.6 3.9 10 7.5 8 9.5a12 12 0 0 0 1.4 2M13 14.6l1.5-1.5 3.6 1.4a2 2 0 0 1 1.2 1.9v2.1a2 2 0 0 1-2.2 2A17 17 0 0 1 9 17.4M4.7 7.6A17 17 0 0 1 4 4.3a2 2 0 0 1 2-2.2"/></svg>No phone number on file</p>
@endif
@if($status === 'archived')
    <p class="ka-person__status is-archived" data-testid="person-status"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v4H3zM5 8v12h14V8M10 12h4"/></svg>{{ $statusText ?? 'Archived' }}</p>
@else
    <p class="ka-person__status" data-testid="person-status"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>{{ $statusText ?? 'Active' }}</p>
@endif
