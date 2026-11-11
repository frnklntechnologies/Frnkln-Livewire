@use('Themes\Consora\Support\Consora')

@php
    $title = trim((string) ($props['title'] ?? ''));
@endphp

<div class="tp-breadcrumb-ptb pt-90 pb-70 z-index-1">
    <div class="tp-cc-chose-bg">
        <img src="{{ Consora::media($props['image'] ?? '', '/vendor/themes/consora/img/breadcrumb/image-1.jpg') }}" alt="">
    </div>
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="tp-breadcrumb-content p-relative">
                    <ul class="tp-breadcrumb-list">
                        <li><a href="{{ url('/') }}">{{ __('consora::theme.home') }}</a></li>
                        <li aria-hidden="true">&gt;</li>
                        <li>{{ \Illuminate\Support\Str::limit(strtok($title, "\n") ?: $title, 60) }}</li>
                    </ul>
                    <h1 class="tp-breadcrumb-title">{{ Consora::lines($title) }}</h1>
                    @if(! empty($props['subtitle']))
                        <p>{{ Consora::lines($props['subtitle']) }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
