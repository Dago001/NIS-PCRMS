@props(['label', 'value', 'sub' => null, 'tone' => 'default'])

@php
    $toneClass = match($tone) {
        'primary' => 'is-primary',
        'danger' => 'is-danger',
        'warning' => 'is-warning',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => "nis-kpi-tile {$toneClass}"]) }}>
    <div class="nis-kpi-label">{{ $label }}</div>
    <div class="nis-kpi-value">{{ number_format((int) $value) }}</div>
    @if($sub)
        <div class="nis-kpi-sub">{{ $sub }}</div>
    @endif
</div>
