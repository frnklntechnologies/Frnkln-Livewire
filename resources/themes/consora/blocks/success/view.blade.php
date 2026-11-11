@use('Themes\Consora\Support\Consora')

<div class="tp-cn-success-ptb tp-sec-ptb pt-140 pb-110">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-cn-success-item mb-30 radius-6 p-relative" @if(! empty($props['image'])) style="{{ Consora::backgroundStyle($props['image']) }}" @endif>
                    <div class="tp-cn-success-item-content pb-200">
                        @if(! empty($props['tag']))
                            <span class="tp-cn-success-item-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-cn-success-item-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                        @if(! empty($props['buttonText']))
                            <div class="tp-fade-anim" data-delay=".5">
                                <a class="tp-btn tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '') }}">
                                    {{ Consora::buttonInner($props['buttonText']) }}
                                </a>
                            </div>
                        @endif
                    </div>
                    @if(! empty($props['statValue']))
                        <div class="tp-cn-success-item-bottom">
                            <div class="tp-cn-success-item-icon">
                                <span>{!! Consora::icon('growth', 30) !!}</span>
                            </div>
                            <div class="tp-cn-success-item-wrap">
                                <span>{{ $props['statValue'] }}</span>
                                <p>{{ Consora::lines($props['statText'] ?? '') }}</p>
                            </div>
                        </div>
                    @endif
                    <div class="tp-cn-success-item-shape">
                        <img src="{{ Consora::asset('img/consulting/success/bg-shape.png') }}" alt="">
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-cn-success-item-2 mb-30" style="{{ Consora::backgroundStyle($props['sideImage'] ?? '', '/vendor/themes/consora/img/consulting/success/thumb-1.jpg') }}">
                    <div class="tp-cn-success-item-2-shape">
                        <img src="{{ Consora::asset('img/consulting/success/shape.png') }}" alt="">
                    </div>
                    @if(! empty($props['sideTitle']) || ! empty($props['sideText']))
                        <div class="tp-cn-success-item-2-content tp-fade-anim" data-fade-from="right">
                            <span class="tp-cn-success-item-2-title">{{ $props['sideTitle'] ?? '' }}</span>
                            <p>{{ Consora::lines($props['sideText'] ?? '') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
