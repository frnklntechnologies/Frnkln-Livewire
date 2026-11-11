@use('Themes\Consora\Support\Consora')
@use('Plugins\Slider\Models\Slider')

@php
    $slides = [];
    $sliderKey = trim((string) ($props['slider'] ?? ''));

    if ($sliderKey !== '' && class_exists(Slider::class)) {
        $slider = Slider::query()
            ->where('key', $sliderKey)
            ->where('status', 'published')
            ->with(['items' => fn ($query) => $query->orderBy('order')])
            ->first();

        $slides = $slider ? $slider->items->map(fn ($item): array => [
            'title' => $item->title,
            'text' => $item->description,
            'image' => $item->image,
            'label' => \Illuminate\Support\Str::limit(strtok((string) $item->title, "\n") ?: '', 28),
            'url' => $item->url,
        ])->all() : [];
    }

    if ($slides === []) {
        $slides = Consora::items($props['slides'] ?? []);
    }

    $defaultButtonUrl = Consora::url($props['buttonUrl'] ?? '/contato');
    $showStars = ($props['showStars'] ?? true) !== false && ($props['showStars'] ?? true) !== '0';
    $starPath = 'M6.13805 0.552787C6.37753 -0.184262 7.42026 -0.184263 7.65974 0.552786L8.73991 3.87721C8.84701 4.20682 9.15417 4.42999 9.50075 4.42999H12.9963C13.7712 4.42999 14.0935 5.42169 13.4665 5.87721L10.6386 7.93181C10.3582 8.13552 10.2408 8.49662 10.3479 8.82624L11.4281 12.1507C11.6676 12.8877 10.824 13.5006 10.197 13.0451L7.36912 10.9905C7.08873 10.7868 6.70906 10.7868 6.42867 10.9905L3.60075 13.0451C2.97378 13.5006 2.13019 12.8877 2.36967 12.1507L3.44984 8.82624C3.55694 8.49662 3.43961 8.13553 3.15922 7.93181L0.331306 5.87721C-0.295666 5.42169 0.0265543 4.42999 0.801533 4.42999H4.29703C4.64361 4.42999 4.95078 4.20682 5.05788 3.87721L6.13805 0.552787Z';
@endphp

@if($slides !== [])
    <div class="tp-cn-hero-ptb p-relative">
        <div class="swiper tp-cn-hero-slider-active p-relative">
            <div class="swiper-wrapper">
                @foreach($slides as $slide)
                    <div class="swiper-slide">
                        <div class="tp-cn-hero-item p-relative pt-120 pb-120">
                            <div class="tp-cn-hero-item-thumb">
                                <img src="{{ Consora::media($slide['image'] ?? '', '/vendor/themes/consora/img/consulting/hero/thumb-1.jpg') }}" alt="">
                            </div>
                            <div class="tp-cn-hero-bg">
                                <img src="{{ Consora::asset('img/consulting/hero/bg-shape.png') }}" alt="">
                            </div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="tp-cn-hero-wrapper z-index-1">
                                            <div class="tp-cn-hero-content pb-200">
                                                @if(! empty($props['tag']) || $showStars)
                                                    <div class="tp-cn-hero-top d-flex mb-20 tp-fade-anim">
                                                        @if(! empty($props['tag']))
                                                            <span class="tp-cn-hero-sub">{{ $props['tag'] }}</span>
                                                        @endif
                                                        @if($showStars)
                                                            <div class="tp-cn-hero-star" aria-hidden="true">
                                                                @for($star = 0; $star < 5; $star++)
                                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="{{ $starPath }}" fill="#C1F43D" /></svg>
                                                                @endfor
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                                <h2 class="tp-cn-hero-title mb-35" data-text-split data-letters-fade-in>{{ Consora::lines($slide['title'] ?? '') }}</h2>
                                                @if(! empty($slide['text']))
                                                    <div class="tp-fi-hero-sub tp-fade-anim" data-delay=".5">
                                                        <span>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 38 38" fill="none" aria-hidden="true">
                                                                <path d="M37 37.7V0.699951H0" stroke="currentColor" stroke-width="1.4"></path>
                                                                <path d="M36.7533 0.946655L0.740005 36.96" stroke="currentColor" stroke-width="1.4"></path>
                                                            </svg>
                                                        </span>
                                                        <p>{{ Consora::lines($slide['text']) }}</p>
                                                    </div>
                                                @endif
                                            </div>
                                            @if(! empty($props['buttonText']))
                                                <div class="tp-cn-hero-btn-wrap d-flex justify-content-between align-items-center tp-fade-anim" data-delay=".7">
                                                    <div class="tp-cn-hero-btn">
                                                        <a class="tp-btn theme-bg-color tp-btn-switch-animation" href="{{ ! empty($slide['url']) ? Consora::url($slide['url']) : $defaultButtonUrl }}">
                                                            {{ Consora::buttonInner($props['buttonText']) }}
                                                        </a>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if(count($slides) > 1)
                <div class="tp-cn-hero-btn-box">
                    @foreach($slides as $slide)
                        <span>{{ ($slide['label'] ?? '') ?: str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
