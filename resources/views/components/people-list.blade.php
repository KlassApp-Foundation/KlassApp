{{-- SPDX-License-Identifier: MIT --}}
{{-- showSelection and avatarSize are the follow-up switches. Defaults keep today's checkbox column and xs/sm initials. avatarSize may be one profile-photo size for both, or ['table' => 'xs', 'card' => 'sm']. --}}
@props([
    'list',
    'showSelection' => true,
    'avatarSize' => ['table' => 'list', 'card' => 'list'],
])

@php
    $peopleAvatar = is_array($avatarSize) ? $avatarSize : ['table' => $avatarSize, 'card' => $avatarSize];
    $tableAvatar = $peopleAvatar['table'] ?? 'xs';
    $cardAvatar = $peopleAvatar['card'] ?? $tableAvatar;
@endphp

<link rel="stylesheet" href="{{ \App\Support\PublicAsset::url('css/people-list.css') }}">

<div class="people-list" data-people-list="{{ $list['kind'] }}">
    <form class="people-tools" method="GET" action="{{ $list['url'] }}" data-people-search-form>
        @if(($list['chip'] ?? 'all') !== 'all')
            <input type="hidden" name="chip" value="{{ $list['chip'] }}">
        @endif
        @if(!empty($list['standard']))
            <input type="hidden" name="standard" value="{{ $list['standard'] }}">
        @endif
        @if(!empty($list['stream']))
            <input type="hidden" name="stream" value="{{ $list['stream'] }}">
        @endif
        <label class="people-search">
            <span class="people-sr">Search {{ strtolower($list['title']) }}</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="{{ $list['kind'] }}-search" class="ds-form-input ds-form-input--with-icon" type="search" name="search" value="{{ $list['search'] }}" placeholder="{{ $list['placeholder'] }}" data-people-search autocomplete="off">
        </label>
        <div class="people-chips" role="group" aria-label="Filters">
            @foreach($list['chips'] as $chip)
                @if(!empty($chip['picker']))
                    <details class="people-picker">
                        <summary class="people-chip" data-chip="class" aria-pressed="{{ $chip['pressed'] ? 'true' : 'false' }}">
                            {{ $chip['label'] }}
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="people-picker-menu" role="list">
                            @forelse($chip['options'] as $option)
                                <a role="listitem" href="{{ $option['href'] }}">{{ $option['label'] }}</a>
                            @empty
                                <span class="people-picker-empty">No classes yet</span>
                            @endforelse
                        </div>
                    </details>
                @else
                    <a class="people-chip" data-chip="{{ $chip['key'] }}" href="{{ $chip['href'] }}" aria-pressed="{{ $chip['pressed'] ? 'true' : 'false' }}">
                        {{ $chip['label'] }}
                        @if($chip['count'] !== null)
                            <span class="people-chip-n">{{ $chip['count'] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </div>
        @if(!empty($list['stream_picker']['options']))
            <div class="people-chips" role="group" aria-label="Stream" data-testid="student-stream-filter">
                @foreach($list['stream_picker']['options'] as $option)
                    <a class="people-chip" href="{{ $option['href'] }}" aria-pressed="{{ $option['pressed'] ? 'true' : 'false' }}">{{ $option['label'] }}</a>
                @endforeach
            </div>
        @endif
        @if($showSelection)
            <button type="button" class="people-select" data-people-select aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/></svg>
                Select
            </button>
        @endif
    </form>

    @if($showSelection)
    {{-- Select mode with nothing selected shows one hint line; the bar appears from 1 selected.
         On phones the bar stays one row: Clear selection and Done move into the ⋯ menu. --}}
    <p class="people-bulk-hint" data-people-hint hidden>Select rows to export</p>
    <div class="people-bulk" data-people-bulk data-sticky-bar hidden>
        <b><span data-people-count>0</span> selected</b>
        @foreach($list['bulk'] as $action)
            <a class="people-bulk-btn" href="{{ $action['href'] }}">{{ $action['label'] }}</a>
        @endforeach
        <button class="people-bulk-btn people-bulk-wide" type="button" data-people-clear>Clear selection</button>
        <button class="people-bulk-btn people-bulk-wide" type="button" data-people-done>Done</button>
        <details class="people-bulk-more" data-people-bulk-more>
            <summary class="people-bulk-btn" aria-label="More selection actions"><span aria-hidden="true">⋯</span></summary>
            <div class="people-bulk-more-menu">
                <button type="button" data-people-clear>Clear selection</button>
                <button type="button" data-people-done>Done</button>
            </div>
        </details>
    </div>
    @endif

    <div class="people-loading" data-people-loading hidden aria-busy="true">
        <p class="people-sr" role="status">Loading {{ strtolower($list['title']) }}…</p>
        @for($i = 0; $i < 6; $i++)
            <div class="people-skel" aria-hidden="true"></div>
        @endfor
    </div>

    @if($list['empty'])
        <div class="people-empty">
            <b>No {{ strtolower($list['title']) }} yet</b>
            {{-- Add (and Import, where the board puts it there) live once, in the page header. A list
                 whose header has no Import offers it here, as the Ledger ghost button. --}}
            <p>{{ $list['empty_copy'] }}</p>
            @if(!empty($list['import_url']))
                <a class="ds-btn ds-btn-ghost text-sm" href="{{ $list['import_url'] }}">Import list</a>
            @endif
        </div>
    @elseif($list['no_match'])
        <div class="people-empty">
            <b>No {{ strtolower($list['title']) }} match @if($list['search'] !== '')“{{ $list['search'] }}”@else these filters @endif</b>
            <p>Check the spelling or clear the filters to search all {{ strtolower($list['title']) }}.</p>
            <a class="people-btn" href="{{ $list['clear_url'] }}">Clear filters</a>
        </div>
    @else
        <div class="people-table-wrap">
            <table class="people-table">
                <thead>
                    <tr>
                        @if($showSelection)
                        <th class="people-check" data-people-check-col hidden>
                            <label class="people-check-hit">
                                <input type="checkbox" data-people-all aria-label="Select all on this page">
                            </label>
                        </th>
                        @endif
                        <th scope="col">{{ $list['kind'] === 'parents' ? 'Parent or guardian' : rtrim($list['title'], 's') }}</th>
                        @foreach($list['columns'] as $index => $column)
                            <th scope="col" @if($index === 2) class="people-col-4" @endif>{{ $column }}</th>
                        @endforeach
                        <th class="people-menu"><span class="people-sr">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($list['rows'] as $row)
                        <tr class="people-row">
                            @if($showSelection)
                            <td class="people-check" data-people-check-col hidden>
                                <label class="people-check-hit">
                                    <input type="checkbox" value="{{ $row['id'] }}" data-people-check aria-label="Select {{ $row['name'] }}">
                                </label>
                            </td>
                            @endif
                            <td>
                                <span class="people-who">
                                    <span class="people-avatar {{ in_array($tableAvatar, ['list', 'xs'], true) ? 'people-avatar-28' : '' }}">
                                        <x-profile-photo :user="$row['user']" :size="$tableAvatar" />
                                    </span>
                                    <span class="people-who-text">
                                        <a class="people-name" href="{{ $row['profile_url'] }}">{{ $row['name'] }}</a>
                                        @if(!empty($row['role']))
                                            <span class="people-role">{{ $row['role'] }}</span>
                                        @endif
                                    </span>
                                </span>
                            </td>
                            @foreach($row['cells'] as $index => $cell)
                                <td @if($index === 2) class="people-col-4" @endif @if(!empty($cell['last_login'])) data-last-login="{{ $cell['last_login'] }}" @endif>
                                    @if(!empty($cell['badge']))
                                        <span class="people-badge people-badge-{{ $cell['badge'] }}">{{ $cell['text'] }}</span>
                                    @else
                                        <span class="{{ $cell['class'] ?? '' }}">{{ $cell['text'] }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="people-menu">
                                <div class="people-menu-wrap">
                                    <button type="button" class="people-icon-btn" data-people-menu aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $row['name'] }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/></svg>
                                    </button>
                                    <div class="people-menu-pop" role="menu" hidden>
                                        @foreach($row['menu'] as $item)
                                            @if(($item['method'] ?? 'get') === 'post')
                                                <form method="POST" action="{{ $item['href'] }}">
                                                    @csrf
                                                    <button type="submit" role="menuitem">{{ $item['label'] }}</button>
                                                </form>
                                            @else
                                                <a role="menuitem" href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="people-cards">
                @foreach($list['rows'] as $row)
                    <article class="people-card">
                        @if($showSelection)
                        <label class="people-check-hit" data-people-check-col hidden>
                            <input type="checkbox" value="{{ $row['id'] }}" data-people-check aria-label="Select {{ $row['name'] }}">
                        </label>
                        @endif
                        <span class="people-avatar {{ $cardAvatar === 'sm' ? 'people-avatar-32' : (in_array($cardAvatar, ['list', 'xs'], true) ? 'people-avatar-28' : '') }}">
                            <x-profile-photo :user="$row['user']" :size="$cardAvatar" />
                        </span>
                        <div class="people-card-main">
                            <a class="people-name" href="{{ $row['profile_url'] }}">{{ $row['name'] }}</a>
                            <p class="people-card-line">
                                @foreach($row['card'] as $bit)
                                    <span>{{ $bit }}</span>
                                @endforeach
                            </p>
                        </div>
                        <div class="people-menu-wrap">
                            <button type="button" class="people-icon-btn" data-people-menu aria-haspopup="menu" aria-expanded="false" aria-label="Actions for {{ $row['name'] }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/></svg>
                            </button>
                            <div class="people-menu-pop" role="menu" hidden>
                                @foreach($row['menu'] as $item)
                                    @if(($item['method'] ?? 'get') === 'post')
                                        <form method="POST" action="{{ $item['href'] }}">
                                            @csrf
                                            <button type="submit" role="menuitem">{{ $item['label'] }}</button>
                                        </form>
                                    @else
                                        <a role="menuitem" href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="people-pager">
                <span>{{ $list['showing'] }}</span>
                <span class="people-pager-nav">
                    @if($list['paginator']->onFirstPage())
                        <span class="people-icon-btn" aria-disabled="true">Previous page</span>
                    @else
                        <a class="people-icon-btn" href="{{ $list['paginator']->previousPageUrl() }}" aria-label="Previous page">Previous page</a>
                    @endif
                    @if($list['paginator']->hasMorePages())
                        <a class="people-icon-btn" href="{{ $list['paginator']->nextPageUrl() }}" aria-label="Next page">Next page</a>
                    @else
                        <span class="people-icon-btn" aria-disabled="true">Next page</span>
                    @endif
                </span>
            </div>
        </div>
    @endif
</div>
<script src="{{ \App\Support\PublicAsset::url('js/people-list.js') }}" defer></script>
