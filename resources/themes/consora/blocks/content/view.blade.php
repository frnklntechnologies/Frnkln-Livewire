@use('Themes\Consora\Support\Consora')

@php
    $body = app(\App\Services\HtmlSanitizerService::class)->sanitize((string) ($props['body'] ?? ''));
    $hasImage = ! empty($props['image']);
@endphp

<div class="tp-about-ptb tp-sec-ptb pt-120 pb-100">
    <div class="container">
        <div class="row align-items-center">
            <div class="{{ $hasImage ? 'col-lg-7' : 'col-xl-8 col-lg-10' }}">
                <div class="mb-30">
                    @if(! empty($props['tag']))
                        <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                    @endif
                    @if(! empty($props['heading']))
                        <h2 class="tp-section-title mb-30" data-text-split data-letters-fade-in>{{ $props['heading'] }}</h2>
                    @endif
                    <div class="consora-content tp-fade-anim" data-delay=".3">
                        {!! $body !!}
                    </div>
                </div>
            </div>
            @if($hasImage)
                <div class="col-lg-5">
                    <div class="mb-30 tp-fade-anim" data-fade-from="right">
                        <img class="radius-6 w-100" src="{{ Consora::media($props['image']) }}" alt="">
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
