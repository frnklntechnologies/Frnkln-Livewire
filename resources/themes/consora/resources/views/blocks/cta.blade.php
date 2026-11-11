@use('Themes\Consora\Support\Consora')

<div class="tp-cn-cta-ptb include-bg tp-sec-ptb pt-140 pb-140" style="{{ Consora::backgroundStyle($props['image'] ?? '', '/vendor/themes/consora/img/consulting/cta/cta-bg.jpg') }}">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="tp-cn-cta-content">
                    <h2 class="tp-section-title mb-20" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    @if(! empty($props['text']))
                        <div class="tp-fade-anim">
                            <p>{{ Consora::lines($props['text']) }}</p>
                        </div>
                    @endif
                    <div class="tp-fi-partner-btn-wrap tp-fade-anim" data-delay=".5">
                        @if(! empty($props['buttonText']))
                            <a class="tp-btn tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '') }}">
                                {{ Consora::buttonInner($props['buttonText']) }}
                            </a>
                        @endif
                        @if(! empty($props['phone']))
                            <div class="tp-fi-hero-contact">
                                <a href="{{ Consora::tel($props['phone']) }}">
                                    <span>{!! Consora::icon('phone', 18) !!}</span>
                                    {{ $props['phone'] }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
