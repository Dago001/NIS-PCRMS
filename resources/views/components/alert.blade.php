@props(['type' => 'info', 'title' => null])

@php
    $icon = match($type) {
        'success' => 'check-circle-2',
        'danger' => 'alert-octagon',
        'warning' => 'alert-triangle',
        default => 'info',
    };
@endphp

<div {{ $attributes->merge(['class' => "nis-alert nis-alert-{$type}", 'role' => 'alert']) }}>
    <i data-lucide="{{ $icon }}" style="width:18px;height:18px;flex-shrink:0;margin-top:2px;"></i>
    <div class="flex-grow-1">
        @if($title)
            <div class="fw-bold mb-1">{{ $title }}</div>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
