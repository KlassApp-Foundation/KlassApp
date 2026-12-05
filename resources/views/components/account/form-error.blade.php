{{-- Form-level error (Ledger account access, approved gap G5): sits directly above the main button. --}}
@props(['title'])
<div {{ $attributes->class('acct-error') }} role="alert" tabindex="-1">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
  <div><strong>{{ $title }}</strong> {{ $slot }}</div>
</div>
