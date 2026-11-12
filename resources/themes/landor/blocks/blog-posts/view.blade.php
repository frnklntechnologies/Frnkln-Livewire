@use('Themes\Landor\Support\Landor')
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
            ->map(fn ($post, int $index): array => [
                'title' => $post->title,
                'url' => url($post->slug),
                'image' => Landor::media($post->image, '/vendor/themes/landor/img/blog/blog-thumb-'.(($index % 3) + 1).'.jpg'),
                'category' => $post->categories->first()?->name,
                'author' => $post->author?->name,
                'avatar' => Landor::media($post->author?->avatar, '/vendor/themes/landor/img/blog/blog-author.jpg'),
                'date' => ($post->published_at ?? $post->created_at)?->translatedFormat('j \d\e F, Y'),
                'minutes' => max(1, (int) ceil(str_word_count(strip_tags((string) $post->content)) / 200)),
            ])
            ->all();
    }

    $hasHeading = ! empty($props['tag']) || ! empty($props['heading']);
@endphp

<section class="tp-blog-area tp-blog-spacing pt-150 pb-150 default-margin br-20 tp-bg-gray">
    <div class="container">
        @if($hasHeading)
            <div class="tp-blog-heading mb-70">
                <div class="tp-section-title-wrap tp-text-center">
                    @if(! empty($props['tag']))
                        <span class="tp-section-sub-title mb-12 tp_fade_anim" data-duration=".9">{{ $props['tag'] }}</span>
                    @endif
                    @if(! empty($props['heading']))
                        <h2 class="tp-section-title margin-0 tp_fade_anim" data-duration=".9" data-delay=".1">{{ Landor::title($props['heading']) }}</h2>
                    @endif
                </div>
            </div>
        @endif
        @forelse($articles as $article)
            <div class="tp_fade_anim" data-delay=".{{ min(9, $loop->iteration) }}">
                <article @class(['tpblogpost br-20 fix', 'mb-30' => ! $loop->last])>
                    <div class="row tp-align-center">
                        <div class="col-md-4">
                            <div class="tpblogpost__thumb">
                                <a href="{{ $article['url'] }}"><img src="{{ $article['image'] }}" alt="{{ $article['title'] }}"></a>
                            </div>
                        </div>
                        <div class="col-xxl-6 col-md-5 col-sm-7">
                            <div class="tpblogpost__wrap ml-10">
                                <div class="tpblogpost__meta">
                                    @if($article['category'])<span class="mr-10">{{ $article['category'] }}</span>@endif
                                    @if($article['date'])<span>{{ $article['date'] }}</span>@endif
                                </div>
                                <div class="tpblogpost__content tpblogpost__content-down pt-25">
                                    <h3 class="tpblogpost__title mb-45"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h3>
                                    @if($article['author'])
                                        <div class="tpblogpost__author tp-flex-center">
                                            <div class="tpblogpost__author-thumb br-30 mr-20">
                                                <img src="{{ $article['avatar'] }}" alt="{{ $article['author'] }}">
                                            </div>
                                            <div class="tpblogpost__author-content">
                                                <h4 class="tpblogpost__author-title margin-0">{{ $article['author'] }}</h4>
                                                <p class="margin-0">{{ __('landor::theme.minutes_read', ['count' => $article['minutes']]) }}</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-xxl-2 col-md-3 col-sm-5">
                            <div class="tpblogpost__button tp-flex tp-justify-end">
                                <a href="{{ $article['url'] }}" class="tp-btn tp-btn-border">{{ Landor::buttonInner(__('landor::theme.read_more')) }}</a>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <p class="landor-empty">{{ ($props['emptyText'] ?? '') ?: __('landor::theme.no_posts') }}</p>
        @endforelse
    </div>
</section>
