{{-- SPDX-License-Identifier: MIT --}}
{{--
  Shows the first few entries of a long list, then "Show N more" / "Show less".
  Everything is still rendered. Opening and closing happens in the browser. The first five show; the
  rules that hide the rest are in public/css/ka-screen.css, because the page shell drops a <style>
  element that arrives inside the content.

  Items: <x-fold-list tag="ul" class="..."> @foreach ... @endforeach </x-fold-list>
  Tables: <x-fold-list table> ...existing table... </x-fold-list>
--}}
@props([
    'tag' => 'div',
    'table' => false,
    'name' => null,
])

@php
    $limit = 5;
    $asTable = $table === true || $table === 1 || $table === '1' || $table === 'true';
    $tag = strtolower((string) $tag);
    if (! in_array($tag, ['div', 'ul', 'ol', 'section'], true)) {
        $tag = 'div';
    }

    $slotHtml = $slot->toHtml();
    $count = $asTable
        ? \App\Support\FoldListHtml::tbodyRowCount($slotHtml)
        : \App\Support\FoldListHtml::elementCount($slotHtml);
    $more = max(0, $count - $limit);
    // Stable across a Livewire refresh (the link-request list polls) so "Show less" stays open.
    $stateName = trim((string) ($name ?? ''));
    if ($stateName === '') {
        $stateName = trim((string) ($attributes->get('data-testid') ?? ''));
    }
    $stateName = strtolower((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $stateName));
    $stateName = trim($stateName, '-');
    if ($stateName === '') {
        $stateName = bin2hex(random_bytes(4));
    }
    $rootId = 'fold-'.$stateName;
@endphp

@if($more === 0)
    @if($asTable)
        {!! $slotHtml !!}
    @else
        <{{ $tag }} {{ $attributes }}>
            {!! $slotHtml !!}
        </{{ $tag }}>
    @endif
@else
    <div id="{{ $rootId }}" @class(['fold-list', 'fold-list--table' => $asTable]) x-data="{ open: !!(window.foldOpen && window.foldOpen['{{ $rootId }}']) }" x-bind:class="{ 'is-open': open }">
        @if($asTable)
            {!! $slotHtml !!}
        @else
            <{{ $tag }} {{ $attributes->merge(['class' => 'fold-list__items']) }}>
                {!! $slotHtml !!}
            </{{ $tag }}>
        @endif
        <button
            type="button"
            class="fold-list__button"
            aria-expanded="false"
            aria-controls="{{ $rootId }}"
            x-bind:aria-expanded="open ? 'true' : 'false'"
            x-on:click="open = ! open; window.foldOpen = window.foldOpen || {}; window.foldOpen['{{ $rootId }}'] = open"
        >
            <span x-show="! open">Show {{ $more }} more</span>
            <span x-show="open" x-cloak>Show less</span>
        </button>
    </div>
@endif
