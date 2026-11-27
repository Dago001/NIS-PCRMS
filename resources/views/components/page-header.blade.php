@props(['title', 'subtitle' => null])

<div class="nis-page-header">
    <div>
        <h1 class="nis-page-title">{{ $title }}</h1>
        @if($subtitle)
            <p class="nis-page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="nis-page-actions">
            {{ $actions }}
        </div>
    @endif
</div>
