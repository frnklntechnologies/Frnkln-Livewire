@php
    $hasBuilderContent = ! empty($page['use_builder']) && ! empty($page['builder_content']['sections']);
    // Without a homepage built in the Visual Builder, the theme renders its default home made of the same Consora blocks.
    $homeContent = $hasBuilderContent ? $page['builder_content'] : \Themes\Consora\Blocks\ConsoraBlocks::homepageContent();
@endphp

@extends('website::layouts.theme', [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
])

@section('content')
    <x-builder.renderer :content="$homeContent" :sliders="$sliders ?? []" />
@endsection
