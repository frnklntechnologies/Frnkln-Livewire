@props([
    'title' => null,
    'breadcrumbs' => [],
    'layoutStyle' => null,
    'name' => null,
    'toastPosition' => null,
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $adminTitle = ($name ?? null) ?: \Frnkln\Support\Helpers::adminTitle();
    if (blank($title) && is_array($breadcrumbs) && $breadcrumbs !== []) {
        $lastBreadcrumb = end($breadcrumbs);
        $title = is_array($lastBreadcrumb) ? ($lastBreadcrumb['title'] ?? null) : (is_string($lastBreadcrumb) ? $lastBreadcrumb : null);
    }
    $user = auth()->user();
    $settings = app(\App\Services\SettingsService::class);
    $sidebarOpen = $sidebarOpen ?? (!request()->hasCookie('sidebar_state') || request()->cookie('sidebar_state') === 'true');
    $layoutStyle = $layoutStyle ?? $settings->get('general.layout_style', 'sidebar');
    $enableIdleTimeout = (bool) $settings->get('general.enable_idle_timeout', false);
    $idleTimeoutMinutes = (int) $settings->get('general.idle_timeout_minutes', 15);
    $isLocked = (bool) session('dashboard_locked', false);
    $toastPosition = $toastPosition ?? config('frnkln.toast.position', 'bottom right');
    $currentAppearance = $appearance ?? request()->cookie('appearance', 'system');
    $isDarkServer = $currentAppearance === 'dark';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full{{ $isDarkServer ? ' dark' : '' }}" @if($isDarkServer) style="color-scheme: dark;" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @frnklnHead
    <x-client-i18n />
    {{-- Dark mode instant boot to avoid flash (runs synchronously before any styles/scripts) --}}
    <script>
        (function() {
            var mode = localStorage.getItem('appearance') || localStorage.getItem('theme');
            if (!mode) {
                var cookieMatch = document.cookie.match(/(?:^|;\s*)appearance=([^;]+)/);
                if (cookieMatch) mode = cookieMatch[1];
            }
            mode = mode || 'system';

            try {
                localStorage.setItem('appearance', mode);
                localStorage.setItem('theme', mode);
            } catch (e) {}

            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = mode === 'dark' || (mode === 'system' && prefersDark);

            if (isDark) {
                document.documentElement.classList.add('dark');
                document.documentElement.style.colorScheme = 'dark';
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>

    <meta name="app-name" content="{{ $adminTitle }}">

    <title>{{ $title ? "{$title} — {$adminTitle}" : $adminTitle }}</title>

    <x-favicon />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Outfit:400,500,600,700&display=swap" rel="stylesheet" />

    <x-critical-css />

    @livewireStyles
    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
</head>
<body data-ajax-scope class="font-sans antialiased bg-sidebar text-foreground min-h-screen flex flex-col selection:bg-primary selection:text-primary-foreground">

    {{-- Idle Session Lock Tracker --}}
    <x-idle-lock-tracker
        :enable="$enableIdleTimeout"
        :timeout-minutes="$idleTimeoutMinutes"
        :is-locked="$isLocked"
        :user-id="$user?->id"
        :admin-dir="$adminDir"
    />

    {{-- Global Top Navigation Progress Bar --}}
    <div id="frnkln-progress-bar" aria-hidden="true"><div class="frnkln-progress-peg"></div></div>

    {{-- Toast Group (stacking & grouping, configurable position) --}}
    <x-ui.toast-group :position="$toastPosition" />

    {{-- Flash Messages into the toast group --}}
    @if(session('success'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('success')), 'success'))"></div>
    @endif
    @if(session('error'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('error')), 'danger'))"></div>
    @endif
    @if(session('warning'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('warning')), 'warning'))"></div>
    @endif
    @if(session('info') || session('status'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('info') ?? session('status')), 'info'))"></div>
    @endif

    @if($layoutStyle === 'header')
        {{-- Header Layout --}}
        <x-app-header
            :breadcrumbs="$breadcrumbs"
            :admin-dir="$adminDir"
            :name="$adminTitle"
            :plugin-menus="$pluginMenus ?? []"
            :plugin-settings="$pluginSettings ?? []"
            :auth="$auth ?? []"
            :general="$general ?? []"
        >
            {{ $slot }}
        </x-app-header>
    @else
        {{-- Sidebar Layout --}}
        <div
            data-slot="sidebar-wrapper"
            style="--sidebar-width: 16rem; --sidebar-width-icon: 3rem;"
            class="group/sidebar-wrapper bg-sidebar flex min-h-svh w-full"
            x-data="{
                sidebarOpen: {{ json_encode($sidebarOpen) }},
                openMobile: false,
                searchOpen: false,
                toggleSidebar() {
                    if (window.innerWidth < 768) {
                        this.openMobile = !this.openMobile;
                    } else {
                        this.sidebarOpen = !this.sidebarOpen;
                        document.cookie = 'sidebar_state=' + this.sidebarOpen + '; path=/; max-age=604800';
                    }
                }
            }"
            @keydown.window.cmd.k.prevent="searchOpen = true"
            @keydown.window.ctrl.k.prevent="searchOpen = true"
        >
            {{-- AppSidebar (Desktop Fixed Container + Mobile Slide-out Drawer) --}}
            <x-app-sidebar
                :admin-dir="$adminDir"
                :name="$adminTitle"
                :plugin-menus="$pluginMenus ?? []"
                :plugin-settings="$pluginSettings ?? []"
                :auth="$auth ?? []" />

            {{-- SidebarInset (Desktop Floating Rounded Inset Panel with Header and Content) --}}
            <main
                data-slot="sidebar-inset"
                class="bg-sidebar md:bg-background relative flex w-full flex-1 flex-col md:m-2 md:ml-0 md:rounded-xl md:shadow-sm border overflow-hidden min-w-0"
            >
                <x-app-sidebar-header
                    :breadcrumbs="$breadcrumbs"
                    :admin-dir="$adminDir"
                    :name="$adminTitle"
                    :auth="$auth ?? []"
                    :general="$general ?? []" />

                <div class="flex-1 flex flex-col px-2 md:px-0 pb-2 md:pb-0 pt-0 min-h-0">
                    <div class="relative flex-1 flex flex-col w-full bg-background md:bg-transparent rounded-2xl md:rounded-none border border-sidebar-border/40 md:border-none shadow-sm md:shadow-none overflow-hidden md:overflow-visible">
                        @hook('content.before')
                        {{ $slot }}
                        @hook('content.after')
                    </div>
                </div>
            </main>
        </div>
    @endif

    {{-- Global Media Picker Modal --}}
    <x-lazy-mount :events="['open-media-picker']" :src="route('dashboard.partials', 'media-picker', false)" />

    {{-- Global Command Palette Search Modal --}}
    <x-command-palette :admin-dir="$adminDir" :plugin-menus="$pluginMenus ?? []" />

</body>
</html>
