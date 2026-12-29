{{-- Reusable Bespoke Studio Hero Banner with Local Artwork + Optional GPU WebGL 3D Sculpture --}}
@php
    $heroImage = $heroImage ?? '/media/rok-vault.jpg';
    $eyebrow = $eyebrow ?? 'RoK Joki Studio';
    $title = $title ?? 'Dashboard';
    $subtitle = $subtitle ?? '';
    $shape3d = $shape3d ?? null; // 'toroid' | 'crystal' | 'liquid' | null
    $mood3d = $mood3d ?? 'calm';
    $canvasId = $canvasId ?? ('rok3d_' . substr(md5($title), 0, 6));
@endphp

<header class="rs-studio-hero">
    <img src="{{ $heroImage }}" alt="" class="rs-hero-bg" loading="eager">
    <div class="rs-cinema-sheen" aria-hidden="true"></div>
    <div class="rs-hero-inner">
        <div class="rs-hero-copy">
            <div class="rs-hero-eyebrow">
                <span class="rs-live-dot" aria-hidden="true"></span>
                <span>{{ $eyebrow }}</span>
            </div>
            <h1 class="rs-hero-title">{{ $title }}</h1>
            @if($subtitle)
                <p class="rs-hero-sub">{{ $subtitle }}</p>
            @endif
            @if(!empty($actionsHtml))
                <div class="rs-hero-actions mt-3">{!! $actionsHtml !!}</div>
            @endif
        </div>

        <div class="d-flex align-items-center gap-3 ms-auto flex-wrap">
            @if(!empty($rightHtml))
                <div class="rs-hero-actions">{!! $rightHtml !!}</div>
            @endif
            @if($shape3d)
                <div class="rs-hero-3d-wrap d-none d-md-block" data-3d-scope title="Geser untuk memutar 360° · Klik untuk pulsa">
                    <canvas id="{{ $canvasId }}" data-rois-webgl data-shape="{{ $shape3d }}" data-mood="{{ $mood3d }}" aria-label="Model 3D interaktif {{ $title }}"></canvas>
                    <div class="rs-3d-switcher">
                        <button type="button" data-3d-shape="toroid" data-3d-target="{{ $canvasId }}" class="{{ $shape3d === 'toroid' ? 'is-active' : '' }}">Toroid</button>
                        <button type="button" data-3d-shape="crystal" data-3d-target="{{ $canvasId }}" class="{{ $shape3d === 'crystal' ? 'is-active' : '' }}">Crystal</button>
                        <button type="button" data-3d-shape="liquid" data-3d-target="{{ $canvasId }}" class="{{ $shape3d === 'liquid' ? 'is-active' : '' }}">Liquid</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
