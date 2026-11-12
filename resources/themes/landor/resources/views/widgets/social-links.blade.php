@use('Themes\Landor\Support\Landor')

{{-- Landor style of the core "social_links" widget (only the networks the theme can draw). --}}
@php($socials = Landor::socialLinks(['social_links' => $links ?? []]))
@if($socials !== [])
    <div class="tp-sidebar-widget mb-50">
        @if($title)<h4 class="tp-sidebar-title mb-25">{{ $title }}</h4>@endif
        <div class="landor-post-share">
            @foreach($socials as $social)
                <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['name'] }}">{!! Landor::social($social['icon'], 15) !!}</a>
            @endforeach
        </div>
    </div>
@endif
