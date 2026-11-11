{{--
    Member area inside the active theme: the theme layout provides header, menus, footer and styles; the
    theme's own page-title section (when it has one) introduces the page. Colors follow the theme through
    --color-brand-primary / --color-brand-accent (the token names of theme.json), with the plugin defaults
    as fallback.
--}}
@php
    $isMember = auth('member')->check();
    $memberLinks = $isMember
        ? [
            ['label' => __('members::views.layouts_member.my_dashboard'), 'url' => route('member.account'), 'active' => request()->routeIs('member.account')],
            ['label' => __('members::views.layouts_member.settings'), 'url' => route('member.profile'), 'active' => request()->routeIs('member.profile')],
        ]
        : [];
@endphp

@extends('website::layouts.theme', [
    'title' => $title,
    'description' => $subtitle,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
])

@section('content')
    @if(view()->exists('website::blocks.page-title'))
        @include('website::blocks.page-title', ['props' => ['title' => $title, 'subtitle' => $subtitle]])
    @endif

    <section class="members-area" data-plugin-area style="--member-primary: var(--color-brand-primary, #063A2F); --member-accent: var(--color-brand-accent, #B4F234);">
        <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
            @unless(view()->exists('website::blocks.page-title'))
                <div class="mb-10 text-center">
                    <h1 class="text-3xl font-extrabold text-[var(--member-primary)] sm:text-4xl">{{ $title }}</h1>
                    @if($subtitle)
                        <p class="mt-2 text-base text-[var(--member-primary)]/70">{{ $subtitle }}</p>
                    @endif
                </div>
            @endunless

            @if($memberLinks)
                <nav class="mx-auto mb-10 flex max-w-4xl flex-wrap items-center justify-center gap-2" aria-label="{{ __('members::views.layouts_member.members_area') }}">
                    @foreach($memberLinks as $link)
                        <a href="{{ $link['url'] }}" @class([
                            'rounded-full px-4 py-2 text-sm font-semibold transition',
                            'bg-[var(--member-primary)] text-white' => $link['active'],
                            'text-[var(--member-primary)] hover:bg-[var(--member-primary)]/5' => ! $link['active'],
                        ])>{{ $link['label'] }}</a>
                    @endforeach
                    <form method="POST" action="{{ route('member.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="cursor-pointer rounded-full px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">
                            {{ __('views.shared.sign_out') }}
                        </button>
                    </form>
                </nav>
            @endif

            @include('members::partials.feedback')

            {{ $content }}
        </div>
    </section>
@endsection
