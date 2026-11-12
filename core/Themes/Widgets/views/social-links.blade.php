@if(! empty($links))
    <div class="theme-widget theme-widget-social-links">
        @if($title)<h3 class="theme-widget-title">{{ $title }}</h3>@endif
        <ul>
            @foreach($links as $link)
                <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['name'] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
