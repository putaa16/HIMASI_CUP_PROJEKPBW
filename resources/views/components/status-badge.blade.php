@props([
    'status' => 'menunggu',
    'prefix' => null,
    'label' => null,
])
@php
    $normalized = strtolower((string) ($status instanceof \BackedEnum ? $status->value : $status));
    $cssClass = match ($normalized) {
        'lunas', 'disetujui', 'aktif', '1', 'true' => 'status-lunas',
        'gagal', 'ditolak', 'kedaluwarsa', 'nonaktif', '0', 'false' => 'status-gagal',
        default => 'status-menunggu',
    };
    $displayLabel = $label ?? match ($normalized) {
        '1', 'true' => 'Aktif',
        '0', 'false' => 'Nonaktif',
        default => ucfirst($normalized ?: 'menunggu'),
    };
@endphp
<span {{ $attributes->merge(['class' => "status {$cssClass}"]) }}>@if($prefix){{ $prefix }}: @endif{{ $displayLabel }}</span>
