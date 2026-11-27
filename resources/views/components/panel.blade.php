@props(['title' => null, 'icon' => null, 'noPadding' => false])

<section {{ $attributes->merge(['class' => 'nis-panel']) }}>
    @if($title || isset($headerActions))
        <div class="nis-panel-header">
            @if($title)
                <h2 class="nis-panel-title">{{ $title }}</h2>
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
