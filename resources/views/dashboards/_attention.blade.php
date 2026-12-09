{{-- SPDX-License-Identifier: MIT --}}
{{--
  Needs attention card (Ledger handoff, section 9), shared by every dashboard. Each item:
  state (ok|warn|err|neutral|pencil|phone), word, title, detail, href, link, optional testid.
  The state is always an icon plus a word, never colour alone.
--}}
@php
    $attentionIcons = [
        'ok' => '<path d="M20 6 9 17l-5-5"/>',
        'warn' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'err' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'neutral' => '<path d="M5 12h14"/>',
        'pencil' => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
    ];
@endphp
<section class="ka-attention" data-testid="needs-attention" aria-labelledby="needs-attention-title">
    <h3 id="needs-attention-title">Needs attention</h3>
    @if(! $loaded)
        <p class="ka-attention__none">Not loaded.</p>
    @elseif($items === [])
        <p class="ka-attention__none">Nothing needs attention.</p>
    @else
        <ul>
            @foreach($items as $item)
                <li class="is-{{ $item['state'] }}" data-testid="attention-item" @if(! empty($item['testid'])) data-item="{{ $item['testid'] }}" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true">{!! $attentionIcons[$item['state']] ?? $attentionIcons['neutral'] !!}</svg>
                    <div>
                        <p class="ka-attention__title"><span class="ka-attention__word">{{ $item['word'] }}:</span> {{ $item['title'] }}</p>
                        <p class="ka-attention__detail">{{ $item['detail'] }}</p>
                        <a href="{{ $item['href'] }}">{{ $item['link'] }}<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
