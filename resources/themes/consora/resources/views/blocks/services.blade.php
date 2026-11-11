@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-cn-service-ptb tp-sec-ptb pt-140 pb-110">
    <div class="container">
        <div class="row">
            <div class="col-lg-5">
                <div class="tp-cn-service-heading mb-30">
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
                        <div class="tp-cn-service-btn tp-fade-anim" data-delay=".7">
                            <a class="tp-btn tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '') }}">
                                {{ Consora::buttonInner($props['buttonText']) }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-7">
                @foreach($items as $item)
                    @php $itemUrl = Consora::url($item['url'] ?? ''); @endphp
                    <div class="tp-cn-service-item mb-25 p-relative d-flex align-items-center justify-content-center justify-content-md-between">
                        <div class="tp-cn-service-item-content">
                            <div class="tp-cn-service-item-icon">
                                <span>{!! Consora::icon($item['icon'] ?? null, 30) !!}</span>
                            </div>
                            <h3 class="tp-cn-service-item-title">
                                <a class="tp-line-anim" href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                            </h3>
                            <p>{{ Consora::lines($item['text'] ?? '') }}</p>
                            @if(! empty($item['linkText']))
                                <div class="tp-cn-service-item-btn">
                                    <a class="tp-btn tp-btn-border tp-btn-switch-animation" href="{{ $itemUrl }}">
                                        {{ Consora::buttonInner($item['linkText']) }}
                                    </a>
                                </div>
                            @endif
                        </div>
                        @if(! empty($item['image']))
                            <div class="tp-cn-service-item-thumb">
                                <div class="tp-cn-service-item-thumb-{{ ($loop->index % 3) + 1 }}">
                                    <img src="{{ Consora::media($item['image']) }}" alt="{{ $item['title'] ?? '' }}">
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
