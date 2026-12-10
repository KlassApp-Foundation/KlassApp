{{-- SPDX-License-Identifier: MIT --}}
{{-- PhoneField (account access board 9): Phone, then [Country] [+code] [number] on one line.
     The country picker is a native select (type to find, Enter chooses, Escape closes) under a box that
     shows the country name, or its 2-letter code at 420px and narrower. The number waits for a country.
     The form posts the country name and the number as typed; the server stores E.164 (PhoneCountry). --}}
@props([
    'label' => 'Phone',
    'name' => 'phone',
    'countryName' => 'country',
    'countries' => [],
    'id' => null,
    'error' => null,
    'required' => false,
])
@php
    $inputId = $id ?: $name;
    $chosen = (string) old($countryName, '');
    $options = [];
    foreach ($countries as $countryLabel) {
        $spec = \App\Support\PhoneCountry::spec($countryLabel);
        $options[] = [
            'name' => $countryLabel,
            'iso' => $spec === null ? '' : \App\Support\PhoneCountry::region($countryLabel),
            'dial' => $spec === null ? '' : '+'.$spec['code'],
            'min' => $spec['min'] ?? 0,
            'max' => $spec['max'] ?? 0,
        ];
    }
    $current = collect($options)->firstWhere('name', $chosen);
    $isChosen = $current !== null;
    $dial = $current['dial'] ?? '';
    $describedBy = trim(($error ? $inputId.'-error ' : '').$inputId.'-help');
@endphp
<div {{ $attributes->class('ds-form-group phone-field') }} data-phone-field>
  <label for="{{ $inputId }}" class="ds-form-label{{ $required ? ' ds-form-label-required' : '' }}">{{ $label }}<span class="sr-only" data-phone-dial-label>{{ $dial !== '' ? ', plus '.ltrim($dial, '+') : '' }}</span></label>
  <div class="phone-field__line">
    <span class="phone-field__picker{{ $isChosen ? ' is-chosen' : '' }}">
      <span class="phone-field__picker-name" aria-hidden="true" data-phone-picker-name>{{ $isChosen ? $current['name'] : 'Country' }}</span>
      <span class="phone-field__picker-code" aria-hidden="true" data-phone-picker-code>{{ $isChosen ? ($current['iso'] ?: $current['name']) : '' }}</span>
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
      <select name="{{ $countryName }}" id="{{ $inputId }}-country" aria-label="Country" autocomplete="country-name" data-phone-country @if($error) aria-describedby="{{ $inputId }}-error" @endif>
        <option value="">Country, not chosen</option>
        @foreach ($options as $option)
          <option value="{{ $option['name'] }}" data-iso="{{ $option['iso'] }}" data-dial="{{ $option['dial'] }}" data-min="{{ $option['min'] }}" data-max="{{ $option['max'] }}" @selected($option['name'] === $chosen)>{{ $option['name'] }}</option>
        @endforeach
      </select>
    </span>
    <span class="phone-field__number{{ $isChosen ? '' : ' is-off' }}{{ $error ? ' is-invalid' : '' }}">
      <span class="phone-field__dial" aria-hidden="true" data-phone-dial>{{ $dial }}</span>
      <input type="tel" name="{{ $name }}" id="{{ $inputId }}" inputmode="tel" autocomplete="tel-national"
          value="{{ old($name) }}" maxlength="{{ \App\Support\PhoneCountry::MAX_INPUT_LENGTH }}"
          placeholder="{{ $isChosen ? '' : 'Choose a country first' }}" @disabled(! $isChosen)
          aria-describedby="{{ $describedBy }}" @if($error) aria-invalid="true" @endif data-phone-number>
    </span>
  </div>
  <p class="ds-form-error" id="{{ $inputId }}-error" data-phone-error @unless($error) hidden @endunless>{{ $error }}</p>
  <p class="ds-form-help" id="{{ $inputId }}-help" data-phone-help @if($isChosen) hidden @endif>Choose your country first. We add the code for you.</p>
</div>
@once
<script>
(function () {
  'use strict';
  // Checked when the person leaves the number and on submit, never while typing (board 9).
  function check(field) {
    var select = field.querySelector('[data-phone-country]');
    var input = field.querySelector('[data-phone-number]');
    var option = select.options[select.selectedIndex];
    var min = Number(option.getAttribute('data-min') || 0);
    var max = Number(option.getAttribute('data-max') || 0);
    var dial = (option.getAttribute('data-dial') || '').replace('+', '');
    var raw = input.value.trim();
    if (!select.value || raw === '' || raw.charAt(0) === '+' || !min) return '';
    var digits = raw.replace(/\D/g, '').replace(/^0/, '');
    if (digits.length > max && dial && digits.indexOf(dial) === 0) digits = digits.slice(dial.length);
    if (digits.length < min) return 'This number is too short for ' + select.value + '. Check the digits.';
    if (digits.length > max) return 'This number does not look like a ' + select.value + ' number. Check the country or the digits.';
    return '';
  }
  function show(field, message) {
    var input = field.querySelector('[data-phone-number]');
    var error = field.querySelector('[data-phone-error]');
    var box = field.querySelector('.phone-field__number');
    error.textContent = message;
    error.hidden = message === '';
    box.classList.toggle('is-invalid', message !== '');
    if (message) {
      input.setAttribute('aria-invalid', 'true');
      if ((input.getAttribute('aria-describedby') || '').indexOf(error.id) === -1) {
        input.setAttribute('aria-describedby', (error.id + ' ' + (input.getAttribute('aria-describedby') || '')).trim());
      }
    } else {
      input.removeAttribute('aria-invalid');
    }
  }
  document.querySelectorAll('[data-phone-field]').forEach(function (field) {
    var select = field.querySelector('[data-phone-country]');
    var input = field.querySelector('[data-phone-number]');
    var picker = field.querySelector('.phone-field__picker');
    select.addEventListener('change', function () {
      var option = select.options[select.selectedIndex];
      var chosen = select.value !== '';
      var dial = option.getAttribute('data-dial') || '';
      picker.classList.toggle('is-chosen', chosen);
      field.querySelector('[data-phone-picker-name]').textContent = chosen ? select.value : 'Country';
      field.querySelector('[data-phone-picker-code]').textContent = chosen ? (option.getAttribute('data-iso') || select.value) : '';
      field.querySelector('[data-phone-dial]').textContent = dial;
      field.querySelector('[data-phone-dial-label]').textContent = dial ? ', plus ' + dial.replace('+', '') : '';
      field.querySelector('.phone-field__number').classList.toggle('is-off', !chosen);
      field.querySelector('[data-phone-help]').hidden = chosen;
      input.disabled = !chosen;
      input.placeholder = chosen ? '' : 'Choose a country first';
      // The code changes, the digits stay, and the check runs again.
      if (input.value.trim() !== '') show(field, check(field));
    });
    input.addEventListener('blur', function () { show(field, check(field)); });
    var form = field.closest('form');
    if (form) {
      form.addEventListener('submit', function (e) {
        var message = check(field);
        show(field, message);
        if (message) {
          // Stop here, before the button shows its loading state.
          e.preventDefault();
          e.stopImmediatePropagation();
          input.focus();
        }
      });
    }
  });
})();
</script>
@endonce
