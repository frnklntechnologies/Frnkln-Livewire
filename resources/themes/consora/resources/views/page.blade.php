@php
    $useBuilder = ! empty($page['use_builder']) && ! empty($page['builder_content']['sections']);
    $withoutLayout = ($page['template'] ?? '') === 'without_layout';
@endphp

@extends('website::layouts.theme', [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
    'withoutLayout' => $withoutLayout,
])

@section('content')
    @if($useBuilder)
        <x-builder.renderer :content="$page['builder_content']" :sliders="$sliders ?? []" />
    @else
        @unless($withoutLayout)
            @include('consora-blocks::page-title.view', ['props' => [
                'title' => $page['title'] ?? '',
                'subtitle' => $page['description'] ?? null,
            ]])
        @endunless
        <div class="tp-blog-area pt-120 pb-110">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-xl-8 col-lg-10">
                        <div class="consora-content">
                            {!! $page['content'] ?? '' !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
