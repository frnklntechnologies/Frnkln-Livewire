@use('Themes\Consora\Support\Consora')
@use('Plugins\Faq\Models\FaqItem')
@use('Plugins\Faq\Models\FaqCategory')

@php
    $questions = collect();
    $limit = max(1, min(30, (int) ($props['limit'] ?? 8)));
    $categorySlug = trim((string) ($props['category'] ?? ''));

    if (class_exists(FaqItem::class)) {
        $questions = FaqItem::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($query) => $query->where('status', 'published')
                ->when($categorySlug !== '', fn ($q) => $q->where('slug', $categorySlug)))
            ->orderBy(FaqCategory::query()->select('order')->whereColumn('faq_categories.id', 'faqs.category_id'))
            ->orderBy('order')
            ->take($limit)
            ->get();
    }

    $supportList = Consora::list($props['supportList'] ?? '');
    $hasSupport = ! empty($props['supportTitle']) || $supportList !== [] || ! empty($props['supportButtonText']);
    $accordionId = 'faq-'.substr(md5(json_encode($props)), 0, 8);
    $check = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="9" viewBox="0 0 10 9" fill="none" aria-hidden="true"><path d="M0.750122 5.50012C0.750122 5.50012 2.35012 6.41265 3.15012 7.75012C3.15012 7.75012 5.55012 2.50012 8.75012 0.750122" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>';
@endphp

<div class="tp-fi-faq-ptb tp-sec-ptb pt-130 pb-90">
    <div class="container">
        <div class="row">
            <div class="{{ $hasSupport ? 'col-lg-7' : 'col-lg-10' }}">
                <div class="tp-fi-faq-wrapper mb-30">
                    <div class="tp-fi-faq-heading mb-60">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading'] ?? '') }}</h2>
                    </div>
                    <div class="tp-faq-wrap tp-fade-anim" data-delay=".5">
                        @if($questions->isNotEmpty())
                            <div class="accordion" id="{{ $accordionId }}">
                                @foreach($questions as $question)
                                    @php $itemId = $accordionId.'-'.$loop->index; @endphp
                                    <div class="accordion-items bg-transparent">
                                        <div class="accordion-header">
                                            <button @class(['accordion-buttons', 'collapsed' => ! $loop->first]) type="button" data-bs-toggle="collapse" data-bs-target="#{{ $itemId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="{{ $itemId }}">
                                                {{ $question->question }}
                                                <span class="tp-faq-icon"></span>
                                            </button>
                                        </div>
                                        <div id="{{ $itemId }}" @class(['accordion-collapse collapse', 'show' => $loop->first]) data-bs-parent="#{{ $accordionId }}">
                                            <div class="accordion-body consora-content">
                                                {!! app(\App\Services\HtmlSanitizerService::class)->sanitize($question->answer) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="consora-empty text-start">{{ $props['emptyText'] ?? '' }}</p>
                        @endif
                    </div>
                </div>
            </div>
            @if($hasSupport)
                <div class="col-lg-5">
                    <div class="d-flex justify-content-lg-end tp-fade-anim" data-delay=".7">
                        <div class="tp-fi-faq-support p-relative" data-bg-color="#F7F7F5" style="background-color: #F7F7F5;">
                            <div class="tp-fi-faq-support-shape">
                                <img src="{{ Consora::asset('img/finance/banner/faq-bg.png') }}" alt="">
                            </div>
                            @if(! empty($props['supportTitle']))
                                <h3 class="tp-fi-faq-support-title">{{ Consora::lines($props['supportTitle']) }}</h3>
                            @endif
                            @if($supportList !== [])
                                <div class="tp-fi-faq-support-list pb-60">
                                    <ul>
                                        @foreach($supportList as $line)
                                            <li><span>{!! $check !!}</span> {{ $line }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if(! empty($props['supportButtonText']))
                                <div class="tp-fi-support-btn">
                                    <a class="tp-btn theme-bg-color tp-btn-switch-animation" href="{{ Consora::url($props['supportButtonUrl'] ?? '/contato') }}">
                                        {{ Consora::buttonInner($props['supportButtonText']) }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
