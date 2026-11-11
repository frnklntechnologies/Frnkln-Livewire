@use('Themes\Consora\Support\Consora')

@props([
    'title' => null,
    'description' => null,
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => [],
])

@php
    $siteTitle = ($theme['site_title'] ?? null) ?: (\App\Models\Setting::getValue('theme.site_title') ?: config('app.name', 'Consora'));
    $pageTitle = $title ? "{$title} — {$siteTitle}" : ($siteTitle.' — '.__('consora::theme.tagline'));
    $siteDesc = $description ?: (($theme['site_description'] ?? null) ?: \App\Models\Setting::getValue('theme.site_description'));
    $themeFavicon = Consora::media(($theme['favicon'] ?? null) ?: \App\Models\Setting::getValue('theme.favicon'), '/vendor/themes/consora/img/logo/favicon.png');
    $isBlockPreview = request()->routeIs('pages.builder.block_preview');
    $consoraStyles = ['bootstrap.css', 'swiper-bundle.css', 'nice-select.css', 'magnific-popup.css', 'custom-animation.css', 'spacing.css', 'main.css'];
    $consoraScripts = ['vendor/jquery.js', 'bootstrap-bundle.js', 'swiper-bundle.js', 'magnific-popup.js', 'nice-select.js', 'purecounter.js', 'plugin.js', 'slider-active.js', 'main.js'];
    $consoraVersion = '1.0.0';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#01373d">
    @frnklnHead

    <title>{{ $pageTitle }}</title>
    @if($siteDesc)
        <meta name="description" content="{{ $siteDesc }}">
        <meta property="og:description" content="{{ $siteDesc }}">
    @endif
    <meta property="og:title" content="{{ $pageTitle }}">

    <link rel="icon" href="{{ $themeFavicon }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ $themeFavicon }}">

    @foreach($consoraStyles as $stylesheet)
        <link rel="stylesheet" href="{{ Consora::asset("css/{$stylesheet}") }}?v={{ $consoraVersion }}">
    @endforeach

    {{-- Alpine + Tailwind utilities (no preflight) for builder blocks and rich content. --}}
    @frnklnAssets(['resources/themes/consora/resources/js/app.js', 'resources/themes/consora/resources/css/app.css'])

    <x-critical-css />
</head>
<body class="theme-consulting {{ $isBlockPreview ? 'consora-preview' : '' }}">
    @unless($isBlockPreview)
        <div id="loading">
            <div class="loader-mask">
                <ul class="m-0 p-0 list-unstyled">
                    <li class="tp-fading-circle">
                        @for($circle = 1; $circle <= 12; $circle++)
                            <div class="tp-circle{{ $circle }} tp-circle"></div>
                        @endfor
                    </li>
                </ul>
                <h3 class="loading-title">{{ $siteTitle }}</h3>
            </div>
        </div>

        <div class="back-to-top-wrapper">
            <button id="back_to_top" type="button" class="back-to-top-btn" aria-label="{{ __('consora::theme.back_to_top') }}">
                <svg width="12" height="7" viewBox="0 0 12 7" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M11 6L6 1L1 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        </div>
    @endunless

    @unless($withoutLayout ?? false)
        @include('website::components.offcanvas', ['theme' => $theme, 'siteTitle' => $siteTitle])
        @include('website::components.header', ['menuItems' => $menuItems, 'theme' => $theme, 'siteTitle' => $siteTitle])
    @endunless

    <main>
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    @unless($withoutLayout ?? false)
        @include('website::components.footer', ['footerMenuItems' => $footerMenuItems, 'theme' => $theme, 'siteTitle' => $siteTitle])
    @endunless

    @foreach($consoraScripts as $script)
        <script src="{{ Consora::asset("js/{$script}") }}?v={{ $consoraVersion }}"></script>
    @endforeach
</body>
</html>
