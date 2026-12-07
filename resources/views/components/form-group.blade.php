@props([
    'label' => null,
    'name' => '',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'required' => false,
    'placeholder' => null,
    'help' => null,
    'options' => [],
    'class' => '',
    // Field attributes (approved gap G2) and the account access parts: a class for the control,
    // a link beside the label (the `aside` slot) and a Show button for passwords (G1).
    'inputClass' => '',
    'autocomplete' => null,
    'inputmode' => null,
    'autocapitalize' => null,
    'spellcheck' => null,
    'maxlength' => null,
    'readonly' => false,
    'autofocus' => false,
    'reveal' => false,
])
{{-- Other attributes (data-testid, pattern, minlength) go on the text input. --}}

@php
    $labelClass = 'ds-form-label' . ($required ? ' ds-form-label-required' : '');
    $inputClass = trim('ds-form-input' . ($error ? ' ds-form-input-error' : '') . ' ' . $inputClass);
    if ($type === 'select') {
        $inputClass .= ' ds-form-select';
    }
    if ($type === 'textarea') {
        $inputClass .= ' ds-form-textarea';
    }
    $inputId = $id ?: ($name ?: Str::slug($label ?? ''));
    $describedBy = trim(($error ? $inputId.'-error ' : '').($help ? $inputId.'-help' : ''));
    $fieldAttributes = array_filter([
        'autocomplete' => $autocomplete,
        'inputmode' => $inputmode,
        'autocapitalize' => $autocapitalize,
        'spellcheck' => $spellcheck,
        'maxlength' => $maxlength,
        'aria-describedby' => $describedBy ?: null,
        'aria-invalid' => $error ? 'true' : null,
    ], fn ($v) => $v !== null);
    // Passwords are never echoed back into the page.
    $fieldValue = $type === 'password' ? null : old($name, $value);
@endphp

<div class="ds-form-group {{ $class }}">
    @if($label && isset($aside))
        <div class="acct-label-row">
            <label for="{{ $inputId }}" class="{{ $labelClass }}">{{ $label }}</label>
            {{ $aside }}
        </div>
    @elseif($label)
        <label for="{{ $inputId }}" class="{{ $labelClass }}">{{ $label }}</label>
    @endif

    @if($type === 'select')
        <select name="{{ $name }}" id="{{ $inputId }}" class="{{ $inputClass }}"
            @foreach($fieldAttributes as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach
            {{ $required ? 'required' : '' }}>
            @if($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach($options as $key => $option)
                <option value="{{ $key }}" {{ old($name, $value) == $key ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" id="{{ $inputId }}" class="{{ $inputClass }}"
            placeholder="{{ $placeholder }}"
            @foreach($fieldAttributes as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach
            {{ $required ? 'required' : '' }}>{{ old($name, $value) }}</textarea>
    @else
        <div class="acct-field">
            <input type="{{ $type }}" name="{{ $name }}" id="{{ $inputId }}"
                @if($fieldValue !== null && $fieldValue !== '') value="{{ $fieldValue }}" @endif
                class="{{ $inputClass }}" @if($placeholder) placeholder="{{ $placeholder }}" @endif
                @foreach($fieldAttributes as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach
                @readonly($readonly) @if($autofocus) autofocus @endif
                {{ $attributes }}
                {{ $required ? 'required' : '' }}>
            @if($reveal && $type === 'password')
                <button type="button" class="acct-show" data-reveal="{{ $inputId }}" aria-controls="{{ $inputId }}" aria-pressed="false" aria-label="Show password">Show</button>
            @endif
        </div>
    @endif

    @if($error)
        <p class="ds-form-error" id="{{ $inputId }}-error">{{ $error }}</p>
    @endif
    @if($help)
        <p class="ds-form-help" id="{{ $inputId }}-help">{{ $help }}</p>
    @endif

    {{ $slot ?? '' }}
</div>
