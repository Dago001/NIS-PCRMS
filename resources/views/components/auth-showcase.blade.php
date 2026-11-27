@props(['compact' => false, 'badge' => 'Official Government Portal'])

@php
    $slides = [
        [
            'slug' => 'abuja-city-gate',
            'title' => 'Abuja City Gate — FCT',
            'subtitle' => 'Nigeria Immigration Service • Document Fraud Unit',
        ],
        [
            'slug' => 'nigeria-flags',
            'title' => 'Federal Republic of Nigeria',
            'subtitle' => 'Sovereign Border & Travel Document Integrity',
        ],
        [
            'slug' => 'abuja-skyline',
            'title' => 'Federal Secretariat Complex, Abuja',
            'subtitle' => 'Centralised Passport Custody & Accountability',
        ],
        [
            'slug' => 'lekki-ikoyi-bridge',
            'title' => 'Lagos International Gateway',
            'subtitle' => 'Rapid Verification, QR Tracking & Chain of Custody',
        ],
        [
            'slug' => 'heritage-fortress',
            'title' => 'Enduring Institutional Security',
            'subtitle' => 'Immutable Cryptographic Audit & Vault Governance',
        ],
    ];
@endphp

<div class="nis-auth-showcase {{ $compact ? 'is-compact' : '' }}" data-nis-showcase data-interval="5000" aria-label="Nigeria Immigration Service Visual Showcase">
    <div class="nis-showcase-slides">
        @foreach($slides as $idx => $slide)
            <figure class="nis-showcase-slide {{ $idx === 0 ? 'is-active' : '' }}" data-slide-index="{{ $idx }}">
                <picture>
                    <source srcset="{{ asset('images/auth/'.$slide['slug'].'.webp') }}" type="image/webp">
                    <img
                        src="{{ asset('images/auth/'.$slide['slug'].'.jpg') }}"
                        alt="{{ $slide['title'] }}"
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
                    <div class="nis-showcase-unit">Document Fraud Unit — NIS-PCRMS</div>
                </div>
            </div>
            <span class="nis-showcase-pill">{{ $badge }}</span>
        </div>

        <div class="nis-showcase-bottom">
            <div class="nis-showcase-caption" data-showcase-caption>
                <div class="nis-showcase-title" data-showcase-title>{{ $slides[0]['title'] }}</div>
                <div class="nis-showcase-subtitle" data-showcase-subtitle>{{ $slides[0]['subtitle'] }}</div>
            </div>

            <div class="nis-showcase-controls">
                <div class="nis-showcase-dots" role="tablist" aria-label="Select background image">
                    @foreach($slides as $idx => $slide)
                        <button
                            type="button"
                            class="nis-showcase-dot {{ $idx === 0 ? 'is-active' : '' }}"
                            data-showcase-dot="{{ $idx }}"
                            data-title="{{ $slide['title'] }}"
                            data-subtitle="{{ $slide['subtitle'] }}"
                            aria-label="Show slide {{ $idx + 1 }}: {{ $slide['title'] }}"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                        ></button>
                    @endforeach
                </div>
                <div class="nis-showcase-progress" aria-hidden="true">
                    <span class="nis-showcase-progress-bar" data-showcase-progress></span>
                </div>
            </div>

            @if(!$compact)
                <div class="nis-showcase-thumbs" aria-label="Quick image selector">
                    @foreach($slides as $idx => $slide)
                        <button
                            type="button"
                            class="nis-showcase-thumb {{ $idx === 0 ? 'is-active' : '' }}"
                            data-showcase-thumb="{{ $idx }}"
                            title="{{ $slide['title'] }}"
                            aria-label="View {{ $slide['title'] }}"
                        >
                            <picture>
                                <source srcset="{{ asset('images/auth/'.$slide['slug'].'-thumb.webp') }}" type="image/webp">
                                <img src="{{ asset('images/auth/'.$slide['slug'].'-thumb.jpg') }}" alt="" loading="lazy" decoding="async">
                            </picture>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
