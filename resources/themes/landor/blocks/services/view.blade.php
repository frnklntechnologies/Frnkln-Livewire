@use('Themes\Landor\Support\Landor')

@php
    $items = Landor::items($props['items'] ?? []);
    $open = (int) ($props['openItem'] ?? 2);
    $accordionId = Landor::uid('services', $props);
    $plus = '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M7 14c-.525 0-.951-.426-.951-.951V.951C6.049.426 6.475 0 7 0s.951.426.951.951v12.098C7.951 13.574 7.525 14 7 14z" fill="white"/><path d="M13.049 7.951H.951C.426 7.951 0 7.525 0 7s.426-.951.951-.951h12.098C13.574 6.049 14 6.475 14 7s-.426.951-.951.951z" fill="white"/></svg>';
    $minus = '<svg width="14" height="2" viewBox="0 0 14 2" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M13.049 1.902H.951C.426 1.902 0 1.477 0 .951S.426 0 .951 0h12.098C13.574 0 14 .426 14 .951s-.426.951-.951.951z" fill="black"/></svg>';
@endphp

<section class="tp-services-area default-margin br-20 tp-bg-black tp-services-spacing fix">
    <div class="container">
        <div class="tp-services-heading mb-60">
            <div class="row tp-align-end">
                <div class="col-md-7">
                    <div class="tp-section-title-wrap tp_fade_anim" data-duration=".9">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub-title tp-section-sub-title-sec mb-15">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title tp-text-white margin-0">{{ Landor::title($props['heading'] ?? '') }}</h2>
                    </div>
                </div>
                @if(! empty($props['buttonText']))
                    <div class="col-md-5">
                        <div class="tp-services-btn tp-flex tp-justify-end tp_fade_anim" data-delay=".2" data-duration=".9" data-ease="bounce">
                            <a href="{{ Landor::url($props['buttonUrl'] ?? '/servicos') }}" class="tp-btn tp-btn-white">{{ Landor::buttonInner($props['buttonText']) }}</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <div class="tp-services" id="{{ $accordionId }}">
            @foreach($items as $item)
                @php
                    $isOpen = $loop->iteration === $open;
                    $panelId = "{$accordionId}-{$loop->iteration}";
                    $itemUrl = Landor::url($item['url'] ?? '', '');
                @endphp
                <div @class(['tp-services-item tp_fade_anim', 'active' => $isOpen]) data-delay=".2" data-duration=".9">
                    <div class="tp-services-header" id="{{ $panelId }}-heading">
                        <div @class(['tp-services-button', 'collapsed' => ! $isOpen]) data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}" role="button" tabindex="0" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="{{ $panelId }}">
                            <div class="tp-services-header">
                                <div class="row tp-align-center">
                                    <div class="col-lg-6 col-md-3 col-2">
                                        <span class="tp-services-num tp-text-white">{{ Landor::number($loop->index) }}</span>
                                    </div>
                                    <div class="col-lg-6 col-md-9 col-10">
                                        <div class="tp-services-heading-wrap tp-flex-center tp-justify-between">
                                            <h3 class="tp-services-title tp-text-white tp-fs-24">{{ $item['title'] ?? '' }}</h3>
                                            {!! $plus !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="{{ $panelId }}" @class(['accordion-collapse collapse', 'show' => $isOpen]) role="region" aria-labelledby="{{ $panelId }}-heading" data-bs-parent="#{{ $accordionId }}">
                        <div class="tp-services-body">
                            <div class="row">
                                <div class="col-xl-2 col-md-1 col-sm-2">
                                    <span class="tp-services-num tp-services-num-larg">{{ Landor::number($loop->index) }}</span>
                                </div>
                                <div class="col-xl-3 col-md-4 d-none d-md-flex">
                                    <div class="tp-services-img br-20">
                                        <img src="{{ Landor::media($item['image'] ?? '', '/vendor/themes/landor/img/services/services-img-1.jpg') }}" alt="">
                                    </div>
                                </div>
                                <div class="col-xl-7 col-md-7 col-sm-10">
                                    <div class="tp-services-content">
                                        <div class="tp-services-title-wrap tp-flex tp-justify-between">
                                            <h3 class="tp-services-title tp-services-title-larg tp-services-header mb-20">
                                                @if($itemUrl !== '')
                                                    <a href="{{ $itemUrl }}">{{ $item['title'] ?? '' }}</a>
                                                @else
                                                    {{ $item['title'] ?? '' }}
                                                @endif
                                            </h3>
                                            {!! $minus !!}
                                        </div>
                                        <p class="tp-text-black">{{ $item['text'] ?? '' }}</p>
                                    </div>
                                    @php($tags = Landor::list($item['tags'] ?? ''))
                                    @if($tags)
                                        <div class="tp-services-meta">
                                            @foreach($tags as $tag)
                                                <span>{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
