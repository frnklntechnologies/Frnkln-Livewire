@use('Themes\Landor\Support\Landor')

@php
    $video = trim((string) ($props['video'] ?? ''));
    $videoUrl = $video !== '' && ! preg_match('#^\s*(javascript|data|vbscript):#i', $video) ? Landor::media($video) : '';
    $poster = Landor::media($props['poster'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-1.jpg');
@endphp

<section class="tp-hero-video-area tp-hero-video-spacing pb-60 fix">
    <div class="container">
        <div class="row">
            <div class="col-xl-9 col-md-8">
                <div class="tp-section-title-wrap tp-hero-video-heading mb-30">
                    <h1 class="tp-section-title tp-section-title-mid tp_fade_anim" data-delay=".3" data-duration=".9">{{ Landor::title($props['heading'] ?? '') }}</h1>
                </div>
                @if(! empty($props['buttonText']))
                    <div class="tp-hero-video-button tp_fade_anim" data-delay=".5" data-duration=".9">
                        <a href="{{ Landor::url($props['buttonUrl'] ?? '/servicos') }}" class="tp-btn">{{ Landor::buttonInner($props['buttonText']) }}</a>
                    </div>
                @endif
            </div>
            <div class="col-xl-3 col-md-4">
                <div class="tp-hero-video p-relative tp_fade_anim" data-fade-from="right" data-delay=".7" data-duration=".9">
                    @if($videoUrl !== '')
                        <video loop muted autoplay playsinline preload="metadata" poster="{{ $poster }}">
                            <source src="{{ $videoUrl }}" type="video/mp4">
                        </video>
                    @else
                        <img src="{{ $poster }}" alt="">
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
