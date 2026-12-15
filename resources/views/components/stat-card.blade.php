@props([
    'title',
    'value',
])
<div {{ $attributes->merge(['class' => 'metric']) }}>
  <strong>{{ $value }}</strong>
  <span>{{ $title }}</span>
</div>
