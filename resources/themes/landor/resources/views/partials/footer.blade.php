@use('Themes\Landor\Support\Landor')

@php
    $defaultColumns = [
        ['title' => 'Empresa', 'children' => [
            ['title' => 'Sobre nós', 'url' => '/sobre-nos'],
            ['title' => 'Corretores', 'url' => '/time'],
            ['title' => 'Serviços', 'url' => '/servicos'],
            ['title' => 'Empreendimentos', 'url' => '/portfolio'],
        ]],
        ['title' => 'Atendimento', 'children' => [
            ['title' => 'Blog', 'url' => '/blog'],
            ['title' => 'FAQ', 'url' => '/faq'],
            ['title' => 'Contato', 'url' => '/contato'],
            ['title' => 'Termos de uso', 'url' => '/termos-de-uso'],
        ]],
    ];

    // The template's two link columns have no titles: each menu item with children fills one column, loose links the first.
    $columns = [];
    $looseLinks = [];
    foreach (Landor::menu(! empty($footerMenuItems) ? $footerMenuItems : $defaultColumns) as $item) {
        if (! empty($item['children'])) {
            $columns[] = $item['children'];
        } else {
            $looseLinks[] = $item;
        }
    }
    if ($looseLinks) {
        array_unshift($columns, $looseLinks);
    }
    $columns = array_slice($columns, 0, 2);

    $heading = ($theme['footer_heading'] ?? null) ?: __('landor::theme.footer_heading');
    $footerText = ($theme['site_description'] ?? null) ?: __('landor::theme.footer_text');
    $buttonText = ($theme['footer_button_text'] ?? null) ?: __('landor::theme.footer_button');
    $buttonUrl = Landor::url($theme['footer_button_url'] ?? '', url('/contato'));
    $phone = trim((string) ($theme['contact_phone'] ?? ''));
    $email = trim((string) ($theme['contact_email'] ?? ''));
    $address = trim((string) ($theme['contact_address'] ?? ''));
    $socials = Landor::socialLinks($theme);
    $bigLogo = Landor::media($theme['footer_big_logo'] ?? null, '/vendor/themes/landor/img/logo/logo-big.png');
    $currentYear = date('Y');
    $copyrightText = ! empty($theme['copyright'])
        ? str_replace(['%Y', '{year}'], (string) $currentYear, $theme['copyright'])
        : "© {$currentYear} {$siteTitle}. ".__('landor::theme.all_rights');
    $newsletterAction = Route::has('contacts.public.submit') ? route('contacts.public.submit') : null;
@endphp

<footer class="tp-footer-margin br-20 fix">
    <div class="tp-footer-area tp-bg-black">
        <div class="tp-footer-top tp-footer-top-spacing tp-linear-bg">
            <div class="container">
                <div class="row tp-align-center">
                    <div class="col-xl-8 col-lg-7 col-md-7">
                        <div class="tp-section-title-wrap tp_fade_anim" data-duration=".9">
                            <h2 class="tp-section-title tp-section-title-larg tp-text-white margin-0">{{ Landor::title($heading) }}</h2>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-5 col-md-5">
                        <div class="tp-footer-top-content">
                            <div class="tp_fade_anim">
                                <p class="tp-text-white mb-30">{{ $footerText }}</p>
                            </div>
                            <div class="footer-btn tp_fade_anim" data-delay=".2" data-duration=".9" data-ease="bounce">
                                <a href="{{ $buttonUrl }}" class="tp-btn tp-btn-border tp-btn-border-white">{{ Landor::buttonInner($buttonText) }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tp-footer-main pt-80 pb-90 p-relative">
            <div class="tp-footer-shape p-absolute d-none d-md-block">
                <img src="{{ Landor::asset('img/footer/footer-shape.png') }}" alt="">
            </div>
            <div class="container z-index-2">
                <div class="row">
                    <div class="col-lg-4 col-md-5 col-sm-5">
                        <div class="tp-footer-widgets mb-30 tp_fade_anim">
                            <div class="tp-footer-cta">
                                <ul>
                                    @if($phone)<li><a href="{{ Landor::tel($phone) }}">{{ $phone }}</a></li>@endif
                                    @if($email)<li><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                                </ul>
                                @if($address)
                                    <p class="landor-footer-address">{{ $address }}</p>
                                @endif
                            </div>
                            @if($socials)
                                <div class="tp-footer-social tp-footer-social-white pt-30">
                                    <ul>
                                        @foreach($socials as $social)
                                            <li><a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Landor::social($social['icon'], 15) !!}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                    @foreach($columns as $links)
                        <div @class(['col-lg-2', 'col-md-3 col-sm-4' => $loop->first, 'col-md-4 col-sm-3' => ! $loop->first])>
                            <div @class(['tp-footer-widgets tp-footer-widgets-spacing mb-30 tp_fade_anim', 'pl-80' => $loop->first, 'pl-50' => ! $loop->first]) data-delay=".{{ $loop->iteration }}">
                                <ul>
                                    @foreach($links as $link)
                                        <li><a href="{{ $link['url'] }}" @if($link['target']) target="_blank" rel="noopener" @endif>{{ $link['title'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                    @if($newsletterAction)
                        <div class="col-lg-4">
                            <div class="tp-footer-widgets tp-footer-widgets-spacing mb-30 pl-80 tp_fade_anim" data-delay=".3">
                                <div class="tp-footer-newsletter">
                                    <h3 class="tp-footer-newsletter-deg tp-text-white">{{ __('landor::theme.newsletter_title') }}</h3>
                                    <form action="{{ $newsletterAction }}" method="post">
                                        @csrf
                                        <input type="text" name="_hp_contact_check" value="" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                                        <input type="hidden" name="name" value="{{ __('landor::theme.newsletter_name') }}">
                                        <input type="hidden" name="subject" value="{{ __('landor::theme.newsletter_subject') }}">
                                        <input type="hidden" name="content" value="{{ __('landor::theme.newsletter_content') }}">
                                        <input type="email" name="email" required maxlength="255" placeholder="{{ __('landor::theme.newsletter_placeholder') }}" aria-label="{{ __('landor::theme.newsletter_placeholder') }}">
                                        <button class="tp-btn-submit mt-20" type="submit">{{ __('landor::theme.newsletter_submit') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="landor-footer-copyright">
                    <p class="mb-0">{{ $copyrightText }}</p>
                    <div class="landor-footer-legal">
                        <a href="{{ url('/termos-de-uso') }}">{{ __('landor::theme.terms') }}</a>
                        <a href="{{ url('/privacidade') }}">{{ __('landor::theme.privacy') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tp-footer-bottom tp-bg-secoundery z-index-2">
        <div class="container">
            <div class="tp-footer-bottom-logo tp-text-center">
                <a href="{{ url('/') }}"><img data-width="1147" src="{{ $bigLogo }}" alt="{{ $siteTitle }}"></a>
            </div>
        </div>
    </div>
</footer>
