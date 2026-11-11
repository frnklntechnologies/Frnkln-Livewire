@use('Themes\Consora\Support\Consora')

@props([
    'footerMenuItems' => [],
    'theme' => [],
    'siteTitle' => '',
])

@php
    $defaultColumns = [
        ['title' => 'Empresa', 'children' => [
            ['title' => 'Sobre nós', 'url' => '/sobre-nos'],
            ['title' => 'Time', 'url' => '/time'],
            ['title' => 'Projetos', 'url' => '/portfolio'],
            ['title' => 'Blog', 'url' => '/blog'],
        ]],
        ['title' => 'Serviços', 'children' => [
            ['title' => 'Consultoria financeira', 'url' => '/servicos'],
            ['title' => 'Auditoria e conformidade', 'url' => '/servicos'],
            ['title' => 'Dados e IA', 'url' => '/servicos'],
            ['title' => 'FAQ', 'url' => '/faq'],
        ]],
    ];

    $columns = [];
    $looseLinks = [];
    foreach (Consora::menu(! empty($footerMenuItems) ? $footerMenuItems : $defaultColumns) as $item) {
        if (! empty($item['children'])) {
            $columns[] = ['title' => $item['title'], 'links' => $item['children']];
        } else {
            $looseLinks[] = $item;
        }
    }
    if ($looseLinks) {
        array_unshift($columns, ['title' => $siteTitle, 'links' => $looseLinks]);
    }
    $columns = array_slice($columns, 0, 3);
    $menuColumnClass = count($columns) >= 3 ? 'col-xl-2 col-md-4 col-sm-6' : 'col-xl-3 col-md-6 col-sm-6';

    $footerLogo = Consora::media(($theme['site_logo_footer'] ?? null) ?: ($theme['site_logo'] ?? null), '/vendor/themes/consora/img/logo/citrus-logo-white.png');
    $footerText = ($theme['site_description'] ?? null) ?: __('consora::theme.footer_text');
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $address = trim((string) ($theme['contact_address'] ?? ''));
    $socials = Consora::socialLinks($theme);
    $currentYear = date('Y');
    $copyrightText = ! empty($theme['copyright'])
        ? str_replace(['%Y', '{year}'], (string) $currentYear, $theme['copyright'])
        : "© {$currentYear} {$siteTitle}. ".__('consora::theme.all_rights');
    $newsletterAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
@endphp

<footer>
    <div class="tp-footer-2-area tp-footer-2-style fix z-index-1 pt-100" data-bg-color="#01373D">
        <div class="tp-footer-2-shape">
            @include('website::components.footer-shape')
        </div>
        @if($newsletterAction)
            <div class="tp-footer-2-top">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-6">
                            <div class="tp-footer-2-newsletter">
                                <div class="tp-footer-2-newsletter-icon">
                                    <span>@include('website::components.bell-icon')</span>
                                </div>
                                <div class="tp-footer-2-newsletter-content">
                                    <span>{{ __('consora::theme.newsletter_title') }}</span>
                                    <p>{{ __('consora::theme.newsletter_text') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-lg-end">
                                <form class="tp-footer-2-newsletter-input" action="{{ $newsletterAction }}" method="post">
                                    @csrf
                                    <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                                    <input type="hidden" name="name" value="{{ __('consora::theme.newsletter_name') }}">
                                    <input type="hidden" name="subject" value="{{ __('consora::theme.newsletter_subject') }}">
                                    <input type="hidden" name="content" value="{{ __('consora::theme.newsletter_content') }}">
                                    <input type="email" name="email" required maxlength="255" placeholder="{{ __('consora::theme.newsletter_placeholder') }}" aria-label="{{ __('consora::theme.newsletter_placeholder') }}">
                                    <button type="submit" aria-label="{{ __('consora::theme.newsletter_submit') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                            <path d="M0.75 6.75H12.75M12.75 6.75L6.75 0.75M12.75 6.75L6.75 12.75" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <div class="container">
            <div class="tp-footer-widget-wrap">
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-sm-6">
                        <div class="tp-footer-widget footer-col-6-1 mb-90">
                            <div class="tp-footer-logo mb-35">
                                <a href="{{ url('/') }}">
                                    <img data-width="130" src="{{ $footerLogo }}" alt="{{ $siteTitle }}">
                                </a>
                            </div>
                            <div class="tp-footer-text mb-30">
                                <p>{{ $footerText }}</p>
                            </div>
                            @if($socials)
                                <div class="tp-footer-widget-social">
                                    @foreach($socials as $social)
                                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Consora::social($social['icon']) !!}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                    @foreach($columns as $column)
                        <div class="{{ $menuColumnClass }}">
                            <div class="tp-footer-widget mb-90">
                                <h4 class="tp-footer-widget-title">{{ $column['title'] }}</h4>
                                <div class="tp-footer-widget-menu">
                                    <ul>
                                        @foreach($column['links'] as $link)
                                            <li><a class="tp-line-anim" href="{{ $link['url'] }}" @if($link['target']) target="_blank" rel="noopener" @endif>{{ $link['title'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <div class="col-xl-3 col-md-4 col-sm-6">
                        <div class="tp-footer-widget mb-60">
                            <div class="tp-footer-contact-wrap">
                                @if($address)
                                    <h4 class="tp-footer-widget-title">{{ __('consora::theme.location') }}</h4>
                                    <span class="tp-footer-contact-location"><a href="{{ url('/contato') }}">{{ $address }}</a></span>
                                @endif
                                @if($phone)
                                    <h4 class="tp-footer-widget-title">{{ __('consora::theme.contact_us') }}</h4>
                                    <a class="tp-footer-contact-tel d-inline-block mb-35 tp-line-anim" href="{{ Consora::tel($phone) }}">{{ $phone }}</a>
                                @endif
                                <img src="{{ Consora::asset('img/finance/cta/footer-map-2.png') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tp-footer-copyright-area">
            <div class="container">
                <div class="tp-footer-copyright-border pt-30 pb-10">
                    <div class="row align-items-center">
                        <div class="col-xl-4 col-lg-5 col-md-6">
                            <div class="tp-footer-copyright-text text-center text-md-start pb-20">
                                <p class="mb-0">{{ $copyrightText }}</p>
                            </div>
                        </div>
                        <div class="col-xl-8 col-lg-7 col-md-6">
                            <div class="tp-footer-copyright-link d-flex justify-content-center justify-content-md-end pb-20">
                                <a href="{{ url('/termos-de-uso') }}">{{ __('consora::theme.terms') }}</a>
                                <a href="{{ url('/privacidade') }}">{{ __('consora::theme.privacy') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
