@use('Themes\Landor\Support\Landor')

@php
    $items = array_slice(Landor::items($props['items'] ?? []), 0, 8);
    $background = Landor::background($props['image'] ?? '', '/vendor/themes/landor/img/choose/choose-bg-2.png');

    // The template's floating cards: color, size class and parallax speed of each card, in order.
    $cards = [
        ['bg' => 'tpchoose__bluer-bg', 'size' => 'tpchoose__item-1', 'white' => true, 'y' => -1550, 'scrub' => 4],
        ['bg' => 'tp-bg-orange', 'size' => 'tpchoose__item-2', 'white' => true, 'y' => -950, 'scrub' => 6],
        ['bg' => 'tp-bg-white', 'size' => 'tpchoose__item-3', 'white' => false, 'y' => -1500, 'scrub' => 4],
        ['bg' => 'tp-bg-white', 'size' => 'tpchoose__item-1', 'white' => false, 'y' => -1350, 'scrub' => 4],
        ['bg' => 'tp-bg-secoundery', 'size' => 'tpchoose__item-2', 'white' => false, 'y' => -1050, 'scrub' => 5],
        ['bg' => 'tp-bg-orange', 'size' => 'tpchoose__item-4', 'white' => true, 'y' => -200, 'scrub' => 2],
        ['bg' => 'tp-bg-secoundery', 'size' => 'tpchoose__item-1', 'white' => false, 'y' => -650, 'scrub' => 5],
        ['bg' => 'tpchoose__bluer-bg', 'size' => 'tpchoose__item-2', 'white' => true, 'y' => -360, 'scrub' => 5],
    ];

    // Rows of the template: [first, last) card indexes, row classes and whether it only shows on large screens.
    $rows = [
        ['from' => 0, 'to' => 2, 'class' => 'pb-150', 'grid' => true],
        ['from' => 2, 'to' => 3, 'class' => 'pb-150', 'single' => true],
        ['from' => 3, 'to' => 5, 'class' => 'tp-choose-slide-item-3 tp-flex tp-justify-between pb-150 d-none d-lg-flex'],
        ['from' => 5, 'to' => 6, 'class' => 'tp-choose-slide-item-2 d-flex d-none d-lg-flex'],
        ['from' => 6, 'to' => 8, 'class' => 'd-flex tp-justify-between d-none d-lg-flex'],
    ];
@endphp

<section class="tp-choose-area default-margin tp-choose-slide-wrap-2 br-20 p-relative fix">
    <div class="tp-choose-bg tp-bg-overlay tp-choose-spacing tp-bg tp-choose-slide-2 br-20 fix" data-background="{{ $background }}" style="background-image: url('{{ $background }}');">
        <div class="container">
            <div class="tp-choose-heading">
                <div class="row tp-justify-center">
                    <div class="col-xl-6 col-lg-8">
                        <div class="tp-section-title-wrap tp-text-center">
                            @if(! empty($props['tag']))
                                <span class="tp-section-sub-title tp-section-sub-title-trd mb-12">{{ $props['tag'] }}</span>
                            @endif
                            <h2 class="tp-section-title tp-section-title-mid-2 tp-text-white margin-0">{{ Landor::title($props['heading'] ?? '') }}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tp-choose-wrap-spacing">
        <div class="container">
            @foreach($rows as $row)
                @php($rowItems = array_slice($items, $row['from'], $row['to'] - $row['from'], true))
                @continue($rowItems === [])
                <div class="tp-choose-slide-item {{ $row['class'] }}">
                    @if(! empty($row['grid']))
                        <div class="row">
                            @foreach($rowItems as $index => $item)
                                <div @class(['col-lg-6 col-md-6', 'tp-flex tp-justify-end' => $index === 1])>
                                    @include('landor-blocks::choose.card', ['item' => $item, 'card' => $cards[$index], 'zIndex' => $index === 0])
                                </div>
                            @endforeach
                        </div>
                    @elseif(! empty($row['single']))
                        <div class="row">
                            <div class="col-xl-12 col-md-6 tp-choose-slide-item-2 d-flex tp-justify-end">
                                @foreach($rowItems as $index => $item)
                                    @include('landor-blocks::choose.card', ['item' => $item, 'card' => $cards[$index], 'zIndex' => true])
                                @endforeach
                            </div>
                        </div>
                    @else
                        @foreach($rowItems as $index => $item)
                            @include('landor-blocks::choose.card', ['item' => $item, 'card' => $cards[$index], 'zIndex' => $index >= 6])
                        @endforeach
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
