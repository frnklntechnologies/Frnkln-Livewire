@use('Themes\Landor\Support\Landor')

@php
    $background = Landor::background($props['image'] ?? '', '/vendor/themes/landor/img/hero/hero-gallery-2.jpg');
    $showAwards = Landor::enabled($props['showAwards'] ?? null);
    $value = (int) ($props['value'] ?? 0);
@endphp

<section class="tp-testimonail-area">
    <div class="container-wide">
        <div class="tp-solid-bg tp-bg br-20 p-relative jarallax" data-background="{{ $background }}" style="background-image: url('{{ $background }}');">
            <div class="tp-testi-card">
                <div class="tp-testi-card-left">
                    @if($showAwards)
                        <div class="tp-testi-card-awards">
                            @foreach([1, 2, 3] as $award)
                                <img src="{{ Landor::asset("img/testimonail/testimonail-award-{$award}.png") }}" alt="">
                            @endforeach
                        </div>
                    @endif
                    <div class="tp-testi-card-content">
                        @if(! empty($props['quote']))
                            <p class="fw-500 tp-text-black margin-0">{{ Landor::lines($props['quote']) }}</p>
                        @endif
                        @if(! empty($props['author']))
                            <div class="tp-testi-card-review pt-30">
                                <img src="{{ Landor::asset('img/testimonail/testimonail-review.png') }}" alt="">
                                <span class="d-inline-block fw-500 tp-text-black">{{ $props['author'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="tp-testi-card-right">
                    @if(! empty($props['title']))
                        <h3 class="tp-testi-card-title">{{ Landor::lines($props['title']) }}</h3>
                    @endif
                    <div class="tp-testi-fact">
                        <h4 class="tp-testi-fact-num"><span class="odometer" data-count="{{ $value }}">{{ request()->routeIs('pages.builder.block_preview') ? $value : 0 }}</span>{{ $props['suffix'] ?? '' }}</h4>
                        @if(! empty($props['label']))
                            <p class="fs-20 tp-text-black margin-0">{{ $props['label'] }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
