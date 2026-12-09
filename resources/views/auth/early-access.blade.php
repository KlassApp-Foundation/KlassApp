{{-- SPDX-License-Identifier: MIT --}}
{{-- Request early access (account access boards 14 and 15). Served at /early-access, and at /register while
     SIGNUP_ENABLED=false. The board shows four fields; role, number of students and the consent tick stay because
     the request stores them. The phone is the PhoneField, which also sets the country. --}}
@extends('layouts.account')

@php
    $sentTo = (string) session('early_access_email', '');
@endphp

@section('title', 'Request early access')
@section('screen', $submitted ? 'early-access-sent' : 'early-access')
@section('eyebrow', $submitted ? 'Request sent' : 'Early access')
@section('heading', $submitted ? 'Thanks, we have your request' : 'Request early access')
@section('lede')
  @if ($submitted)
    @if ($sentTo !== '')We will be in touch at <strong>{{ $sentTo }}</strong>. You do not need to do anything else for now.@else We will be in touch by email. You do not need to do anything else for now.@endif
  @else
    KlassApp is opening to schools in stages. Tell us about your school and we will be in touch.
  @endif
@endsection

@section('content')
@if ($submitted)
  <div class="acct-wide" data-testid="early-access-success"><x-button href="/" size="lg" data-testid="account-submit">Back to the home page</x-button></div>
@else
@php
    $formError = session('failmessage');
    // Page order, so the summary links to the first field a person meets.
    $fieldIds = ['contact_name' => 'ea-contact_name', 'email' => 'ea-email', 'school_name' => 'ea-school_name',
        'country' => 'ea-phone-country', 'phone' => 'ea-phone', 'contact_role' => 'ea-contact_role',
        'approx_students' => 'ea-approx_students', 'consent' => 'ea-consent'];
    $firstError = collect($fieldIds)->keys()->first(fn ($field) => $errors->has($field));
    $errorCount = collect($fieldIds)->keys()->filter(fn ($field) => $errors->has($field))->count();
@endphp
<form method="POST" action="{{ route('early-access.store') }}" class="acct-form" aria-label="Request early access" data-testid="early-access-form" novalidate>
  @csrf
  <x-form-group label="Your name" name="contact_name" id="ea-contact_name" input-class="acct-input" autocomplete="name"
      :error="$errors->first('contact_name')" maxlength="255" required />
  <x-form-group label="Work email" name="email" id="ea-email" type="email" input-class="acct-input" autocomplete="email"
      autocapitalize="none" spellcheck="false" :error="$errors->first('email')" maxlength="255" required />
  <x-form-group label="School name" name="school_name" id="ea-school_name" input-class="acct-input" autocomplete="organization"
      :error="$errors->first('school_name')" maxlength="255" required />
  <x-phone-field id="ea-phone" :countries="$countries" :error="$errors->first('phone') ?: $errors->first('country')" required />
  <x-form-group label="Your role" name="contact_role" id="ea-contact_role" input-class="acct-input" autocomplete="organization-title"
      placeholder="For example, head teacher" :error="$errors->first('contact_role')" maxlength="120" required />
  <x-form-group label="About how many students?" name="approx_students" id="ea-approx_students" type="number" input-class="acct-input"
      inputmode="numeric" autocomplete="off" :error="$errors->first('approx_students')" min="1" required />

  {{-- Spam trap: hidden from people and assistive tech. --}}
  <div class="sr-only" aria-hidden="true">
    <label for="ea-website">Leave this empty</label>
    <input id="ea-website" type="text" name="website" tabindex="-1" autocomplete="off">
  </div>

  <div class="ds-form-group">
    <label class="acct-check" for="ea-consent">
      <input id="ea-consent" type="checkbox" name="consent" value="1" @checked(old('consent'))
          @if($errors->has('consent')) aria-invalid="true" aria-describedby="ea-consent-error" @endif>
      <span>
        @if ($privacyUrl !== '')
          KlassApp may store these details to contact me about early access, as the <a href="{{ $privacyUrl }}" target="_blank" rel="noopener" data-testid="early-access-privacy-link">privacy notice</a> describes.
        @else
          KlassApp may store these details to contact me about early access.
        @endif
      </span>
    </label>
    @if ($errors->has('consent'))
      <p class="ds-form-error" id="ea-consent-error">{{ $errors->first('consent') }}</p>
    @endif
  </div>

  @if ($firstError)
    {{-- One line; each message is shown once, under its field. --}}
    <x-account.form-error :title="$errorCount === 1 ? 'Check the highlighted field.' : 'Check the highlighted fields.'" data-testid="early-access-error-summary"><a href="#{{ $fieldIds[$firstError] }}">Go to the first one</a></x-account.form-error>
  @elseif ($formError)
    <x-account.form-error :title="$formError" data-testid="early-access-form-error" />
  @endif
  <x-account.form-error title="We couldn't send your request." data-early-access-offline hidden>Check your connection and try again.</x-account.form-error>
  <div class="acct-wide">
    <x-button type="submit" size="lg" loading-label="Sending" data-testid="account-submit">Send request</x-button>
  </div>
  <p class="acct-foot"><span>Already have an account?</span><a href="{{ route('login') }}" class="acct-link">Log in</a></p>
</form>
<script>
  // No connection: the browser would show its own error page. Keep the form and say so instead (board 14, Not sent).
  (function () {
    var form = document.querySelector('[data-testid="early-access-form"]');
    var notice = document.querySelector('[data-early-access-offline]');
    if (!form || !notice) return;
    form.addEventListener('submit', function (e) {
      if (navigator.onLine !== false) { notice.hidden = true; return; }
      e.preventDefault();
      e.stopImmediatePropagation();
      notice.hidden = false;
      notice.focus();
    }, true);
  })();
</script>
@endif
@endsection
