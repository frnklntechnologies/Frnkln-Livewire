{{--
    Consora version of the Members plugin pages (resolved by the plugin before its own views):
    theme layout, the theme's page-title section, then the page body written with the template's classes.
--}}
@extends('website::layouts.theme', [
    'title' => $title ?? null,
    'description' => $subtitle ?? null,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
])

@section('content')
    @include('consora-blocks::page-title.view', ['props' => ['title' => $title ?? '', 'subtitle' => $subtitle ?? null]])

    @yield('member')
@endsection
