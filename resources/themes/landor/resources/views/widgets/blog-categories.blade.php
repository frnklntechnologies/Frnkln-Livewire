@use('Themes\Landor\Support\Landor')

{{-- Landor style of the Blog plugin "blog_categories" widget (also the default blog sidebar). --}}
@if(($categories ?? collect())->isNotEmpty())
    <div class="tp-sidebar-widget tp-sidebar-category-bg mb-50">
        <h4 class="tp-sidebar-title mb-25">{{ $title ?: __('landor::theme.categories') }}</h4>
        <div class="tp-sidebar-category">
            <ul>
                @foreach($categories as $item)
                    <li><a href="{{ url('/blog') }}">{{ $item->name }} {{ Landor::arrow(10) }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
