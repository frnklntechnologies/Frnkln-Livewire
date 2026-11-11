@use('Themes\Consora\Support\Consora')

@php
    $items = Consora::items($props['items'] ?? []);
@endphp

<div class="tp-cn-counter-ptb tp-sec-ptb fix pt-140 pb-110">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-cn-counter-heading mb-30">
                    <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    @if(! empty($props['text']))
                        <p>{{ Consora::lines($props['text']) }}</p>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="tp-cn-counter-wrapper mb-30 tp-fade-anim" data-fade-from="right">
                    @foreach($items as $item)
                        @php
                            $rawNumber = (string) ($item['number'] ?? '');
                            $isNumeric = is_numeric(str_replace(',', '.', $rawNumber));
                        @endphp
                        <div class="tp-cn-counter-item">
                            <span class="tp-cn-counter-title">{{ $item['label'] ?? '' }}</span>
                            <h3 class="tp-cn-counter-number">@if(! empty($item['prefix']))<span class="tp-cn-counter-prefix">{{ $item['prefix'] }}</span>@endif{{--
                                --}}@if($isNumeric)<span data-purecounter-duration="3" data-purecounter-end="{{ (float) str_replace(',', '.', $rawNumber) }}" class="purecounter">{{ $rawNumber }}</span>@else<span>{{ $rawNumber }}</span>@endif{{--
                                --}}@if(! empty($item['suffix']))<span class="tp-cn-counter-suffix">{{ $item['suffix'] }}</span>@endif</h3>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
