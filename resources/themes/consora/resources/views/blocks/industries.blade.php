@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-cn-industries-ptb tp-sec-ptb fix pt-140 pb-110" data-bg-color="#F6F5F2" style="background-color: #F6F5F2;">
    <div class="container">
        <div class="row">
            <div class="col-lg-7">
                <div class="tp-cn-industries-wrapper mb-30">
                    <div class="tp-cn-industries-heading">
                        @if(! empty($props['tag']))
                            <span class="tp-section-cn-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    </div>
                    @if($items !== [])
                        <div class="tp-cn-industries-btns mb-60 tp-fade-anim" data-delay=".5">
                            @foreach($items as $item)
                                <a href="{{ Consora::url($item['url'] ?? '') }}">{{ $item['label'] ?? '' }}</a>
                            @endforeach
                        </div>
                    @endif
                    @if(! empty($props['linkText']))
                        <div class="tp-cn-industries-btn tp-fade-anim" data-delay=".7">
                            <a class="tp-line-anim" href="{{ Consora::url($props['linkUrl'] ?? '') }}">{{ $props['linkText'] }}
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                        <path d="M0.75 6.75H12.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M6.75 0.75L12.75 6.75L6.75 12.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            @if(! empty($props['image']))
                <div class="col-lg-5">
                    <div class="tp-cn-industries-thumb text-lg-end text-md-center mb-30 tp-fade-anim" data-fade-from="right">
                        <img src="{{ Consora::media($props['image']) }}" alt="">
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
