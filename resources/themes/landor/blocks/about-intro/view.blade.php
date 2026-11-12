@use('Themes\Landor\Support\Landor')

@php
    $phone = trim((string) (($props['phone'] ?? '') ?: \App\Models\Setting::getValue('theme.contact_phone', '')));
    $person = trim((string) ($props['personImage'] ?? ''));
@endphp

<section class="tp-about-area tp-about-spacing-3 p-relative fix">
    <div class="tp-about-shape-home p-absolute d-none d-md-block">
        <img src="{{ Landor::asset('img/about/about-shape-home.png') }}" alt="">
    </div>
    <div class="container">
        @if(! empty($props['heading']))
            <div class="tp-about-heading pb-70 tp-text-center reval-line">
                <h2 class="tp-section-title margin-0">{{ Landor::title($props['heading']) }}</h2>
            </div>
        @endif
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-about-image br-20 p-relative">
                    <div class="anim-zoomin-wrap br-20">
                        <img class="anim-zoomin" src="{{ Landor::media($props['image'] ?? '', '/vendor/themes/landor/img/about/about-thumb-2.jpg') }}" alt="">
                    </div>
                    @if($person !== '')
                        <img class="tp-about-shape-parson p-absolute tp_fade_anim" data-delay=".2" data-duration=".9" src="{{ Landor::media($person) }}" alt="">
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-about-content tp-about-content-2 pl-50 ml-35">
                    <div class="tp-about-deg tp-about-deg-2 tp-about-deg-border pb-65 mb-35 tp_fade_anim" data-duration=".9" data-delay=".3">
                        @if(! empty($props['text']))
                            <p class="mb-30">{{ $props['text'] }}</p>
                        @endif
                        @if(! empty($props['highlight']))
                            <h3 class="tp-about-border-text p-relative">{{ $props['highlight'] }}</h3>
                        @endif
                    </div>
                    @if(! empty($props['ctaText']) || $phone !== '')
                        <div class="row tp-align-center tp_fade_anim" data-duration=".9" data-delay=".4">
                            <div class="col-md-6">
                                <p class="tp-about-cta-deg">{{ $props['ctaText'] ?? '' }}</p>
                            </div>
                            @if($phone !== '')
                                <div class="col-md-6">
                                    <div class="tp-cta-phone tp-cta-phone-mid">
                                        <a class="tp-flex-center" href="{{ Landor::tel($phone) }}">
                                            <span class="tp-cta-phone-icon tp-cta-phone-icon-mid mr-10">{{ Landor::phoneIcon() }}</span>
                                            {{ $phone }}
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                    @if(! empty($props['buttonText']))
                        <div class="tp-about-btn tp-about-btn-2 pt-40 tp_fade_anim" data-duration=".9" data-delay=".4" data-ease="bounce">
                            <a href="{{ Landor::url($props['buttonUrl'] ?? '/contato') }}" class="tp-btn">{{ Landor::buttonInner($props['buttonText']) }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
