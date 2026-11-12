{{-- Standalone member area, used only when the active theme has no layout of its own (theme::layouts.base). --}}
@php
    $title ??= __('client.member_portal');
    $subtitle ??= null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-client-i18n />
    <title>{{ $title ? $title . ' - ' : '' }}{{ config('app.name', 'Frnkln') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <x-critical-css />

    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
    @stack('styles')
</head>
<body style="--member-primary: #063A2F; --member-accent: #B4F234;" class="min-h-screen bg-[#FBFBF9] text-[#063A2F] flex flex-col font-sans selection:bg-[#B4F234] selection:text-[#063A2F] antialiased">
    {{-- Header --}}
    <header class="w-full border-b border-[#063A2F]/8 bg-white/80 backdrop-blur-md sticky top-0 z-40 transition-colors">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            {{-- Brand Logo --}}
            <a href="/" class="flex items-center gap-2.5 font-extrabold text-xl tracking-tight text-[#063A2F] group">
                <span class="w-9 h-9 rounded-xl bg-[#063A2F] text-[#B4F234] flex items-center justify-center font-black text-lg shadow-sm transition group-hover:scale-105">
                    {{ substr(config('app.name', 'F'), 0, 1) }}
                </span>
                <span>{{ config('app.name', 'Frnkln') }}</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-[#B4F234]/40 text-[#063A2F] font-semibold border border-[#063A2F]/10">
                    {{ __('members::views.layouts_member.members') }}
                </span>
            </a>

            {{-- Navigation / Member Status --}}
            <nav class="flex items-center gap-3">
                @if(auth('member')->check())
                    <a
                        href="{{ route('member.account') }}"
                        class="text-sm font-semibold text-[#063A2F] hover:text-[#063A2F]/80 px-3 py-1.5 rounded-xl transition hover:bg-[#063A2F]/5"
                    >
                        {{ __('members::views.layouts_member.my_dashboard') }}
                    </a>
                    <a
                        href="{{ route('member.profile') }}"
                        class="text-sm font-semibold text-[#063A2F] hover:text-[#063A2F]/80 px-3 py-1.5 rounded-xl transition hover:bg-[#063A2F]/5"
                    >
                        {{ __('members::views.layouts_member.settings') }}
                    </a>
                    <form method="POST" action="{{ route('member.logout') }}" class="inline">
                        @csrf
                        <x-ui.button variant="ghost" size="sm" class="text-rose-600 hover:text-rose-700"
                            type="submit">
                            {{ __('views.shared.sign_out') }}
                        </x-ui.button>
                    </form>
                @else
                    <a
                        href="{{ route('member.login') }}"
                        class="text-sm font-semibold text-[#063A2F] hover:text-[#063A2F]/80 px-3 py-1.5 rounded-xl transition"
                    >
                        {{ __('members::views.layouts_member.sign_in') }}
                    </a>
                    <a
                        href="{{ route('member.register') }}"
                        class="text-sm font-bold bg-[#063A2F] text-white hover:bg-[#063A2F]/90 px-4 py-2 rounded-xl transition shadow-xs"
                    >
                        {{ __('members::views.layouts_member.create_account') }}
                    </a>
                @endif
            </nav>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="max-w-4xl mx-auto px-4 sm:px-6 w-full mt-6">
            <x-ui.alert variant="success">
                <x-hugeicons-tick-02 class="h-4 w-4" />
                <x-slot:description>{{ session('success') }}</x-slot:description>
            </x-ui.alert>
        </div>
    @endif

    @if(session('error') || session('status'))
        <div class="max-w-4xl mx-auto px-4 sm:px-6 w-full mt-6">
            <x-ui.alert variant="{{ session('error') ? 'destructive' : 'warning' }}">
                <x-hugeicons-alert-02 class="h-4 w-4" />
                <x-slot:description>{{ session('error') ?? session('status') }}</x-slot:description>
            </x-ui.alert>
        </div>
    @endif

    {{-- Main Hero --}}
    @if($title || $subtitle)
        <div class="relative overflow-hidden pt-10 pb-6 text-center px-4">
            <div class="max-w-3xl mx-auto space-y-2">
                @if($title)
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-[#063A2F]">
                        {{ $title }}
                    </h1>
                @endif
                @if($subtitle)
                    <p class="text-base sm:text-lg text-[#063A2F]/70 max-w-xl mx-auto font-normal">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    {{-- Content --}}
    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="w-full border-t border-[#063A2F]/8 bg-white/60 py-6 mt-12 text-center text-xs text-[#063A2F]/60">
        <div class="max-w-6xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'Frnkln') }}. Todos os direitos reservados.</p>
            <div class="flex items-center gap-4">
                <a href="/" class="hover:underline">{{ __('members::views.layouts_member.home_page') }}</a>
                <a href="{{ route('member.login') }}" class="hover:underline">{{ __('members::views.layouts_member.members_area') }}</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
