@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
    $hasHeading = ! empty($props['tag']) || ! empty($props['heading']) || ! empty($props['buttonText']);
@endphp

<section class="tp-services-area tp-services-spacing-4 fix">
    <div class="container">
        @if($hasHeading)
            <div class="tp-services-heading">
                <div class="row">
                    <div class="col-md-7 col-sm-10">
                        <div class="tp-section-title-wrap">
                            @if(! empty($props['tag']))
                                <span class="tp-section-sub-title mb-15 tp_fade_anim" data-duration=".9">{{ $props['tag'] }}</span>
                            @endif
                            @if(! empty($props['heading']))
                                <h2 class="tp-section-title tp_fade_anim" data-duration=".9" data-delay=".2">{{ Landor::title($props['heading']) }}</h2>
                            @endif
                        </div>
                        @if(! empty($props['buttonText']))
                            <div class="tp-services-btn-2 pt-40 tp_fade_anim" data-duration=".9" data-delay=".4" data-ease="bounce">
                                <a href="{{ Landor::url($props['buttonUrl'] ?? '/contato') }}" class="tp-btn">{{ Landor::buttonInner($props['buttonText']) }}</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
        <div class="row tpservices2__up tp-justify-center tp-align-center">
            @foreach($items as $item)
                @php($itemUrl = Landor::url($item['url'] ?? '', ''))
                <div class="col-lg-4 col-md-10 col-sm-10 tp_fade_anim" data-duration=".9" data-delay=".{{ ($loop->index % 3) + 1 }}">
                    <div class="tpservices2 p-relative mb-30">
                        <div class="tpservices2__thumb br-15 mb-40">
                            <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/services/services-2-img-1.jpg') }}" alt="{{ $item['title'] ?? '' }}">
                        </div>
                        <div class="tpservices2__main">
                            <div class="tpservices2__icon mb-25">
                                {!! Landor::icon($item['icon'] ?? 'building', 40) !!}
                            </div>
                            <div class="tpservices2__content">
                                <h3 class="tpservices2__title tp-fs-24 mb-10">
                                    @if($itemUrl !== '')
                                        <a href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                                    @else
                                        {{ $item['title'] ?? '' }}
                                    @endif
                                </h3>
                                <p class="tp-text-black">{{ $item['text'] ?? '' }}</p>
                            </div>
                        </div>
                        @if($itemUrl !== '')
                            <div class="tpservices2__link">
                                <a href="{{ $itemUrl }}" class="tpservices2__btn" aria-label="{{ $item['title'] ?? '' }}">{{ Landor::arrow(22) }}</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
