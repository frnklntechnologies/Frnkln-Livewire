{{--
    Landor version of the Members plugin pages (resolved by the plugin before its own views):
    theme layout, the theme's page-title section, then the page body written with the template's classes.
--}}
@extends(\Frnkln\Facades\Theme::layout(), [
    'title' => $title ?? null,
    'description' => $subtitle ?? null,
    'headerStyle' => 'dark',
])

@section('content')
    @include('theme::partials.page-title', ['title' => $title ?? '', 'subtitle' => $subtitle ?? null])

    @yield('member')
@endsection
