@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
    $delays = ['', '.5', '.7'];
@endphp

<div class="tp-cn-feature-ptb tp-sec-ptb pt-120 pb-90">
    <div class="container">
        <div class="row">
            @foreach($items as $item)
                <div class="col-lg-4 col-md-6">
                    <div class="tp-cn-feature-item p-relative mb-30 tp-fade-anim" @if($delays[$loop->index % 3]) data-delay="{{ $delays[$loop->index % 3] }}" @endif>
                        <div class="tp-cn-feature-item-shape" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="85" height="85" viewBox="0 0 85 85" fill="none">
                                <path d="M45 0H85V40H45V0Z" fill="white" />
                                <path d="M15 40H45V70H15V40Z" fill="white" />
                                <path d="M0 70H15V85H0V70Z" fill="white" />
                            </svg>
                        </div>
                        <div class="tp-cn-feature-item-icon mb-40">
                            <span>{!! Consora::icon($item['icon'] ?? null) !!}</span>
                        </div>
                        <div class="tp-cn-feature-item-content">
                            <h3 class="tp-cn-feature-item-title">
                                @if(! empty($item['url']))
                                    <a class="tp-line-anim" href="{{ Consora::url($item['url']) }}">{{ $item['title'] ?? '' }}</a>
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
