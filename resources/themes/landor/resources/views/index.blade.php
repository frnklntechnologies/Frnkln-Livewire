@php
    $hasBuilderContent = ! empty($page['use_builder']) && ! empty($page['builder_content']['sections']);
    // Without a homepage built in the Visual Builder, the theme renders its default home made of the same Landor blocks.
    $homeContent = $hasBuilderContent ? $page['builder_content'] : \Themes\Landor\Blocks\LandorBlocks::homepageContent();
@endphp

@extends(\Frnkln\Facades\Theme::layout($page['template'] ?? null), [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'headerStyle' => \Themes\Landor\Support\Landor::headerStyle($homeContent),
])

@section('content')
    <x-builder.renderer :content="$homeContent" :sliders="$sliders ?? []" />
@endsection
