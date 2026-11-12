@use('Themes\Landor\Support\Landor')

{{-- Landor style of the Blog plugin "blog_recent_posts" widget (also the default blog sidebar). --}}
@if(($posts ?? collect())->isNotEmpty())
    @php($clockIcon = Landor::icon('calendar', 14))
    <div class="tp-sidebar-widget mb-50">
        <h4 class="tp-sidebar-title mb-25">{{ $title ?: __('landor::theme.recent_posts') }}</h4>
        <div class="tp-recent-post">
            @foreach($posts as $recent)
                @php($recentDate = $recent->published_at ?? $recent->created_at)
                <div @class(['tprecentpost tp-flex-center', 'mb-10' => ! $loop->last])>
                    <div class="tprecentpost__thumb mr-20">
                        <a class="br-10" href="{{ url($recent->slug) }}"><img src="{{ Landor::media($recent->image, '/vendor/themes/landor/img/blog/sidebar-rp-thumb-'.(($loop->index % 3) + 1).'.jpg') }}" alt="{{ $recent->title }}"></a>
                    </div>
                    <div class="tprecentpost__content">
                        <h5 class="tprecentpost__title mb-10"><a href="{{ url($recent->slug) }}">{{ $recent->title }}</a></h5>
                        @if($recentDate)
                            <span class="tprecentpost__meta">{{ $clockIcon }} {{ $recentDate->translatedFormat('j \d\e M, Y') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
