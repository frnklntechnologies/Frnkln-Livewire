{{--
    Standalone document loaded into the builder canvas iframe: the active theme layout (its own CSS/JS)
    wrapping a single rendered block, so the canvas shows exactly what the public site renders.
--}}
@extends('website::layouts.theme', [
    'title' => __('pages.builder.preview_title'),
    'menuItems' => [],
    'footerMenuItems' => [],
    'theme' => $theme ?? [],
    'withoutLayout' => true,
])

@section('content')
    {{-- Scroll-reveal animations never fire inside a non-scrolling iframe: show everything up front. --}}
    <style>
        .wow { visibility: visible !important; animation: none !important; }
        html, body { overflow: hidden; }
        .progress-wrap-2 { display: none !important; }
    </style>
    {!! $blockHtml !!}
@endsection
