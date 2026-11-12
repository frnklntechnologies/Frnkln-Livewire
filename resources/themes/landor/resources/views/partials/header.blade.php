@use('Themes\Landor\Support\Landor')

@php
    $defaultNav = [
        ['title' => __('landor::theme.home'), 'url' => '/'],
        ['title' => 'Empresa', 'url' => '/sobre-nos', 'children' => [
            ['title' => 'Sobre nós', 'url' => '/sobre-nos'],
            ['title' => 'Corretores', 'url' => '/time'],
            ['title' => 'FAQ', 'url' => '/faq'],
        ]],
        ['title' => 'Serviços', 'url' => '/servicos'],
        ['title' => 'Empreendimentos', 'url' => '/portfolio'],
        ['title' => 'Blog', 'url' => '/blog'],
        ['title' => 'Contato', 'url' => '/contato'],
    ];
    $navLinks = Landor::menu(! empty($menuItems) ? $menuItems : $defaultNav);
    // "dark": transparent header over the dark page-title/404 backdrops (white logo and links); "light": the home header.
    $isDark = ($headerStyle ?? 'light') === 'dark';
    $logoUrl = $isDark
        ? Landor::media(($theme['site_logo_light'] ?? null) ?: ($theme['site_logo_footer'] ?? null), '/vendor/themes/landor/img/logo/logo-white.png')
        : Landor::media($theme['site_logo'] ?? null, '/vendor/themes/landor/img/logo/logo-black.png');
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $ctaUrl = Landor::url($theme['header_cta_url'] ?? '', url('/contato'));
    $ctaText = ($theme['header_cta_text'] ?? null) ?: __('landor::theme.get_in_touch');
    $locales = ['pt_BR' => 'PT', 'en' => 'EN'];
    $currentLocale = app()->getLocale();
@endphp

<header @if(! $isDark) id="header-sticky" @endif @class(['tp-bg-white tp-header-transparent z-index-10' => ! $isDark])>
    <div @if($isDark) id="header-sticky" @endif @class([
        'tp-header-area',
        'container-wide' => ! $isDark,
        'tp-header-transparent sticky-black' => $isDark,
    ])>
        @if($isDark)<div class="container-wide">@endif
        <div @class(['tp-header-spacing', 'tp-header-border-gray' => ! $isDark])>
            <div class="tp-header-wrap">
                <div class="row gx-0 tp-align-center">
                    <div class="col-xl-3 col-lg-4 col-md-5 col-5">
                        <div class="tp-header-logo">
                            <a href="{{ url('/') }}"><img data-width="163" src="{{ $logoUrl }}" alt="{{ $siteTitle }}"></a>
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-2 col-md-1 col-2">
                        <div @class([
                            'tp-header-menu tp-text-center d-none d-xl-inline-block',
                            'tp-header-menu-white tp-bluer-bg' => $isDark,
                            'tp-header-menu-grey' => ! $isDark,
                        ])>
                            <nav class="tp-mobile-menu-active" aria-label="{{ __('landor::theme.menu') }}">
                                <ul>
                                    @foreach($navLinks as $link)
                                        <li @class(['has-dropdown' => ! empty($link['children'])])>
                                            <a href="{{ $link['url'] }}" @if($link['target']) target="_blank" rel="noopener" @endif>{{ $link['title'] }}</a>
                                            @if(! empty($link['children']))
                                                <ul class="sub-menu">
                                                    @foreach($link['children'] as $child)
                                                        <li><a href="{{ $child['url'] }}" @if($child['target']) target="_blank" rel="noopener" @endif><span>{{ $child['title'] }}</span></a></li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </nav>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-6 col-md-6 col-5">
                        <div class="tp-header-cta tp-flex-center tp-justify-end">
                            @if(Route::has('locale.update'))
                                <div class="landor-locale d-none d-lg-flex mr-25">
                                    @foreach($locales as $locale => $label)
                                        <form method="POST" action="{{ route('locale.update') }}">
                                            @csrf
                                            <input type="hidden" name="locale" value="{{ $locale }}">
                                            <button type="submit" @class(['is-active' => $currentLocale === $locale, 'tp-text-white' => $isDark]) aria-pressed="{{ $currentLocale === $locale ? 'true' : 'false' }}">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                            @if($phone)
                                <div class="tp-cta-phone tp-header-cta-phone mr-30 d-none d-xl-inline-block">
                                    <a class="tp-flex-center" href="{{ Landor::tel($phone) }}">
                                        <span @class(['tp-cta-phone-icon mr-10', 'tp-cta-phone-icon-white' => $isDark])>{{ Landor::phoneIcon(18) }}</span>
                                        <samp @class(['d-none d-xxl-flex', 'tp-text-white' => $isDark])>{{ $phone }}</samp>
                                    </a>
                                </div>
                            @endif
                            <div class="tp-header-cta-button d-none d-md-inline-block">
                                <a href="{{ $ctaUrl }}" @class(['tp-btn', 'tp-btn-border' => ! $isDark])>{{ Landor::buttonInner($ctaText) }}</a>
                            </div>
                            <div class="tp-header-bar d-xl-none">
                                <button type="button" @class(['header-sidebar-btn tp-offcanvas-toogle ml-10', 'landor-bar-white' => $isDark]) aria-label="{{ __('landor::theme.open_menu') }}">
                                    <span></span>
                                    <span></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($isDark)</div>@endif
    </div>
</header>
