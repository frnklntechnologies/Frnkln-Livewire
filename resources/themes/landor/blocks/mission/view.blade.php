@use('Themes\Landor\Support\Landor')

@php
    // Highlighted words are drawn in the template's orange, without the serif span of the other titles.
    $heading = new \Illuminate\Support\HtmlString(str_replace('<span>', '<span class="tp-text-orange fw-500">', (string) Landor::title($props['heading'] ?? '')));
    $images = array_slice(Landor::items($props['images'] ?? []), 0, 5);
    $motion = [[20, 20], [25, 15], [10, 20], [15, -30], [20, 20]];
@endphp

<section class="tp-misson-area char-animate-wrap" id="lp-scene">
    <div class="container">
        <div class="tp-misson-spacing p-relative">
            <div class="row tp-justyfy-center">
                <div class="col-xl-11 col-lg-10">
                    <div class="tp-misson-heading ml-25 z-index-2">
                        <h2 class="tp-section-title tp-section-title-larg char-animate">{{ $heading }}</h2>
                    </div>
                </div>
            </div>
            <div class="tp-misson-back-shape d-none d-md-inline-block">
                <img src="{{ Landor::asset('img/misson/misson-shape.png') }}" alt="" class="tp-misson-shape-back p-absolute">
            </div>
            <div class="tp-misson-shape d-none d-md-inline-block">
                @foreach($images as $item)
                    <div class="tp-misson-shape-{{ $loop->iteration }} br-20 p-absolute lp-card" data-lp-speed="1" data-lp-max-x="{{ $motion[$loop->index][0] }}" data-lp-max-y="{{ $motion[$loop->index][1] }}">
                        <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/misson/misson-img-'.$loop->iteration.'.jpg') }}" alt="">
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
