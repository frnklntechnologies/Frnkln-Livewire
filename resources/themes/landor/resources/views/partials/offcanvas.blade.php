@use('Themes\Landor\Support\Landor')

@php
    $logoUrl = Landor::media($theme['site_logo'] ?? null, '/vendor/themes/landor/img/logo/logo-black.png');
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $email = trim((string) ($theme['contact_email'] ?? ''));
    $intro = ($theme['site_description'] ?? null) ?: __('landor::theme.offcanvas_text');
    $socials = Landor::socialLinks($theme);
    $gallery = array_map(fn (int $index): string => Landor::asset("img/project/project-gullary-{$index}.jpg"), [1, 2, 3, 1]);
@endphp

<section class="tp-offcanvas" aria-label="{{ __('landor::theme.menu') }}">
    <div class="tp-offcanvas-wrapper">
        <div class="tp-offcanvas-header d-flex align-items-center justify-content-between mb-40">
            <div class="tp-offcanvas-logo">
                <a href="{{ url('/') }}"><img data-width="163" src="{{ $logoUrl }}" alt="{{ $siteTitle }}"></a>
            </div>
            <div class="tp-offcanvas-button">
                <button type="button" class="tp-offcanvas-button-close tp-offcanvas-close-toggle" aria-label="{{ __('landor::theme.close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
        </div>
        {{-- Filled by the template's main.js with a copy of the desktop menu. --}}
        <div class="tp-offcanvas-menu mb-30">
            <nav></nav>
        </div>
        <div class="tp-offcanvas-content mb-30">
            <h3 class="tp-offcanvas-title mb-7">{{ __('landor::theme.offcanvas_title') }}</h3>
            <p class="m-0">{{ $intro }}</p>
        </div>
        <div class="tp-offcanvas-gallery mb-30">
            @foreach($gallery as $image)
                <a class="popup-image" href="{{ $image }}"><img src="{{ $image }}" alt=""></a>
            @endforeach
        </div>
        @if($phone || $email)
            <div class="tp-offcanvas-cta mb-30">
                <h3 class="tp-offcanvas-title mb-7">{{ __('landor::theme.information') }}</h3>
                <ul>
                    @if($phone)<li><a href="{{ Landor::tel($phone) }}">{{ $phone }}</a></li>@endif
                    @if($email)<li><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                </ul>
            </div>
        @endif
        @if($socials)
            <div class="tp-offcanvas-contect-social">
                <ul>
                    @foreach($socials as $social)
                        <li><a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Landor::social($social['icon'], 15) !!}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
<div class="tp-offcanvas-overlay"></div>
