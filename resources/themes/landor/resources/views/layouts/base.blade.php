@use('Themes\Landor\Support\Landor')
@use('Frnkln\Facades\Theme')

{{--
    Landor document skeleton. Pages extend a layout of their template (layouts.default, layouts.without-layout),
    which extend this one. Data shared by every theme view ($theme, $menuItems, $footerMenuItems, $siteTitle)
    comes from the core view composer; stylesheets and scripts are declared in LandorTheme::assets() and
    printed by @themeHead / @themeFooter together with the theme option variables and the custom code.
--}}
@php
    $title ??= null;
    $description ??= null;
    $withoutLayout = (bool) ($withoutLayout ?? Theme::get('withoutLayout', false));
    $headerStyle = $headerStyle ?? Theme::get('headerStyle', 'light');
    $pageTitle = $title ? "{$title} — {$siteTitle}" : ($siteTitle.' — '.__('landor::theme.tagline'));
    $siteDesc = $description ?: ($theme['site_description'] ?? null);
    $themeFavicon = Landor::media($theme['favicon'] ?? null, '/vendor/themes/landor/img/logo/favicon.png');
    $isBlockPreview = request()->routeIs('pages.builder.block_preview');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#000000">
    @frnklnHead

    <title>{{ $pageTitle }}</title>
    @if($siteDesc)
        <meta name="description" content="{{ $siteDesc }}">
        <meta property="og:description" content="{{ $siteDesc }}">
    @endif
    <meta property="og:title" content="{{ $pageTitle }}">
    @stack('theme-head')

    <link rel="icon" href="{{ $themeFavicon }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ $themeFavicon }}">

    @themeHead

    {{-- Alpine + Tailwind utilities (no preflight) for builder blocks and rich content. --}}
    @frnklnAssets(['resources/themes/landor/resources/js/app.js', 'resources/themes/landor/resources/css/app.css'])

    <x-critical-css />
</head>
<body class="{{ Theme::bodyClass('landor-theme '.($isBlockPreview ? 'landor-preview' : 'tp-magic-cursor')) }}">
    @unless($isBlockPreview)
        @unless($withoutLayout)
            @include('theme::partials.header', ['headerStyle' => $headerStyle])
        @endunless

        <div id="loading" aria-hidden="true">
            <div id="loading-center">
                <div id="loading-center-absolute">
                    <div class="object" id="object_four"></div>
                    <div class="object" id="object_three"></div>
                    <div class="object" id="object_two"></div>
                    <div class="object" id="object_one"></div>
                </div>
            </div>
        </div>

        <div id="magic-cursor" class="cursor-black-bg" aria-hidden="true">
            <div id="ball"></div>
        </div>

        <div class="back-to-top-wrapper">
            <button id="back_to_top" type="button" class="back-to-top-btn" aria-label="{{ __('landor::theme.back_to_top') }}">
                <svg width="12" height="7" viewBox="0 0 12 7" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M11 6L6 1L1 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
        </div>

        @unless($withoutLayout)
            @include('theme::partials.offcanvas')
        @endunless
    @endunless

    {{-- ScrollSmoother wraps the page content; the builder preview iframe renders it without smoothing. --}}
    <div @unless($isBlockPreview) id="smooth-wrapper" @endunless>
        <div @unless($isBlockPreview) id="smooth-content" @endunless>
            <main>
                @yield('content')
            </main>

            @unless($withoutLayout || $isBlockPreview)
                @include('theme::partials.footer')
            @endunless
        </div>
    </div>

    @themeFooter
</body>
</html>
