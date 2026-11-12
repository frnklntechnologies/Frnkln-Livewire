@use('Themes\Landor\Support\Landor')
@use('Plugins\Blog\Models\Post')

@php
    $limit = max(1, min(30, (int) ($props['limit'] ?? 9)));
    $categoryId = (int) ($props['category'] ?? 0);
    $articles = [];

    if (class_exists(Post::class)) {
        $articles = Post::query()
            ->published()
            ->when($categoryId > 0, fn ($query) => $query->whereHas('categories', fn ($q) => $q->whereKey($categoryId)))
            ->latest('published_at')
            ->take($limit)
            ->get(['id', 'title', 'slug', 'image', 'published_at', 'created_at'])
            ->map(fn ($post, int $index): array => [
                'title' => $post->title,
                'url' => url($post->slug),
                'image' => Landor::media($post->image, '/vendor/themes/landor/img/blog/blog-thumb-'.(($index % 8) + 1).'.jpg'),
                'date' => ($post->published_at ?? $post->created_at)?->translatedFormat('j \d\e F, Y'),
            ])
            ->all();
    }
@endphp

<section class="tp-postbox-area tp-postbox-spacing fix">
    <div class="container">
        <div class="row tp-justify-center">
            @forelse($articles as $article)
                <div class="col-lg-4 col-md-6 col-sm-9">
                    <article class="tppostbox br-20 mb-30 tp_fade_anim" data-delay=".{{ ($loop->index % 3) + 1 }}" data-duration="1">
                        <div class="tppostbox__thumb p-relative br-20">
                            <img src="{{ $article['image'] }}" alt="{{ $article['title'] }}">
                            @if($article['date'])
                                <div class="tppostbox__shape">
                                    <span class="tppostbox__meta">{{ $article['date'] }}</span>
                                </div>
                            @endif
                            <div class="tppostbox__btn tpportfolio__button p-absolute">
                                <a href="{{ $article['url'] }}" aria-label="{{ $article['title'] }}">{{ Landor::arrow(22) }}</a>
                            </div>
                        </div>
                        <h2 class="tppostbox__title pt-20"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h2>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <p class="landor-empty">{{ ($props['emptyText'] ?? '') ?: __('landor::theme.no_posts') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</section>
