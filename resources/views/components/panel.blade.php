@props(['title' => null, 'icon' => null, 'noPadding' => false])

<section {{ $attributes->merge(['class' => 'nis-panel']) }}>
    @if($title || isset($headerActions))
        <div class="nis-panel-header">
            @if($title)
                <h2 class="nis-panel-title">
                    @if($icon)
                        <i data-lucide="{{ $icon }}" style="width:16px;height:16px;color:var(--nis-green);"></i>
                    @endif
                    <span>{{ $title }}</span>
                </h2>
            @endif
            @if(isset($headerActions))
                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif
    <div class="{{ $noPadding ? '' : 'nis-panel-body' }}">
        {{ $slot }}
    </div>
</section>
