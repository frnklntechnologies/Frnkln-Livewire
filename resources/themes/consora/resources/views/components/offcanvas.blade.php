@use('Themes\Consora\Support\Consora')

@props([
    'theme' => [],
    'siteTitle' => '',
])

@php
    $logoUrl = Consora::media($theme['site_logo'] ?? null, '/vendor/themes/consora/img/logo/citrus-logo.png');
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $email = trim((string) ($theme['contact_email'] ?? ''));
    $address = trim((string) ($theme['contact_address'] ?? ''));
    $intro = ($theme['site_description'] ?? null) ?: __('consora::theme.offcanvas_text');
    $socials = Consora::socialLinks($theme);
@endphp

<div class="tp-offcanvas-area">
    <div class="tp-offcanvas-wrapper">
        <div class="tp-offcanvas-top d-flex align-items-center justify-content-between">
            <div class="tp-offcanvas-logo">
                <a href="{{ url('/') }}">
                    <img class="logo-1" data-width="120" src="{{ $logoUrl }}" alt="{{ $siteTitle }}">
                </a>
            </div>
            <div class="tp-offcanvas-close">
                <button type="button" class="tp-offcanvas-close-btn" aria-label="{{ __('consora::theme.close') }}">
                    <svg width="37" height="38" viewBox="0 0 37 38" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M9.19141 9.80762L27.5762 28.1924" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M9.19141 28.1924L27.5762 9.80761" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </div>
        <div class="tp-offcanvas-main">
            <div class="tp-offcanvas-content d-none d-xl-block">
                <h3 class="tp-offcanvas-title">{{ __('consora::theme.hello') }}</h3>
                <p>{{ $intro }}</p>
            </div>
            {{-- Filled by the template's main.js with a copy of the desktop menu. --}}
            <div class="tp-offcanvas-menu d-xl-none">
                <nav></nav>
            </div>
            <div class="tp-offcanvas-contact">
                <h3 class="tp-offcanvas-title sm">{{ __('consora::theme.information') }}</h3>
                <ul>
                    @if($phone)<li><a href="{{ Consora::tel($phone) }}">{{ $phone }}</a></li>@endif
                    @if($email)<li><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                    @if($address)<li><a href="{{ url('/contato') }}">{{ $address }}</a></li>@endif
                </ul>
            </div>
            @if($socials)
                <div class="tp-offcanvas-social">
                    <h3 class="tp-offcanvas-title sm">{{ __('consora::theme.follow_us') }}</h3>
                    <ul>
                        @foreach($socials as $social)
                            <li><a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Consora::social($social['icon'], 16) !!}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
<div class="body-overlay"></div>
