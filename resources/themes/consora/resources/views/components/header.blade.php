@use('Themes\Consora\Support\Consora')

@props([
    'menuItems' => [],
    'theme' => [],
    'siteTitle' => '',
])

@php
    $defaultNav = [
        ['title' => __('consora::theme.home'), 'url' => '/'],
        ['title' => 'Empresa', 'url' => '/sobre-nos', 'children' => [
            ['title' => 'Sobre nós', 'url' => '/sobre-nos'],
            ['title' => 'Time', 'url' => '/time'],
            ['title' => 'FAQ', 'url' => '/faq'],
        ]],
        ['title' => 'Serviços', 'url' => '/servicos'],
        ['title' => 'Projetos', 'url' => '/portfolio'],
        ['title' => 'Blog', 'url' => '/blog'],
        ['title' => 'Contato', 'url' => '/contato'],
    ];
    $navLinks = Consora::menu(! empty($menuItems) ? $menuItems : $defaultNav);
    $logoUrl = Consora::media($theme['site_logo'] ?? null, '/vendor/themes/consora/img/logo/citrus-logo.png');
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $address = trim((string) ($theme['contact_address'] ?? ''));
    $ctaUrl = Consora::url($theme['header_cta_url'] ?? '', url('/contato'));
    $ctaText = ($theme['header_cta_text'] ?? null) ?: __('consora::theme.get_in_touch');
    $socials = Consora::socialLinks($theme);
    $locales = ['pt_BR' => 'Português', 'en' => 'English'];
    $currentLocale = app()->getLocale();
@endphp

<header class="tp-header-height">
    <div id="header-sticky" class="tp-header-area">
        <div class="container container-1800">
            <div class="tp-cn-header-style bdrb">
                <div class="row align-items-center">
                    <div class="col-xxl-3 col-xl-3 col-6">
                        <div class="tp-header-left-side">
                            <div class="tp-header-logo">
                                <a href="{{ url('/') }}">
                                    <img data-width="130" src="{{ $logoUrl }}" alt="{{ $siteTitle }}">
                                </a>
                            </div>
                            @if(Route::has('locale.update'))
                                <div class="tp-header-lan d-none d-lg-block">
                                    <a href="#" onclick="return false;">
                                        <span>
                                            {!! Consora::icon('globe', 18) !!}
                                            {{ $locales[$currentLocale] ?? $locales['pt_BR'] }}
                                        </span>
                                    </a>
                                    <div class="tp-header-lan-content">
                                        <ul>
                                            @foreach($locales as $locale => $label)
                                                <li>
                                                    <form class="consora-locale-form" method="POST" action="{{ route('locale.update') }}">
                                                        @csrf
                                                        <input type="hidden" name="locale" value="{{ $locale }}">
                                                        <button type="submit">{{ $label }}</button>
                                                    </form>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-xxl-5 col-xl-6 d-none d-xl-block">
                        <div class="tp-header-menu tp-header-dropdown text-center">
                            <nav class="tp-mobile-menu-active" aria-label="{{ __('consora::theme.menu') }}">
                                <ul>
                                    @foreach($navLinks as $link)
                                        <li @class(['has-dropdown' => ! empty($link['children'])])>
                                            <a href="{{ $link['url'] }}" @if($link['target']) target="_blank" rel="noopener" @endif>{{ $link['title'] }}</a>
                                            @if(! empty($link['children']))
                                                <ul class="tp-submenu submenu">
                                                    @foreach($link['children'] as $child)
                                                        <li><a href="{{ $child['url'] }}" @if($child['target']) target="_blank" rel="noopener" @endif>{{ $child['title'] }}</a></li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </nav>
                        </div>
                    </div>
                    <div class="col-xxl-4 col-xl-3 col-6">
                        <div class="tp-header-action d-flex justify-content-end">
                            <a class="tp-btn tp-btn-switch-animation d-none d-xxl-block" href="{{ $ctaUrl }}">
                                {{ Consora::buttonInner($ctaText) }}
                            </a>
                            <button type="button" class="tp-header-bar tp-offcanvas-open-btn ml-25" aria-label="{{ __('consora::theme.open_menu') }}">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="9" viewBox="0 0 40 9" fill="none" aria-hidden="true">
                                        <path d="M0 0H40V1H0V0Z" fill="currentColor" />
                                        <path d="M0 8H40V9H0V8Z" fill="currentColor" />
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tp-header-bottom tp-cn-header-style d-none d-md-block">
        <div class="container container-1800">
            <div class="row justify-content-between">
                <div class="col-md-6">
                    <div class="tp-header-info">
                        @if($address)<a class="tp-line-anim" href="{{ url('/contato') }}"><span>{!! Consora::icon('location', 18) !!}</span> {{ $address }}</a>@endif
                        @if($phone)<a class="tp-line-anim" href="{{ Consora::tel($phone) }}"><span>{!! Consora::icon('phone', 18) !!}</span> {{ $phone }}</a>@endif
                    </div>
                </div>
                @if($socials)
                    <div class="col-md-6">
                        <div class="text-end">
                            <div class="tp-header-social">
                                <span>{{ __('consora::theme.follow_us_on') }}</span>
                                @foreach($socials as $social)
                                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Consora::social($social['icon']) !!}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</header>
