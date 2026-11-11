@if($title || $subtitle)
<div style="text-align:center;margin-bottom:1.5rem">
    @if($title)<h2 style="margin:0 0 .5rem;font-size:1.75rem;font-weight:700">{{ $title }}</h2>@endif
    @if($subtitle)<p style="margin:0;color:#6b7280">{{ $subtitle }}</p>@endif
</div>
@endif

@if($posts->isEmpty())
<p style="text-align:center;color:#9ca3af;padding:2rem 0">{{ __('blog::posts.no_posts') }}</p>
@elseif($style === '1')
{{-- Style 1: Vertical list --}}
<div style="display:flex;flex-direction:column;gap:1.5rem;margin:1rem 0">
    @foreach($posts as $post)
    <article style="display:flex;gap:1rem;border-bottom:1px solid #e5e7eb;padding-bottom:1.5rem">
        @if($post->image)
        <a href="/{{ $post->slug }}" style="flex-shrink:0">
            <img src="{{ $post->image }}" alt="{{ $post->title }}" style="width:120px;height:80px;object-fit:cover;border-radius:6px" />
        </a>
        @endif
        <div style="flex:1;min-width:0">
            <h3 style="margin:0 0 .375rem;font-size:1.0625rem;font-weight:600;line-height:1.3">
                <a href="/{{ $post->slug }}" style="color:inherit;text-decoration:none">{{ $post->title }}</a>
            </h3>
            @if($post->description)
            <p style="margin:0 0 .375rem;font-size:.875rem;color:#6b7280;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ $post->description }}</p>
            @endif
            <span style="font-size:.75rem;color:#9ca3af">{{ optional($post->published_at ?? $post->created_at)->format('M j, Y') }}</span>
        </div>
    </article>
    @endforeach
</div>
@else
{{-- Style 2: Grid with cards --}}
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.25rem;margin:1rem 0">
    @foreach($posts as $post)
    <article style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;display:flex;flex-direction:column">
        @if($post->image)
        <a href="/{{ $post->slug }}">
            <img src="{{ $post->image }}" alt="{{ $post->title }}" style="width:100%;height:160px;object-fit:cover;display:block" />
        </a>
        @else
        <div style="width:100%;height:80px;background:#f3f4f6"></div>
        @endif
        <div style="padding:1rem;flex:1;display:flex;flex-direction:column">
            <h3 style="margin:0 0 .375rem;font-size:1rem;font-weight:600;line-height:1.3">
                <a href="/{{ $post->slug }}" style="color:inherit;text-decoration:none">{{ $post->title }}</a>
            </h3>
            @if($post->description)
            <p style="margin:0 0 .5rem;font-size:.8125rem;color:#6b7280;flex:1;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">{{ $post->description }}</p>
            @endif
            <span style="font-size:.75rem;color:#9ca3af;margin-top:auto">{{ optional($post->published_at ?? $post->created_at)->format('M j, Y') }}</span>
        </div>
    </article>
    @endforeach
</div>
@endif
