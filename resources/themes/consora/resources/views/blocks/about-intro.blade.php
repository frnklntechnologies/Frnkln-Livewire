@use('Themes\Consora\Support\Consora')

@php
    $facts = Consora::items($props['facts'] ?? []);
@endphp

<div class="tp-about-ptb tp-sec-ptb pt-135 pb-110">
    <div class="container">
        <div class="row">
            <div class="col-lg-5">
                <div class="tp-about-thumb-wrap mb-30 tp-fade-anim" data-fade-from="left">
                    <img class="radius-6" src="{{ Consora::media($props['image'] ?? '', '/vendor/themes/consora/img/finance/about/about-1.jpg') }}" alt="">
                </div>
            </div>
            <div class="col-lg-7">
                <div class="tp-about-wrapper">
                    <div class="tp-fi-about-content pb-50">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title mb-20" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                        @if(! empty($props['text']))
                            <div class="tp-fade-anim" data-delay=".5">
                                <p>{{ Consora::lines($props['text']) }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="row align-items-center">
                        @if(! empty($props['secondImage']))
                            <div class="col-lg-5">
                                <div class="tp-about-thumb mb-30 tp-fade-anim" data-delay=".5" data-fade-from="left">
                                    <img class="radius-6" src="{{ Consora::media($props['secondImage']) }}" alt="">
                                </div>
                            </div>
                        @endif
                        @if($facts !== [])
                            <div class="{{ ! empty($props['secondImage']) ? 'col-lg-7' : 'col-lg-12' }}">
                                <div class="tp-about-fact-wrap tp-fade-anim" data-delay=".7">
                                    @foreach($facts as $fact)
                                        <div @class(['tp-about-fact-item', 'm-0 p-0 border-0' => $loop->last])>
                                            <h3 class="tp-about-fact-item-title">@if(is_numeric($fact['number'] ?? null))<i class="purecounter fst-normal" data-purecounter-duration="2" data-purecounter-end="{{ (int) $fact['number'] }}">{{ (int) $fact['number'] }}</i>@else{{ $fact['number'] ?? '' }}@endif{{ $fact['suffix'] ?? '' }}</h3>
                                            <p>{{ $fact['text'] ?? '' }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
