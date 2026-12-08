{{-- SPDX-License-Identifier: MIT --}}
{{--
  Person card (Ledger handoff section 11): one pattern for learners, teachers, parents and admins.
  Avatar (initials on a colour chosen from the person's id), name, role badge, ID line, where line,
  contact line, status line, actions (slot, up to three small buttons).

  <x-ka-person :person-id="$id" name="Ruben Ivanova" initials="RI" role="Learner"
               id-label="KLS number" :id-value="$kls" where="Primary Four · B · class teacher Nia Banda"
               contact="Your phone: +256 700 ••• 829">
      <x-slot:actions>...</x-slot:actions>
  </x-ka-person>

  A null contact shows "No phone number on file" with a phone-off icon. status: active | archived.
--}}
@props([
    'personId' => 0,
    'name' => '',
    'initials' => '',
    'role' => null,
    'idLabel' => null,
    'idValue' => null,
    'where' => null,
    'contact' => null,
    'status' => 'active',
    'statusText' => null,
    'testid' => null,
])
@php
    $avatar = ['#1E6FD9', '#15803D', '#B45309', '#334155'][((int) $personId) % 4];
@endphp
<article {{ $attributes->class(['ka-person', 'is-archived' => $status === 'archived']) }} @if($testid) data-testid="{{ $testid }}" @endif>
    <div class="ka-person__top">
        <span class="ka-person__avatar" style="background:{{ $avatar }}" aria-hidden="true">{{ $initials }}</span>
        <div class="ka-person__who">
            <h3 class="ka-person__name">{{ $name }}</h3>
            @if(filled($role))<span class="ka-person__role">{{ $role }}</span>@endif
        </div>
    </div>
    @if(filled($idLabel))<p class="ka-person__line" data-person="id">{{ $idLabel }} {{ $idValue ?: '—' }}</p>@endif
    @if(filled($where))<p class="ka-person__line" data-person="where">{{ $where }}</p>@endif
    @if(filled($contact))
        <p class="ka-person__line" data-person="contact">{{ $contact }}</p>
    @else
        <p class="ka-person__line is-warn" data-person="contact"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M8.6 3.9 10 7.5 8 9.5a12 12 0 0 0 1.4 2M13 14.6l1.5-1.5 3.6 1.4a2 2 0 0 1 1.2 1.9v2.1a2 2 0 0 1-2.2 2A17 17 0 0 1 9 17.4M4.7 7.6A17 17 0 0 1 4 4.3a2 2 0 0 1 2-2.2"/></svg>No phone number on file</p>
    @endif
    @if($status === 'archived')
        <p class="ka-person__status is-archived"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v4H3zM5 8v12h14V8M10 12h4"/></svg>{{ $statusText ?? 'Archived' }}</p>
    @else
        <p class="ka-person__status"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>{{ $statusText ?? 'Active' }}</p>
    @endif
    @isset($actions)
        <div class="ka-person__actions">{{ $actions }}</div>
    @endisset
</article>
