@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-about-vision-ptb pt-80 pb-50" data-bg-color="#F7F7F5" style="background-color: #F7F7F5;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="tp-about-vision-content mb-55">
                    @if(! empty($props['tag']))
                        <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                    @endif
                    <h2 class="tp-section-title fs-32 mb-20" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach($items as $item)
                <div class="col-lg-6">
                    <div class="tp-about-vision-item mb-30 tp-fade-anim" data-delay="{{ $loop->odd ? '.5' : '.7' }}">
                        <div class="tp-about-vision-item-icon">
                            <span>{!! Consora::icon($item['icon'] ?? null, 30) !!}</span>
                        </div>
                        <div class="tp-about-vision-item-content">
                            <h3 class="tp-about-vision-item-title">{{ $item['title'] ?? '' }}</h3>
                            <p>{{ Consora::lines($item['text'] ?? '') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
