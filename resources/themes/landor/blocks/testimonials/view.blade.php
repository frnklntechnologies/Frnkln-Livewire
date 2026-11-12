@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
    $active = (int) ($props['activeItem'] ?? 2);
    $quote = '<svg width="95" height="60" viewBox="0 0 95 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M32.73 0H10.91C7.88 0 5.3 1.06 3.18 3.18 1.06 5.3 0 7.88 0 10.91v21.82c0 3.03 1.06 5.6 3.18 7.73 2.12 2.12 4.7 3.18 7.73 3.18h12.73c1.51 0 2.8.53 3.86 1.59 1.06 1.06 1.59 2.35 1.59 3.86v1.82c0 4.02-1.42 7.44-4.26 10.28-2.84 2.84-6.27 4.26-10.28 4.26h-3.64c-.99 0-1.84.36-2.56 1.08-.72.72-1.08 1.57-1.08 2.56v7.27c0 .98.36 1.84 1.08 2.56.72.72 1.57 1.08 2.56 1.08h3.64c3.94 0 7.7-.77 11.28-2.3 3.58-1.53 6.68-3.61 9.29-6.22 2.61-2.61 4.69-5.71 6.22-9.29 1.53-3.58 2.3-7.34 2.3-11.28V10.91c0-3.03-1.06-5.61-3.18-7.73C38.33 1.06 35.76 0 32.73 0zM91.36 3.18C89.24 1.06 86.67 0 83.64 0H61.82c-3.03 0-5.61 1.06-7.73 3.18-2.12 2.12-3.18 4.7-3.18 7.73v21.82c0 3.03 1.06 5.6 3.18 7.73 2.12 2.12 4.7 3.18 7.73 3.18h12.73c1.51 0 2.8.53 3.86 1.59 1.06 1.06 1.59 2.35 1.59 3.86v1.82c0 4.02-1.42 7.44-4.26 10.28-2.84 2.84-6.27 4.26-10.28 4.26h-3.64c-.98 0-1.84.36-2.56 1.08-.72.72-1.08 1.57-1.08 2.56v7.27c0 .98.36 1.84 1.08 2.56.72.72 1.57 1.08 2.56 1.08h3.64c3.94 0 7.7-.77 11.28-2.3 3.58-1.53 6.67-3.61 9.29-6.22 2.61-2.61 4.69-5.71 6.22-9.29 1.53-3.58 2.3-7.34 2.3-11.28V10.91c0-3.03-1.06-5.61-3.18-7.73z" fill="currentcolor"/></svg>';
@endphp

<section class="tp-testimonail-area tp-testimonail-spacing default-margin br-20 bg-linear fix">
    <div class="container">
        <div class="row tp-justify-center mb-60 tp-testimonail-heading">
            <div class="col-md-10">
                <div class="tp-section-title-wrap tp-text-center">
                    @if(! empty($props['tag']))
                        <span class="tp-section-sub-title mb-12 tp_fade_anim" data-duration=".9">{{ $props['tag'] }}</span>
                    @endif
                    <h2 class="tp-section-title tp_fade_anim" data-delay=".2" data-duration=".9">{{ Landor::title($props['heading'] ?? '') }}</h2>
                </div>
            </div>
        </div>
        <div class="row tp-testimonail-height tp-justify-center tp_fade_anim" data-delay=".4" data-duration=".9">
            @foreach($items as $item)
                <div class="col-lg-4 col-md-9">
                    <figure @class(['tptesti fix mb-30', 'active' => $loop->iteration === $active])>
                        <div class="tptesti__thumb br-15">
                            <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/testimonail/testimonail-img.jpg') }}" alt="{{ $item['author'] ?? '' }}">
                        </div>
                        <div class="tptesti__content p-relative">
                            <blockquote class="tptesti__title mb-25">{{ $item['text'] ?? '' }}</blockquote>
                            <figcaption class="tptesti__address">{{ $item['author'] ?? '' }}</figcaption>
                            <div class="tptesti__quote p-absolute">{!! $quote !!}</div>
                        </div>
                    </figure>
                </div>
            @endforeach
        </div>
    </div>
</section>
