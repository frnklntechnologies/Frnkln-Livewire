@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-testimonial-ptb tp-sec-ptb pt-135 pb-115" data-bg-color="#F6F5F2" style="background-color: #F6F5F2;">
    <div class="container">
        @if(! empty($props['tag']) || ! empty($props['heading']))
            <div class="row">
                <div class="col-lg-12">
                    <div class="tp-team-heading text-center mb-60">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    </div>
                </div>
            </div>
        @endif
        <div class="row">
            @foreach($items as $item)
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="tp-at-testimonial-item mb-25">
                        <div class="tp-at-testimonial-content">
                            <p>“{{ $item['quote'] ?? '' }}”</p>
                        </div>
                        <div class="tp-at-testimonial-user d-flex align-items-center gap-3">
                            @if(! empty($item['avatar']))
                                <div class="tp-at-testimonial-user-img">
                                    <img src="{{ Consora::media($item['avatar']) }}" alt="{{ $item['name'] ?? '' }}">
                                </div>
                            @endif
                            <div class="tp-at-testimonial-user-info">
                                <h3 class="tp-at-testimonial-user-name">{{ $item['name'] ?? '' }}</h3>
                                <span>{{ $item['role'] ?? '' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
