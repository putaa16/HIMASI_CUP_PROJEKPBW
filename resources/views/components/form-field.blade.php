@props([
    'name',
    'label',
    'type' => 'text',
    'required' => true,
    'placeholder' => null,
    'value' => null,
])

<label for="{{ $name }}">{{ $label }}</label>
<input
  id="{{ $name }}"
  name="{{ $name }}"
  type="{{ $type }}"
  value="{{ $type === 'password' ? '' : old($name, $value) }}"
  @if($placeholder) placeholder="{{ $placeholder }}" @endif
  @required($required)
  {{ $attributes }}
>
@error($name)
  <p class="salah">{{ $message }}</p>
@enderror
