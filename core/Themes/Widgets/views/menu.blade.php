@if(! empty($items))
    <nav class="theme-widget theme-widget-menu" @if($title) aria-label="{{ $title }}" @endif>
        @if($title)<h3 class="theme-widget-title">{{ $title }}</h3>@endif
        <ul>
            @foreach($items as $item)
                <li><a href="{{ $item['url'] ?? '#' }}" @if(($item['target'] ?? null) === '_blank') target="_blank" rel="noopener" @endif>{{ $item['title'] ?? '' }}</a></li>
            @endforeach
        </ul>
    </nav>
@endif
