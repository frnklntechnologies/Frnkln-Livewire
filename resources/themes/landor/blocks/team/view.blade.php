@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
@endphp

<section class="tp-team-area tp-team-spacing fix z-index-2">
    <div class="container">
        <div class="tp-team-heading mb-45">
            <div class="row tp-align-end">
                <div class="col-md-8">
                    <div class="tp-section-title-wrap tp_fade_anim" data-duration=".9">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub-title mb-12">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title margin-0">{{ Landor::title($props['heading'] ?? '') }}</h2>
                    </div>
                </div>
                @if(! empty($props['buttonText']))
                    <div class="col-md-4">
                        <div class="tp-team-button tp-flex tp-justify-end tp_fade_anim" data-duration=".9" data-delay=".1" data-fade-from="right" data-ease="bounce">
                            <a href="{{ Landor::url($props['buttonUrl'] ?? '/time') }}" class="tp-btn tp-btn-border">{{ Landor::buttonInner($props['buttonText']) }}</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="swiper tp-team-active">
            <div class="swiper-wrapper slider-wrap">
                @foreach($items as $item)
                    @php($itemUrl = Landor::url($item['url'] ?? '', ''))
                    <div class="swiper-slide slider-width">
                        <div class="tpteam">
                            <div class="tpteam__thumb p-relative fix br-20">
                                <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/team/team-member-1.jpg') }}" alt="{{ $item['name'] ?? '' }}">
                                <div class="tpteam__info">
                                    <div class="tpteam__content">
                                        <h3 class="tpteam__title tp-text-white">
                                            @if($itemUrl !== '')
                                                <a href="{{ $itemUrl }}">{{ $item['name'] ?? '' }}</a>
                                            @else
                                                {{ $item['name'] ?? '' }}
                                            @endif
                                        </h3>
                                        <span class="tp-text-white">{{ $item['role'] ?? '' }}</span>
                                    </div>
                                    @if($itemUrl !== '')
                                        <a href="{{ $itemUrl }}" class="tpteam__icon" aria-label="{{ $item['name'] ?? '' }}">{{ Landor::arrow(22) }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
