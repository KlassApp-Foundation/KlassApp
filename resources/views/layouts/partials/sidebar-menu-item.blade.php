{{-- SPDX-License-Identifier: MIT --}}
{{-- One sidebar item, rendered from config('navigation.*'). --}}
@php
    /** @var array $item */
    $href = $navHref($item);
    $active = $navActive($item);
    // An item-level `class` replaces the role default entirely (as the retired
    // per-role menus did for their child items).
    $liClasses = trim((($item['class'] ?? '') ?: $itemClass).' '.($active ? $activeClass : ''));
    $aClass = $item['a_class'] ?? 'flex items-center';
    $spanClass = ($item['small'] ?? false) ? '' : 'mx-3 whitespace-nowrap';
    // Ledger shell (teacher in PR 0): the label stays in the accessibility tree when the sidebar folds
    // to the icon rail, and in-app links swap the page without a full reload (Toshi keeps its place).
    $ledger = trim($__env->yieldContent('shell-class')) === 'ledger-shell';
    $ledgerNavigate = $ledger && (bool) config('ledger.wire_navigate', false) && empty($item['external']);
@endphp
<li class="{{ $liClasses }}">
    <a href="{{ $href }}" class="{{ $aClass }}"
       @if($active && $ledger) aria-current="page" @endif
       @if($ledger) aria-label="{{ $item['label'] }}" @unless(isset($item['title'])) title="{{ $item['label'] }}" @endunless @endif
       @if($ledgerNavigate) wire:navigate @endif
       @if(!empty($item['external'])) target="_blank" rel="noopener noreferrer" @endif
       @isset($item['title']) title="{{ $item['title'] }}" @endisset
       @isset($item['testid']) data-testid="{{ $item['testid'] }}" @endisset>
        @if(!empty($item['icon']))
            <x-icons.sidebar name="{{ $item['icon'] }}"/>
        @endif
        <span @if($spanClass) class="{{ $spanClass }}" @endif>{{ $item['label'] }}</span>
    </a>
</li>
