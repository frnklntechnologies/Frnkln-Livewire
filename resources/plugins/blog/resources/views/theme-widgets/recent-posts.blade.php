@if($posts->isNotEmpty())
    <div class="theme-widget theme-widget-recent-posts">
        @if($title)<h3 class="theme-widget-title">{{ $title }}</h3>@endif
        <ul>
            @foreach($posts as $post)
                <li>
                    <a href="{{ url('/'.$post->slug) }}">{{ $post->title }}</a>
                    <time datetime="{{ ($post->published_at ?? $post->created_at)?->toDateString() }}">{{ ($post->published_at ?? $post->created_at)?->translatedFormat('d M Y') }}</time>
                </li>
            @endforeach
        </ul>
    </div>
@endif
