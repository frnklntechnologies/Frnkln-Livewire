@php
    $template = $page['template'] ?? 'default';
    $useBuilder = ! empty($page['use_builder']) && ! empty($page['builder_content']['sections']);
    $withoutLayout = $template === 'without_layout';
    $headerStyle = $useBuilder ? \Themes\Landor\Support\Landor::headerStyle($page['builder_content']) : ($withoutLayout ? 'light' : 'dark');
@endphp

@extends(\Frnkln\Facades\Theme::layout($template), [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'headerStyle' => $headerStyle,
])

@section('content')
    @if($useBuilder)
        <x-builder.renderer :content="$page['builder_content']" :sliders="$sliders ?? []" />
    @else
        @unless($withoutLayout)
            @include('theme::partials.page-title', ['title' => $page['title'] ?? '', 'subtitle' => $page['description'] ?? null])
        @endunless
        <section class="tp-postbox-area pt-120 pb-120">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-xl-8 col-lg-10">
                        <div class="landor-content">
                            {!! $page['content'] ?? '' !!}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
