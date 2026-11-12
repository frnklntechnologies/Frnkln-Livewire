@use('Themes\Landor\Support\Landor')
@use('Plugins\Faq\Models\FaqItem')
@use('Plugins\Faq\Models\FaqCategory')

@php
    $questions = collect();
    $limit = max(1, min(30, (int) ($props['limit'] ?? 6)));
    // One or more category slugs, separated by commas (empty = every published category).
    $categorySlugs = array_values(array_filter(array_map('trim', explode(',', (string) ($props['category'] ?? '')))));

    if (class_exists(FaqItem::class)) {
        $questions = FaqItem::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($query) => $query->where('status', 'published')
                ->when($categorySlugs !== [], fn ($q) => $q->whereIn('slug', $categorySlugs)))
            ->orderBy(FaqCategory::query()->select('order')->whereColumn('faq_categories.id', 'faqs.category_id'))
            ->orderBy('order')
            ->take($limit)
            ->get();
    }

    $sanitizer = app(\App\Services\HtmlSanitizerService::class);
    $accordionId = Landor::uid('faq', $props);
@endphp

<section class="tp-faq-area tp-faq-spacing pt-150 pb-150 fix">
    <div class="container">
        <div class="row">
            <div class="col-xl-6 col-lg-4">
                <div class="tp-faq-heading">
                    <div class="tp-section-title-wrap">
                        @if(! empty($props['tag']))
                            <span class="tp-section-sub-title mb-12 tp_fade_anim" data-duration=".9">{{ $props['tag'] }}</span>
                        @endif
                        <h2 class="tp-section-title margin-0 tp_fade_anim" data-duration=".9" data-delay=".2">{{ Landor::title($props['heading'] ?? '') }}</h2>
                    </div>
                    @if(! empty($props['buttonText']))
                        <div class="tp-faq-btn pt-45 tp_fade_anim" data-duration=".9" data-delay=".3" data-ease="bounce">
                            <a href="{{ Landor::url($props['buttonUrl'] ?? '/contato') }}" class="tp-btn">{{ Landor::buttonInner($props['buttonText']) }}</a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-xl-6 col-lg-8">
                <div class="tp-faq tp_fade_anim" data-fade-from="right" data-delay=".5" data-duration=".9">
                    <div class="accordion" id="{{ $accordionId }}">
                        @forelse($questions as $question)
                            @php($panelId = "{$accordionId}-{$loop->iteration}")
                            <div class="tp-faq-item">
                                <h3 class="tp-faq-header margin-0">
                                    <button @class(['tp-faq-button', 'collapsed' => ! $loop->first]) type="button" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="{{ $panelId }}">
                                        {{ Landor::number($loop->index) }}. {{ $question->question }}
                                        <span class="tp-faq-arrow"></span>
                                    </button>
                                </h3>
                                <div id="{{ $panelId }}" @class(['accordion-collapse collapse', 'show' => $loop->first]) data-bs-parent="#{{ $accordionId }}">
                                    <div class="tp-faq-body landor-faq-answer">
                                        {!! $sanitizer->sanitize((string) $question->answer) !!}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="landor-empty">{{ ($props['emptyText'] ?? '') ?: __('landor::theme.no_questions') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
