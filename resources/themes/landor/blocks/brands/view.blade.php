@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
    // The marquee-like slider needs enough slides to loop; repeat short lists.
    $slides = $items;
    while ($slides !== [] && count($slides) < 10) {
        $slides = array_merge($slides, $items);
    }
@endphp

@if($slides !== [])
    <div class="tp-brand-area default-margin">
        <div class="tp-brand tp-brand-border p-relative mb-30">
            <div class="tp-brand-shape p-absolute d-none d-md-block">
                <img src="{{ Landor::asset('img/brand/brand-shape.png') }}" alt="">
            </div>
            <div class="swiper tp-brand-active">
                <div class="swiper-wrapper tp-slide-transtion">
                    @foreach($slides as $item)
                        <div class="swiper-slide tp-brand-slide-element">
                            <div class="tp-brand-item">
                                <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/brand/brand-1.png') }}" alt="{{ $item['name'] ?? '' }}">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
