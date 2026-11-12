{{-- Landor style of the core "html" widget (content already sanitized by the widget). --}}
<div class="tp-sidebar-widget mb-50">
    @if($title)<h4 class="tp-sidebar-title mb-25">{{ $title }}</h4>@endif
    <div class="landor-content">{{ $html }}</div>
</div>
