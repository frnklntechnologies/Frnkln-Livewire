@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
    $delays = ['', '.5', '.7', '.9'];
@endphp

<div class="tp-cn-philoshopy-ptb p-relative tp-sec-ptb pt-140 pb-110" data-bg-color="#01373D" style="background-color: #01373D;">
    <div class="tp-cn-philoshopy-shape" aria-hidden="true">
        @include('website::components.philosophy-shape')
    </div>
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="tp-cn-philoshopy-heading mb-70 z-index-1">
                    @if(! empty($props['tag']))
                        <span class="tp-section-cn-sub tp-fade-anim">{{ $props['tag'] }}</span>
                    @endif
                    <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach($items as $item)
                <div class="col-lg-3 col-sm-6">
                    <div class="tp-cn-philoshopy-item text-center mb-30 tp-fade-anim" @if($delays[$loop->index % 4]) data-delay="{{ $delays[$loop->index % 4] }}" @endif>
                        <div class="tp-cn-philoshopy-item-content">
                            <div class="tp-cn-philoshopy-item-icon mb-30">
                                <span>{!! Consora::icon($item['icon'] ?? null, 34) !!}</span>
                            </div>
                            <h3 class="tp-cn-philoshopy-item-title">{{ $item['title'] ?? '' }}</h3>
                            @if(! empty($item['url']))
                                <div class="tp-cn-philoshopy-item-btn">
                                    <a href="{{ Consora::url($item['url']) }}" aria-label="{{ $item['title'] ?? '' }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                            <path d="M1 6H11M11 6L6 1M11 6L6 11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                        <div class="tp-cn-philoshopy-item-text">
                            <p>{{ Consora::lines($item['text'] ?? '') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
