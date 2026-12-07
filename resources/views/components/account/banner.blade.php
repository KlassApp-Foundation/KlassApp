{{-- Success message on the account screens: the Ledger verified banner with a title and one line. --}}
@props(['title'])
<div {{ $attributes->class('ledger-banner') }} data-variant="verified" role="status">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>
  <div><strong>{{ $title }}</strong> {{ $slot }}</div>
</div>
