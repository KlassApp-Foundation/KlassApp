{{-- SPDX-License-Identifier: MIT --}}
{{--
  Person (Ledger handoff section 11; profile boards C1 to C3): one pattern for learners, teachers, parents
  and admins, in two sizes.
  - card (default): 48px avatar, name and role badge, then the ID, where and contact lines, status, and up
    to three small actions.
  - header: the profile page header. 72px avatar (56px on a phone), the name as the page heading beside the
    role badge, "ID · where" on one line, contact, status, and the page's actions on the right (below the
    text on a phone).
  Avatar: the photo when there is one, otherwise initials on one of four colours chosen from the person's id
  (the colour carries no meaning). With avatar-dialog the avatar is a button that opens that dialog.

  <x-ka-person :person-id="$id" name="Ruben Ivanova" initials="RI" role="Learner"
               id-label="KLS number" :id-value="$kls" where="Primary Four · B · class teacher Nia Banda"
               contact="Your phone: +256 700 ••• 829">
      <x-slot:actions>...</x-slot:actions>
  </x-ka-person>

  A null contact shows "No phone number on file" with a phone-off icon. status: active | archived.
--}}
@props([
    'size' => 'card',
    'personId' => 0,
    'name' => '',
    'initials' => '',
    'photo' => null,
    'avatarDialog' => null,
    'avatarLabel' => null,
    'role' => null,
    'idLabel' => null,
    'idValue' => null,
    'idTestid' => null,
    'where' => null,
    'contact' => null,
    'status' => 'active',
    'statusText' => null,
    'testid' => null,
])
@php
    $avatar = ['#1E6FD9', '#15803D', '#B45309', '#334155'][((int) $personId) % 4];
    $header = $size === 'header';
@endphp
<article {{ $attributes->class(['ka-person', 'ka-person--header' => $header, 'is-archived' => $status === 'archived']) }} @if($testid) data-testid="{{ $testid }}" @endif>
    <div class="ka-person__top">
        @if($avatarDialog)
            <button type="button" class="ka-person__avatar" style="background:{{ $avatar }}" data-open-dialog="{{ $avatarDialog }}" data-testid="person-avatar" aria-label="{{ $avatarLabel }}">
                @if($photo)<img src="{{ $photo }}" alt="{{ $name }}">@else<span data-testid="person-initials" aria-hidden="true">{{ $initials }}</span>@endif
            </button>
        @elseif($photo)
            <span class="ka-person__avatar" style="background:{{ $avatar }}"><img src="{{ $photo }}" alt="{{ $name }}"></span>
        @else
            <span class="ka-person__avatar" style="background:{{ $avatar }}" aria-hidden="true">{{ $initials }}</span>
        @endif
        <div class="ka-person__who">
            @if($header)
                <div class="ka-person__title"><h1 class="ka-person__name">{{ $name }}</h1>@if(filled($role))<span class="ka-person__role">{{ $role }}</span>@endif</div>
                @if(filled($idLabel) || filled($where))
                    <p class="ka-person__line" data-person="id">@if(filled($idLabel)){{ $idLabel }} <span @if($idTestid) data-testid="{{ $idTestid }}" @endif>{{ $idValue ?: '—' }}</span>@endif @if(filled($idLabel) && filled($where))<span aria-hidden="true">·</span> @endif{{ $where }}</p>
                @endif
                @include('components.ka-person-contact')
            @else
                <h3 class="ka-person__name">{{ $name }}</h3>
                @if(filled($role))<span class="ka-person__role">{{ $role }}</span>@endif
            @endif
        </div>
        @if($header && isset($actions))
            <div class="ka-person__actions">{{ $actions }}</div>
        @endif
    </div>
    @unless($header)
        @if(filled($idLabel))<p class="ka-person__line" data-person="id">{{ $idLabel }} <span @if($idTestid) data-testid="{{ $idTestid }}" @endif>{{ $idValue ?: '—' }}</span></p>@endif
        @if(filled($where))<p class="ka-person__line" data-person="where">{{ $where }}</p>@endif
        @include('components.ka-person-contact')
        @isset($actions)
            <div class="ka-person__actions">{{ $actions }}</div>
        @endisset
    @endunless
</article>
