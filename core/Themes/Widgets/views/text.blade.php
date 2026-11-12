<div class="theme-widget theme-widget-text">
    @if($title)<h3 class="theme-widget-title">{{ $title }}</h3>@endif
    @foreach($lines as $line)
        <p>{{ $line }}</p>
    @endforeach
</div>
