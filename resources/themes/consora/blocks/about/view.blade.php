@use('Themes\Consora\Support\Consora')

<div class="tp-cn-business-ptb tp-sec-line tp-sec-ptb pt-140 pb-70" data-bg-color="#F6F5F2">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-cn-business-thumb p-relative mb-30 tp-fade-anim" data-fade-from="left">
                    <img src="{{ Consora::media($props['image'] ?? '', '/vendor/themes/consora/img/consulting/business/thumb-1.png') }}" alt="">
                    <div class="tp-cn-business-thumb-shape">
                        <img src="{{ Consora::asset('img/consulting/business/thumb-shape.png') }}" alt="">
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-cn-business-heading mb-30">
                    @if(! empty($props['tag']))
                        <span class="tp-section-cn-sub tp-fade-anim">{{ $props['tag'] }}</span>
                    @endif
                    <h2 class="tp-section-title mb-15" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    @if(! empty($props['text']))
                        <div class="tp-fade-anim" data-delay=".5">
                            <p>{{ Consora::lines($props['text']) }}</p>
                        </div>
                    @endif
                    @if(! empty($props['buttonText']))
                        <div class="tp-cn-business-btn tp-fade-anim" data-delay=".7">
                            <a class="tp-btn tp-btn-border tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '') }}">
                                {{ Consora::buttonInner($props['buttonText']) }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
