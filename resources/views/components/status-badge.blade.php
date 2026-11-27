@props(['variant' => 'neutral'])

<span {{ $attributes->merge(['class' => "nis-badge nis-badge-{$variant}"]) }}>
    {{ $slot }}
</span>
