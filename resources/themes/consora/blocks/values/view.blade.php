@use('Themes\Consora\Support\Consora')

@php
    $checklist = Consora::list($props['checklist'] ?? '');
@endphp

<div class="tp-fi-value-ptb tp-sec-ptb pt-130 pb-100">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-fi-value-thumb-wrapper p-relative mb-30 mt-30">
                    <div class="tp-fi-value-thumb-main tp-fade-anim" data-fade-from="left">
                        <img src="{{ Consora::media($props['image'] ?? '', '/vendor/themes/consora/img/finance/value/thumb-1.jpg') }}" alt="">
                    </div>
                    @if(! empty($props['graphValue']))
                        <div class="tp-fi-value-graph p-relative tp-fade-anim" data-delay=".5">
                            <div class="tp-fi-value-graph-icon">
                                <span>{!! Consora::icon('chart', 22) !!}</span>
                            </div>
                            <h3 class="tp-fi-value-graph-title">{{ $props['graphTitle'] ?? '' }}</h3>
                            <span class="tp-fi-value-graph-date">{{ $props['graphDate'] ?? '' }}</span>
                            <div class="tp-fi-value-graph-count d-flex justify-content-between">
                                <span>{{ $props['graphValue'] }}</span>
                                <p>{{ Consora::lines($props['graphText'] ?? '') }}</p>
                            </div>
                            <div class="tp-fi-value-graph-range"></div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-fi-value-content mb-30">
                    <div class="tp-fi-value-heading">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title mb-30" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                        @if(! empty($props['text']))
                            <div class="tp-fade-anim" data-delay=".5">
                                <p>{{ Consora::lines($props['text']) }}</p>
                            </div>
                        @endif
                    </div>
                    @if($checklist !== [])
                        <div class="tp-fi-value-list tp-fade-anim" data-delay=".7">
                            <ul>
                                @foreach($checklist as $line)
                                    <li>
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="9" viewBox="0 0 10 9" fill="none" aria-hidden="true">
                                                <path d="M0.750122 5.50012C0.750122 5.50012 2.35012 6.41265 3.15012 7.75012C3.15012 7.75012 5.55012 2.50012 8.75012 0.750122" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                        {{ $line }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
