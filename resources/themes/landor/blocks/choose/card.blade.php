@use('Themes\Landor\Support\Landor')

{{-- One floating card of the "choose" block ($item: icon/title/text/url, $card: colors and parallax of its slot). --}}
@php($itemUrl = Landor::url($item['url'] ?? '', ''))

<div @class(['tpchoose', $card['bg'], $card['size'], 'z-index-2' => $zIndex ?? false]) data-parallax-y="{{ $card['y'] }}" data-parallax-scrub="{{ $card['scrub'] }}">
    <div @class(['tpchoose__icon tp-text-end mb-75', 'tpchoose__icon-white' => $card['white']])>
        {!! Landor::icon($item['icon'] ?? 'leaf', 38) !!}
    </div>
    <div class="tpchoose__content">
        <h4 @class(['tpchoose__title mb-15', 'tp-text-white' => $card['white']])>
            @if($itemUrl !== '')
                <a href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
            @else
                {{ $item['title'] ?? '' }}
            @endif
        </h4>
        <p @class(['tp-text-white' => $card['white']])>{{ $item['text'] ?? '' }}</p>
    </div>
</div>
