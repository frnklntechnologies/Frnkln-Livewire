@use('Themes\Landor\Support\Landor')

@php
    $items = array_slice(Landor::items($props['items'] ?? []), 0, 6);
    $active = (int) ($props['activeItem'] ?? 2);
    $background = Landor::background($props['image'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-1.jpg');
@endphp

<section class="tp-hero-area">
    <div class="container-wide">
        <div class="tp-hero-spacing tp-hero-bg moving-text p-relative br-20 fix" data-background="{{ $background }}" style="background-image: url('{{ $background }}');">
            <div class="tp-hero-bg-shape p-absolute">
                <img src="{{ Landor::asset('img/hero/hero-bg-shape.png') }}" alt="">
            </div>
            @if(! empty($props['backText']))
                <div class="tp-hero-back-text-position wrapper-text d-none d-md-block" aria-hidden="true">
                    <h3 class="tp-hero-back-text"><span>{{ $props['backText'] }}</span></h3>
                </div>
            @endif
            <div class="container p-relative">
                <div class="tp-feature tp_fade_anim" data-duration=".9">
                    <div class="row tp-feature-end">
                        @foreach($items as $item)
                            <div class="col-xl-4 col-lg-4">
                                <div @class(['tpfeature tp-bg-white mb-30', 'active' => $loop->iteration === $active])>
                                    <div class="tpfeature__wrap">
                                        <span class="tpfeature__num">{{ Landor::number($loop->index) }}</span>
                                        <div class="tpfeature__content">
                                            <h4 class="tpfeature__title">{{ $item['title'] ?? '' }}</h4>
                                            <p class="tpfeature__deg">{{ $item['text'] ?? '' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
