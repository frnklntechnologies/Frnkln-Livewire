@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-case-studies-ptb tp-sec-ptb pt-135 pb-110">
    <div class="container">
        <div class="row">
            @foreach($items as $item)
                @php $itemUrl = ! empty($item['url']) ? Consora::url($item['url']) : null; @endphp
                <div class="col-lg-6">
                    <div class="tp-case-studies-item p-relative mb-25 tp-fade-anim" @if($loop->odd === false) data-delay=".5" @endif>
                        @if(! empty($item['image']))
                            <div class="tp-case-studies-item-thumb fix mb-30 radius-6">
                                @if($itemUrl)
                                    <a href="{{ $itemUrl }}"><img class="radius-6" src="{{ Consora::media($item['image']) }}" alt="{{ $item['title'] ?? '' }}"></a>
                                @else
                                    <img class="radius-6" src="{{ Consora::media($item['image']) }}" alt="{{ $item['title'] ?? '' }}">
                                @endif
                            </div>
                        @endif
                        <div class="tp-case-studies-item-content">
                            <h3 class="tp-case-studies-item-title">
                                @if($itemUrl)
                                    <a class="tp-line-anim" href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                                @else
                                    {{ $item['title'] ?? '' }}
                                @endif
                            </h3>
                            <p>{{ Consora::lines($item['text'] ?? '') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
