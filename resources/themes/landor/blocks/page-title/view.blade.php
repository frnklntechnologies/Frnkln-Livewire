@use('Themes\Landor\Support\Landor')

@php
    $title = Landor::plain($props['title'] ?? '');
    $trail = Landor::plain($props['trail'] ?? '') ?: \Illuminate\Support\Str::limit($title, 60);
    // Variants (block.json): "image" (photo backdrop, the template's default) or "solid" (plain dark backdrop).
    $isSolid = ($props['variant'] ?? 'image') === 'solid';
    $background = $isSolid ? '' : Landor::background($props['image'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-4.jpg');
@endphp

<section @class(['tp-breadcrumb-area p-relative', 'tp-bg tp-overlay' => ! $isSolid, 'tp-bg-black landor-breadcrumb-solid' => $isSolid])
    @unless($isSolid) data-background="{{ $background }}" style="background-image: url('{{ $background }}');" @endunless>
    <div class="tp-breadcrumb-shape p-absolute">
        <img src="{{ Landor::asset('img/breadcrumb/breadcrumb-shape.png') }}" alt="">
    </div>
    <div class="container">
        <div class="tp-breadcrumb pb-50">
            <nav class="tp-breadcrumb-menu tp-flex-center mb-15 pt-35" aria-label="{{ __('landor::theme.breadcrumb') }}">
                <span><a href="{{ url('/') }}">{{ __('landor::theme.home') }}</a></span>
                <span class="tp-breadcrumb-dvdr" aria-hidden="true">-</span>
                <span>{{ $trail }}</span>
            </nav>
            <h1 class="tp-breadcrumb-title tp-text-white margin-0">{{ $title }}</h1>
            @if(! empty($props['subtitle']))
                <p class="landor-breadcrumb-subtitle">{{ Landor::lines($props['subtitle']) }}</p>
            @endif
        </div>
    </div>
</section>
