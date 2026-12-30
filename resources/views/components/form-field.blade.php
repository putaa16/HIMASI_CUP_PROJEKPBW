@props([
    'name',
    'label',
    'type' => 'text',
    'required' => true,
    'placeholder' => null,
    'value' => null,
    'hint' => null,
    'inputId' => null,
])
@php
  $resolvedId = $inputId ?: $name;
@endphp

<label for="{{ $resolvedId }}">{{ $label }}</label>
@if($type === 'password')
  <div class="password-wrap">
    <input
      id="{{ $resolvedId }}"
      name="{{ $name }}"
      type="password"
      value=""
      @if($placeholder) placeholder="{{ $placeholder }}" @endif
      @required($required)
      {{ $attributes }}
    >
    <button
      type="button"
      class="password-toggle"
      data-password-toggle="{{ $resolvedId }}"
      aria-label="Tampilkan kata sandi"
      aria-pressed="false"
      title="Tampilkan / sembunyikan kata sandi"
    >
      <svg class="icon-eye-open" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
        <circle cx="12" cy="12" r="3"/>
      </svg>
      <svg class="icon-eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94"/>
        <path d="M9.9 4.24A10.94 10.94 0 0 1 12 5c7 0 11 7 11 7a21.8 21.8 0 0 1-3.17 4.35"/>
        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
        <line x1="1" y1="1" x2="23" y2="23"/>
      </svg>
    </button>
  </div>
@else
  <input
    id="{{ $resolvedId }}"
    name="{{ $name }}"
    type="{{ $type }}"
    value="{{ old($name, $value) }}"
    @if($placeholder) placeholder="{{ $placeholder }}" @endif
    @required($required)
    {{ $attributes }}
  >
@endif
@if($hint)
  <p class="field-hint">{{ $hint }}</p>
@endif
@error($name)
  <p class="salah" role="alert">{{ $message }}</p>
@enderror
