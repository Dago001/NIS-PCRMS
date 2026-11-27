@props(['compact' => false])

@php
    $slides = [
        ['slug' => 'abuja-city-gate', 'alt' => 'Abuja City Gate'],
        ['slug' => 'nigeria-flags', 'alt' => 'Nigerian National Flags'],
        ['slug' => 'abuja-skyline', 'alt' => 'Federal Secretariat Complex, Abuja'],
        ['slug' => 'lekki-ikoyi-bridge', 'alt' => 'Lekki-Ikoyi Link Bridge, Lagos'],
        ['slug' => 'heritage-fortress', 'alt' => 'Heritage Landmark'],
    ];
@endphp

<div class="nis-auth-showcase {{ $compact ? 'is-compact' : '' }}" data-nis-showcase data-interval="5000" aria-label="Nigeria Immigration Service">
    <div class="nis-showcase-slides">
        @foreach($slides as $idx => $slide)
            <figure class="nis-showcase-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                <picture>
                    <source srcset="{{ asset('images/auth/'.$slide['slug'].'.webp') }}" type="image/webp">
                    <img
                        src="{{ asset('images/auth/'.$slide['slug'].'.jpg') }}"
                        alt="{{ $slide['alt'] }}"
                        loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                        decoding="async"
                        fetchpriority="{{ $idx === 0 ? 'high' : 'low' }}"
                    >
                </picture>
            </figure>
        @endforeach
    </div>

    <div class="nis-showcase-scrim" aria-hidden="true"></div>

    <div class="nis-showcase-content">
        <div class="nis-showcase-top">
            <div class="nis-showcase-brand">
                <picture>
                    <source srcset="{{ asset('images/nis-logo.webp') }}" type="image/webp">
                    <img src="{{ asset('images/nis-logo.png') }}" alt="Nigeria Immigration Service Logo" class="nis-logo-img nis-logo-md" width="44" height="44">
                </picture>
                <div>
                    <div class="nis-showcase-org">Nigeria Immigration Service</div>
                    <div class="nis-showcase-unit">Document Fraud Unit - NIS-PCRMS</div>
                </div>
            </div>
        </div>

        <div class="nis-showcase-bottom">
            <div class="nis-showcase-controls">
                <div class="nis-showcase-dots" role="tablist" aria-label="Slide selector">
                    @foreach($slides as $idx => $slide)
                        <button
                            type="button"
                            class="nis-showcase-dot {{ $idx === 0 ? 'is-active' : '' }}"
                            data-showcase-dot="{{ $idx }}"
                            aria-label="Slide {{ $idx + 1 }}"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                        ></button>
                    @endforeach
                </div>
                <div class="nis-showcase-progress" aria-hidden="true">
                    <span class="nis-showcase-progress-bar" data-showcase-progress></span>
                </div>
            </div>
        </div>
    </div>
</div>
