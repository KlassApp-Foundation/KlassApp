{{-- SPDX-License-Identifier: MIT --}}
{{-- DS tables-v2 pagination: dt-pagination-info · dt-page-nav · dt-page-btn --}}
@if ($paginator->hasPages())
    <span class="dt-pagination-info">
        Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
    </span>
    <div class="dt-pagination-pages" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <button class="dt-page-nav" disabled aria-disabled="true" aria-label="@lang('pagination.previous')">&lsaquo; Prev</button>
        @else
            <a class="dt-page-nav" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')">&lsaquo; Prev</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="dt-page-btn" aria-hidden="true">&hellip;</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="dt-page-btn active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="dt-page-btn" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="dt-page-nav" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')">Next &rsaquo;</a>
        @else
            <button class="dt-page-nav" disabled aria-disabled="true" aria-label="@lang('pagination.next')">Next &rsaquo;</button>
        @endif
    </div>
@endif
