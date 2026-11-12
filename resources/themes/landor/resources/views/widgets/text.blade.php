{{-- Landor style of the core "text" widget. --}}
<div class="tp-sidebar-widget mb-50">
    @if($title)<h4 class="tp-sidebar-title mb-25">{{ $title }}</h4>@endif
    @foreach($lines as $line)
        <p @class(['mb-0' => $loop->last])>{{ $line }}</p>
    @endforeach
</div>
