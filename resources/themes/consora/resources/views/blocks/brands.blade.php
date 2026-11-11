@use('Themes\Consora\Support\Consora')

@php
    $logos = array_values(array_filter(Consora::items($props['logos'] ?? []), fn (array $logo): bool => ! empty($logo['image'])));
@endphp

@if($logos !== [])
    <div class="tp-cn-brand-ptb tp-sec-line pt-80 pb-50">
        <div class="container">
            <div class="row">
                <div class="tp-fi-brand-wrapper">
                    <div class="tp-fi-brand-slider">
                        <div class="swiper tp-brand-slider-active">
                            <div class="swiper-wrapper">
                                {{-- The carousel loops, so short lists are repeated to fill the five visible slots. --}}
                                @foreach(count($logos) < 6 ? array_merge($logos, $logos) : $logos as $logo)
                                    <div class="swiper-slide">
                                        <div class="tp-fi-brand-slider-item">
                                            @if(! empty($logo['url']))
                                                <a href="{{ Consora::url($logo['url']) }}" target="_blank" rel="noopener">
                                                    <img src="{{ Consora::media($logo['image']) }}" alt="{{ $logo['name'] ?? '' }}">
                                                </a>
                                            @else
                                                <img src="{{ Consora::media($logo['image']) }}" alt="{{ $logo['name'] ?? '' }}">
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
