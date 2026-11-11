@use('Themes\Consora\Support\Consora')
@use('Plugins\Blog\Models\Post')

@php
    $limit = max(1, min(12, (int) ($props['limit'] ?? 3)));
    $categoryId = (int) ($props['category'] ?? 0);
    $excludeId = (int) ($props['exclude'] ?? 0);
    $articles = [];

    if (class_exists(Post::class)) {
        $articles = Post::query()
            ->published()
            ->when($categoryId > 0, fn ($query) => $query->whereHas('categories', fn ($q) => $q->whereKey($categoryId)))
            ->when($excludeId > 0, fn ($query) => $query->whereKeyNot($excludeId))
            ->with(['author:id,name,avatar', 'categories:id,name'])
            ->latest('published_at')
            ->take($limit)
            ->get()
            ->map(fn ($post): array => [
                'title' => $post->title,
                'url' => url($post->slug),
                'excerpt' => \Illuminate\Support\Str::limit(strip_tags((string) ($post->description ?: $post->content)), 150),
                'category' => $post->categories->first()?->name,
                'author' => $post->author?->name,
                'avatar' => Consora::media($post->author?->avatar, '/vendor/themes/consora/img/consulting/blog/user-1.jpg'),
                'date' => ($post->published_at ?? $post->created_at)?->translatedFormat('j \d\e F, Y'),
                'minutes' => max(1, (int) ceil(str_word_count(strip_tags((string) $post->content)) / 200)),
                'views' => (int) ($post->views ?? 0),
            ])
            ->all();
    }

    $hasHeading = ! empty($props['tag']) || ! empty($props['heading']) || ! empty($props['buttonText']);
    $background = preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($props['background'] ?? '')) ? $props['background'] : null;
    $delays = ['', '.5', '.7'];
@endphp

<div class="tp-cn-blog-ptb tp-sec-ptb pt-130 pb-110" @if($background) style="background-color: {{ $background }};" @endif>
    <div class="container">
        @if($hasHeading)
            <div class="row align-items-end">
                <div class="col-lg-6">
                    <div class="tp-cn-blog-heading mb-50">
                        @if(! empty($props['tag']))
                            <span class="tp-section-cn-sub tp-fade-anim">{{ $props['tag'] }}</span>
                        @endif
                        @if(! empty($props['heading']))
                            <h2 class="tp-section-title" data-text-split data-letters-fade-in>{{ Consora::lines($props['heading']) }}</h2>
                        @endif
                    </div>
                </div>
                @if(! empty($props['buttonText']))
                    <div class="col-lg-6">
                        <div class="tp-cn-blog-btn text-lg-end mb-50 tp-fade-anim">
                            <a class="tp-btn tp-btn-border tp-btn-switch-animation" href="{{ Consora::url($props['buttonUrl'] ?? '/blog') }}">
                                {{ Consora::buttonInner($props['buttonText']) }}
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @endif
        <div class="row">
            @forelse($articles as $article)
                <div class="col-xl-4 col-md-6 tp-fade-anim" @if($delays[$loop->index % 3]) data-delay="{{ $delays[$loop->index % 3] }}" @endif>
                    <div class="tp-cn-blog-item mb-30">
                        <div class="tp-cn-blog-item-meta">
                            @if($article['category'])
                                <span class="category">{{ $article['category'] }}</span>
                            @endif
                            @if($article['date'])
                                <span class="date">{{ $article['date'] }}</span>
                            @endif
                        </div>
                        <h3 class="tp-cn-blog-item-title">
                            <a class="tp-line-anim" href="{{ $article['url'] }}">{{ $article['title'] }}</a>
                        </h3>
                        <p class="description">{{ $article['excerpt'] }}</p>
                        <div class="tp-cn-blog-item-user">
                            @if($article['author'])
                                <div class="user-info">
                                    <img src="{{ $article['avatar'] }}" alt="{{ $article['author'] }}">
                                    <span>{{ __('consora::theme.by') }} <strong>{{ $article['author'] }}</strong></span>
                                </div>
                            @endif
                            <div class="stats">
                                <span title="{{ __('consora::theme.minutes_read', ['count' => $article['minutes']]) }}">
                                    {!! Consora::icon('clock', 14) !!}
                                    {{ $article['minutes'] }} min
                                </span>
                                <span title="{{ __('consora::theme.views') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="14" viewBox="0 0 16 14" fill="none" aria-hidden="true">
                                        <path d="M10.4178 6.75397C10.4178 8.18962 9.26042 9.34974 7.82814 9.34974C6.39586 9.34974 5.23847 8.18962 5.23847 6.75397C5.23847 5.31832 6.39586 4.1582 7.82814 4.1582C9.26042 4.1582 10.4178 5.31832 10.4178 6.75397Z" stroke="#586C6E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M7.82819 12.75C10.3817 12.75 12.7616 11.2418 14.4181 8.63157C15.0691 7.60921 15.0691 5.89078 14.4181 4.86843C12.7616 2.25816 10.3817 0.75 7.82819 0.75C5.27469 0.75 2.8948 2.25816 1.23828 4.86843C0.587241 5.89078 0.587241 7.60921 1.23828 8.63157C2.8948 11.2418 5.27469 12.75 7.82819 12.75Z" stroke="#586C6E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    {{ \Illuminate\Support\Number::abbreviate($article['views']) }}
                                </span>
                            </div>
                        </div>
                        <div class="tp-cn-blog-item-btn">
                            <a class="tp-btn tp-btn-switch-animation" href="{{ $article['url'] }}">
                                {{ Consora::buttonInner(__('consora::theme.read_more')) }}
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="consora-empty">{{ ($props['emptyText'] ?? '') ?: __('consora::theme.no_posts') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
