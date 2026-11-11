@use('Themes\Consora\Support\Consora')

@php
    $postModel = $post ?? null;
    $image = $postModel?->image ? Consora::media($postModel->image) : null;
    $category = $postModel?->categories?->first();
    $publishedAt = $postModel?->published_at ?? $postModel?->created_at;
    $readingMinutes = max(1, (int) ceil(str_word_count(strip_tags((string) ($postModel?->content ?? ''))) / 200));
    $tags = $postModel?->tags ?? collect();
    $author = $postModel?->author;
    $shareUrl = urlencode(url()->current());
    $shareTitle = urlencode((string) ($page['title'] ?? ''));
    $shareLinks = [
        ['network' => 'linkedin', 'label' => 'LinkedIn', 'url' => "https://www.linkedin.com/sharing/share-offsite/?url={$shareUrl}"],
        ['network' => 'facebook', 'label' => 'Facebook', 'url' => "https://www.facebook.com/sharer/sharer.php?u={$shareUrl}"],
        ['network' => 'x', 'label' => 'X', 'url' => "https://x.com/intent/post?url={$shareUrl}&text={$shareTitle}"],
        ['network' => 'whatsapp', 'label' => 'WhatsApp', 'url' => "https://wa.me/?text={$shareTitle}%20{$shareUrl}"],
    ];
@endphp

@extends('website::layouts.theme', [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
])

@section('content')
    <article class="tp-blog-area pt-100 pb-90" @if($postModel && Route::has('post.view')) data-track-view="{{ route('post.view', $postModel->id) }}" @endif>
        <div class="container">
            <div class="row">
                <div class="tp-blog-details-top pb-100">
                    <div class="tp-blog-details-heading text-center mb-60">
                        <span class="tp-blog-details-sub">
                            <a href="{{ url('/blog') }}">{{ __('consora::theme.blog') }}</a>
                            @if($category)
                                &nbsp;&gt;&nbsp; {{ $category->name }}
                            @endif
                        </span>
                        <h1 class="tp-section-title" data-text-split data-letters-fade-in>{{ $page['title'] ?? '' }}</h1>
                    </div>
                    @if($image)
                        <div class="tp-blog-details-thumb">
                            <img class="radius-6 w-100" src="{{ $image }}" alt="{{ $page['title'] ?? '' }}">
                        </div>
                    @endif
                </div>
            </div>
            <div class="row">
                <div class="col-xl-3 order-xl-1 order-3">
                    <div class="tp-blog-details-social-box mb-30">
                        <h3 class="tp-blog-details-social-title">{{ mb_strtoupper(__('consora::theme.share')) }}:</h3>
                        @foreach($shareLinks as $share)
                            <div class="tp-blog-details-social-item mb-5">
                                <a href="{{ $share['url'] }}" target="_blank" rel="noopener" class="d-inline-flex align-items-center gap-2">
                                    <div class="tp-blog-details-social-icon">
                                        <span>{!! Consora::social($share['network'], 16) !!}</span>
                                    </div>
                                    <div class="tp-blog-details-social-content">
                                        <span>{{ $share['label'] }}</span>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-xl-6 order-xl-2 order-1">
                    <div class="tp-blog-details-wrapper mb-30">
                        @if(! empty($page['description']))
                            <p class="consora-post-lead mb-30 fs-5">{{ $page['description'] }}</p>
                        @endif
                        <div class="consora-content">
                            {!! $page['content'] ?? '' !!}
                        </div>
                        @if($tags->isNotEmpty())
                            <div class="consora-tags">
                                <strong>{{ __('consora::theme.tags') }}:</strong>
                                @foreach($tags as $tag)
                                    <span class="consora-tag">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                <div class="col-xl-3 order-xl-3 order-2">
                    <div class="tp-blog-details-wrap mb-30">
                        <div class="tp-blog-details-info mb-25" data-bg-color="#F7F7F5">
                            <h3 class="tp-blog-details-social-title fw-medium">{{ mb_strtoupper(__('consora::theme.details')) }}:</h3>
                            <div class="tp-blog-details-info-list">
                                <ul>
                                    @if($publishedAt)
                                        <li>
                                            <span class="fw-medium">{{ mb_strtoupper(__('consora::theme.date')) }}</span>
                                            <span><time datetime="{{ $publishedAt->toDateString() }}">{{ $publishedAt->translatedFormat('j \d\e F, Y') }}</time></span>
                                        </li>
                                    @endif
                                    @if($category)
                                        <li>
                                            <span class="fw-medium">{{ mb_strtoupper(__('consora::theme.category')) }}</span>
                                            <span>{{ $category->name }}</span>
                                        </li>
                                    @endif
                                    <li>
                                        <span class="fw-medium">{{ mb_strtoupper(__('consora::theme.reading_time')) }}</span>
                                        <span>{{ __('consora::theme.minutes_read', ['count' => $readingMinutes]) }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        @if($author)
                            <div class="tp-blog-details-info" data-bg-color="#F7F7F5">
                                <div class="tp-blog-details-info-author">
                                    <h3 class="tp-blog-details-social-title fw-medium">{{ mb_strtoupper(__('consora::theme.author')) }}:</h3>
                                    <div class="tp-at-testimonial-user d-flex align-items-center gap-3">
                                        <div class="tp-at-testimonial-user-img">
                                            <img src="{{ Consora::media($author->avatar ?? null, '/vendor/themes/consora/img/consulting/blog/user-1.jpg') }}" alt="{{ $author->name }}">
                                        </div>
                                        <div class="tp-at-testimonial-user-info">
                                            <h3 class="tp-at-testimonial-user-name">{{ $author->name }}</h3>
                                            <span>{{ (($theme ?? [])['site_title'] ?? null) ?: config('app.name') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </article>

    {!! app(\App\Services\UiBlocksRegistry::class)->renderViewBlock('consora/blog-posts', [
        'tag' => __('consora::theme.blog'),
        'heading' => __('consora::theme.related_posts'),
        'buttonText' => '',
        'limit' => 3,
        'category' => $category?->id ? (string) $category->id : '',
        'exclude' => $postModel?->id,
        'background' => '#F6F5F2',
    ]) !!}
@endsection
