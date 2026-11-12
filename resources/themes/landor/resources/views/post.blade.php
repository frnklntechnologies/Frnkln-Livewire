@use('Themes\Landor\Support\Landor')
@use('Plugins\Blog\Models\Post')
@use('Plugins\Blog\Models\Category')
@use('Frnkln\Facades\Theme')

@php
    $postModel = $post ?? null;
    $image = $postModel?->image ? Landor::media($postModel->image) : null;
    $category = $postModel?->categories?->first();
    $publishedAt = $postModel?->published_at ?? $postModel?->created_at;
    $readingMinutes = max(1, (int) ceil(str_word_count(strip_tags((string) ($postModel?->content ?? ''))) / 200));
    $tags = $postModel?->tags ?? collect();
    $author = $postModel?->author;
    $siteName = (($theme ?? [])['site_title'] ?? null) ?: config('app.name');
    $shareUrl = urlencode(url()->current());
    $shareTitle = urlencode((string) ($page['title'] ?? ''));
    $shareLinks = [
        ['network' => 'facebook', 'label' => 'Facebook', 'url' => "https://www.facebook.com/sharer/sharer.php?u={$shareUrl}"],
        ['network' => 'x', 'label' => 'X', 'url' => "https://x.com/intent/post?url={$shareUrl}&text={$shareTitle}"],
        ['network' => 'linkedin', 'label' => 'LinkedIn', 'url' => "https://www.linkedin.com/sharing/share-offsite/?url={$shareUrl}"],
        ['network' => 'whatsapp', 'label' => 'WhatsApp', 'url' => "https://wa.me/?text={$shareTitle}%20{$shareUrl}"],
    ];

    // Widgets placed in the "blog_sidebar" area (Appearance → Widgets) replace the default sidebar below.
    $hasSidebarWidgets = Theme::hasWidgets('blog_sidebar');
    $recentPosts = collect();
    $categories = collect();
    if (! $hasSidebarWidgets && class_exists(Post::class)) {
        $recentPosts = Post::query()->published()
            ->when($postModel, fn ($query) => $query->whereKeyNot($postModel->id))
            ->latest('published_at')->take(3)->get(['id', 'title', 'slug', 'image', 'published_at', 'created_at']);
    }
    if (! $hasSidebarWidgets && class_exists(Category::class)) {
        $categories = Category::query()->where('status', 'published')->orderBy('name')->take(8)->get(['id', 'name', 'slug']);
    }
    $blogUrl = url('/blog');
@endphp

@extends(Theme::layout(), [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'headerStyle' => 'dark',
])

@section('content')
    @include('theme::partials.page-title', ['title' => __('landor::theme.blog'), 'trail' => $category?->name])

    <section class="tp-postbox-area tp-team-spacing fix" @if($postModel && Route::has('post.view')) data-track-view="{{ route('post.view', $postModel->id) }}" @endif>
        <div class="container">
            <div class="tp-postbox-main">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="tp-postbox-details-wrap tp-postbox-wrap pr-50">
                            <article class="tp-postbox-details-item mb-50">
                                <div class="landor-post-meta mb-20">
                                    @if($category)<span>{{ $category->name }}</span>@endif
                                    @if($publishedAt)<span><time datetime="{{ $publishedAt->toDateString() }}">{{ $publishedAt->translatedFormat('j \d\e F, Y') }}</time></span>@endif
                                    <span>{{ __('landor::theme.minutes_read', ['count' => $readingMinutes]) }}</span>
                                </div>
                                <h1 class="tp-postbox-details-title tp-section-title mb-45">{{ $page['title'] ?? '' }}</h1>
                                @if($image)
                                    <div class="tp-postbox-details-thumb p-relative br-20 mb-40">
                                        <img src="{{ $image }}" alt="{{ $page['title'] ?? '' }}">
                                    </div>
                                @endif
                                @if(! empty($page['description']))
                                    <p class="tp-text-black fw-500 mb-30 landor-post-lead">{{ $page['description'] }}</p>
                                @endif
                                <div class="tp-postbox-details-content landor-content">
                                    {!! $page['content'] ?? '' !!}
                                </div>
                            </article>

                            @if($tags->isNotEmpty() || $shareLinks)
                                <div class="landor-post-footer pb-45">
                                    @if($tags->isNotEmpty())
                                        <div class="tagcloud">
                                            @foreach($tags as $tag)
                                                <a href="{{ $blogUrl }}">{{ $tag->name }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="landor-post-share">
                                        <span>{{ __('landor::theme.share') }}:</span>
                                        @foreach($shareLinks as $share)
                                            <a href="{{ $share['url'] }}" target="_blank" rel="noopener" aria-label="{{ $share['label'] }}">{!! Landor::social($share['network'], 15) !!}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <aside class="tp-sidebar">
                            @if($author)
                                <div class="tp-sidebar-widget mb-50">
                                    <div class="tp-sidebar-author">
                                        <div class="tp-sidebar-author-info">
                                            <div class="tp-sidebar-author-main tp-flex-center mb-25">
                                                <div class="tp-sidebar-author-avatar w-20 mr-20 p-relative">
                                                    <img src="{{ Landor::media($author->avatar ?? null, '/vendor/themes/landor/img/blog/sidebar-author-1.jpg') }}" alt="{{ $author->name }}">
                                                    <span class="tp-sidebar-author-status"></span>
                                                </div>
                                                <div class="tp-sidebar-author-content">
                                                    <h3 class="tp-sidebar-author-title margin-0 lh-1">{{ $author->name }}</h3>
                                                    <span class="lh-1 d-inline-block">{{ $siteName }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        @php($phone = trim((string) (($theme ?? [])['contact_phone'] ?? '')))
                                        @php($email = trim((string) (($theme ?? [])['contact_email'] ?? '')))
                                        @if($phone || $email)
                                            <div class="tp-sidebar-author-cta">
                                                @if($phone)<a href="{{ Landor::tel($phone) }}">{{ Landor::phoneIcon(14) }} {{ $phone }}</a>@endif
                                                @if($email)<a href="mailto:{{ $email }}">{!! Landor::icon('mail', 14) !!} {{ $email }}</a>@endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if($hasSidebarWidgets)
                                {{ Theme::sidebar('blog_sidebar') }}
                            @else
                                @include('theme::widgets.blog-categories', ['title' => null])
                                @include('theme::widgets.blog-recent-posts', ['title' => null, 'posts' => $recentPosts])
                            @endif
                        </aside>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
