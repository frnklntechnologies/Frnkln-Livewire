@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
    // The template staggers the cards: wide/narrow columns alternate and each card gets its own offset.
    $layouts = [
        ['col' => 'col-lg-7', 'class' => 'tpportfolio__mr'],
        ['col' => 'col-lg-5', 'class' => 'tpportfolio__transform'],
        ['col' => 'col-lg-5', 'class' => 'tpportfolio__transform-short'],
        ['col' => 'col-lg-7', 'class' => 'tpportfolio__ml tpportfolio__transform-down'],
    ];
@endphp

<section class="tp-portfolio-area tp-portfolio-spacing portfolio-area fix">
    <div class="container p-relative">
        @if(! empty($props['backText']))
            <div class="tp-portfolio-back-text d-none d-lg-inline-block portfolio-text" aria-hidden="true">{{ $props['backText'] }}</div>
        @endif
        <div class="row">
            @foreach($items as $item)
                @php
                    $layout = $layouts[$loop->index % 4];
                    $itemUrl = Landor::url($item['url'] ?? '', '');
                @endphp
                <div class="{{ $layout['col'] }}">
                    <div class="tpportfolio {{ $layout['class'] }}">
                        <div class="tpportfolio__thumb tp-text-center p-relative mb-30">
                            <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/portfolio/portfolio-thumb-1.jpg') }}" alt="{{ $item['title'] ?? '' }}">
                            @if($itemUrl !== '')
                                <div class="tpportfolio__button p-absolute">
                                    <a href="{{ $itemUrl }}" aria-label="{{ $item['title'] ?? '' }}">{{ Landor::arrow(22) }}</a>
                                </div>
                            @endif
                        </div>
                        <div class="tpportfolio__content tp-flex-center tp-justify-between mb-20 ml-30 mr-30">
                            <div class="tpportfolio__content--wrap">
                                <h3 class="tpportfolio__title">
                                    @if($itemUrl !== '')
                                        <a href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                                    @else
                                        {{ $item['title'] ?? '' }}
                                    @endif
                                </h3>
                                @if(! empty($item['location']))
                                    <span class="tpportfolio__date tp-in-block lh-1">{{ $item['location'] }}</span>
                                @endif
                            </div>
                            @if(! empty($item['year']))
                                <span class="tpportfolio__year">{{ $item['year'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
