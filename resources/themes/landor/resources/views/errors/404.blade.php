@use('Themes\Landor\Support\Landor')

{{-- Rendered by the core (Frnkln\Themes\View\ThemeErrorPages) for public "not found" responses (status 404). --}}
@extends(\Frnkln\Facades\Theme::layout(), [
    'title' => __('landor::theme.not_found_title'),
    'headerStyle' => 'dark',
])

@push('theme-head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="tp-error-area tp-error-gap">
        <div class="container-wide">
            <div class="tp-bg br-20 fix tp-overlay p-relative" data-background="{{ Landor::background(null, '/vendor/themes/landor/img/hero/hero-gallery-2.jpg') }}" style="{{ Landor::backgroundStyle(null, '/vendor/themes/landor/img/hero/hero-gallery-2.jpg') }}">
                <div class="tp-error-shape p-absolute">
                    <img src="{{ Landor::asset('img/error/error-shape.png') }}" alt="">
                </div>
                <div class="container">
                    <div class="tp-error-main">
                        <div class="tp-error landor-error-card tp-text-center br-20">
                            <h1 class="tp-error-title mb-30">404</h1>
                            <p class="tp-text-black">{{ __('landor::theme.not_found_text') }}</p>
                            <div class="tp-error-link z-index-1 pt-35">
                                <a href="{{ url('/') }}">{{ __('landor::theme.back_home') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
