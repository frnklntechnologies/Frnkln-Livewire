@use('Themes\Landor\Support\Landor')

@php
    $phone = trim((string) (($props['phone'] ?? '') ?: \App\Models\Setting::getValue('theme.contact_phone', '')));
    $videoUrl = trim((string) ($props['videoUrl'] ?? ''));
    $videoUrl = preg_match('#^https://#i', $videoUrl) ? $videoUrl : '';
    $badges = array_values(array_filter([
        ['label' => $props['badgeLabel'] ?? '', 'value' => $props['badgeValue'] ?? '', 'primary' => true],
        ['label' => $props['secondBadgeLabel'] ?? '', 'value' => $props['secondBadgeValue'] ?? '', 'primary' => false],
    ], fn (array $badge): bool => trim((string) $badge['value']) !== ''));
@endphp

<section class="tp-about-area tp-about-spacing fix">
    <div class="container">
        <div class="tp-about-heading pb-65">
            <div class="row">
                <div class="col-xl-8 col-md-7">
                    <div class="tp-section-title-wrap tp_fade_anim" data-duration=".9">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub-title mb-12">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title">{{ Landor::title($props['heading'] ?? '') }}</h2>
                    </div>
                </div>
                @if($badges)
                    <div class="col-xl-4 col-md-5">
                        <div class="tp-about-badge-wrap tp-flex-center tp-justify-end pt-15">
                            @foreach($badges as $badge)
                                <div @class([
                                    'tp-about-badge tp-text-center',
                                    'tp-bg-orange tp-about-badge-right' => $badge['primary'],
                                    'tp-bg-gray tp-about-badge-opacity' => ! $badge['primary'],
                                ])>
                                    <div class="tp-about-badge-content">
                                        <span @class(['tp-text-white' => $badge['primary'], 'tp-text-body' => ! $badge['primary']])>+<span>{{ $badge['label'] }}</span></span>
                                        <h3 @class(['tp-about-badge-title', 'tp-text-white' => $badge['primary'], 'tp-text-body' => ! $badge['primary']])>{{ $badge['value'] }}</h3>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-about-video tp-flex-center tp_fade_anim" data-delay=".3" data-duration=".9">
                    <div class="tp-about-thumb flex-auto anim-zoomin-wrap">
                        <img class="anim-zoomin" src="{{ Landor::media($props['image'] ?? '', '/vendor/themes/landor/img/about/about-thumb.jpg') }}" alt="">
                    </div>
                    @if($videoUrl !== '' || ! empty($props['videoTitle']))
                        <div class="tp-about-video-main tp-text-center tp-w-100">
                            @if($videoUrl !== '')
                                <a href="{{ $videoUrl }}" class="tp-about-play pulse-animation popup-video" aria-label="{{ __('landor::theme.play_video') }}">
                                    <svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M15 8.66028L0 17.3205L0 2.38419e-05L15 8.66028Z" fill="currentcolor"/></svg>
                                </a>
                            @endif
                            @if(! empty($props['videoTitle']))
                                <h3 class="tp-about-play-title pt-40">{{ Landor::lines($props['videoTitle']) }}</h3>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-about-content pl-50 ml-35">
                    <div class="tp-about-deg tp-about-deg-border pb-65 mb-35 tp_fade_anim" data-duration=".9" data-delay=".1">
                        @if(! empty($props['text']))
                            <p class="mb-30">{{ $props['text'] }}</p>
                        @endif
                        @if(! empty($props['highlight']))
                            <h4 class="tp-about-border-text p-relative">{{ $props['highlight'] }}</h4>
                        @endif
                    </div>
                    @if(! empty($props['ctaText']) || $phone !== '')
                        <div class="row tp-align-center tp_fade_anim" data-duration=".9" data-delay=".3">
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
                        <div class="tp-about-btn pt-40 tp_fade_anim" data-duration=".9" data-delay=".3" data-ease="bounce">
                            <a href="{{ Landor::url($props['buttonUrl'] ?? '/sobre-nos') }}" class="tp-btn">{{ Landor::buttonInner($props['buttonText']) }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
