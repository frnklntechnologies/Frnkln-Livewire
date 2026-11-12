@if($categories->isNotEmpty())
    <div class="theme-widget theme-widget-categories">
        @if($title)<h3 class="theme-widget-title">{{ $title }}</h3>@endif
        <ul>
            @foreach($categories as $category)
                <li><a href="{{ url('/category/'.$category->slug) }}">{{ $category->name }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
