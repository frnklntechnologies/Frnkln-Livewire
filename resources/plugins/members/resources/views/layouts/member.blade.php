{{--
    Layout of the public member pages (login, register, password, portal). They render inside the active
    theme, like any other page of the site; the standalone layout is only a fallback for themes without
    a website::layouts.theme view.
--}}
@props([
    'title' => __('client.member_portal'),
    'subtitle' => null,
    'theme' => [],
    'menuItems' => [],
    'footerMenuItems' => [],
])

@php
    $layoutData = [
        'title' => $title,
        'subtitle' => $subtitle,
        'theme' => $theme,
        'menuItems' => $menuItems,
        'footerMenuItems' => $footerMenuItems,
    ];
@endphp

@if(view()->exists('website::layouts.theme'))
    {{-- 'slot' => '' stops the theme layout from printing this component's slot a second time. --}}
    @include('members::layouts.themed', [...$layoutData, 'content' => $slot, 'slot' => ''])
@else
    @include('members::layouts.standalone', [...$layoutData, 'slot' => $slot])
@endif
