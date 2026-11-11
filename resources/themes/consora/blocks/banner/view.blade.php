@use('Themes\Consora\Support\Consora')

<div class="tp-cn-business-ptb tp-sec-ptb pt-80 pb-140" data-bg-color="#F6F5F2">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="tp-cn-business-item include-bg p-relative" style="{{ Consora::backgroundStyle($props['image'] ?? '', '/vendor/themes/consora/img/consulting/business/item-thumb.jpg') }}">
                    <div class="tp-cn-business-item-shape">
                        <img src="{{ Consora::asset('img/consulting/business/item-icon.png') }}" alt="">
                    </div>
                    <div class="tp-cn-business-item-content pb-60 z-index-1">
                        <h2 class="tp-section-title mb-35" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                        @if(! empty($props['buttonText']))
                            <div class="tp-cn-business-item-btn tp-fade-anim" data-delay=".5">
                                <a class="tp-btn theme-bg-color tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '') }}">
                                    {{ Consora::buttonInner($props['buttonText']) }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
