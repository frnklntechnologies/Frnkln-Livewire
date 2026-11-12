@use('Themes\Landor\Support\Landor')

@php
    $body = app(\App\Services\HtmlSanitizerService::class)->sanitize((string) ($props['body'] ?? ''));
    $hasImage = ! empty($props['image']);
@endphp

<section class="tp-about-area pt-120 pb-90">
    <div class="container">
        <div class="row tp-align-center">
            <div class="{{ $hasImage ? 'col-lg-7' : 'col-xl-8 col-lg-10' }}">
                <div class="tp-section-title-wrap mb-30">
                    @if(! empty($props['tag']))
                        <span class="tp-section-sub-title mb-12 tp_fade_anim">{{ $props['tag'] }}</span>
                    @endif
                    @if(! empty($props['heading']))
                        <h2 class="tp-section-title mb-30 tp_fade_anim" data-delay=".1">{{ Landor::title($props['heading']) }}</h2>
                    @endif
                    <div class="landor-content tp_fade_anim" data-delay=".3">
                        {!! $body !!}
                    </div>
                </div>
            </div>
            @if($hasImage)
                <div class="col-lg-5">
                    <div class="mb-30 br-20 fix tp_fade_anim" data-fade-from="right">
                        <img class="w-100" src="{{ Landor::media($props['image']) }}" alt="">
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
