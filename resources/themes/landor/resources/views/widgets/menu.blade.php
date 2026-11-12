@use('Themes\Landor\Support\Landor')

{{-- Landor style of the core "menu" widget. --}}
@php($links = Landor::menu($items ?? []))
@if($links !== [])
    <div class="tp-sidebar-widget tp-sidebar-category-bg mb-50">
        @if($title)<h4 class="tp-sidebar-title mb-25">{{ $title }}</h4>@endif
        <nav class="tp-sidebar-category" @if($title) aria-label="{{ $title }}" @endif>
            <ul>
                @foreach($links as $link)
                    <li><a href="{{ $link['url'] }}" @if($link['target']) target="_blank" rel="noopener" @endif>{{ $link['title'] }} {{ Landor::arrow(10) }}</a></li>
                @endforeach
            </ul>
        </nav>
    </div>
@endif
