@props([
    'title' => null,
    'description' => null,
    'layout' => null,
    'backgroundImage' => null,
    'name' => null,
    'toastPosition' => null,
])

@php
    $adminTitle = ($name ?? null) ?: \Frnkln\Support\Helpers::adminTitle();
    $settingsService = app(\App\Services\SettingsService::class);
    $authLayout = $layout ?? $settingsService->get('general.auth_layout', 'split');
    $enableLocaleSelector = $settingsService->bool('general.enable_locale_selector', true);
    $toastPosition = $toastPosition ?? config('frnkln.toast.position', 'bottom right');
    
    // Background Image selection for Split layout
    $backgrounds = $settingsService->get('general.login_backgrounds', []);
    if (is_string($backgrounds)) {
        $decoded = json_decode($backgrounds, true);
        if (is_array($decoded)) {
            $backgrounds = $decoded;
        }
    }
    if (!$backgroundImage) {
        $validBackgrounds = is_array($backgrounds) ? array_values(array_filter($backgrounds)) : [];
        if (!empty($validBackgrounds)) {
            $backgroundImage = $validBackgrounds[array_rand($validBackgrounds)];
        } else {
            $backgroundImage = '/login-image.jpg';
        }
    }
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
    <title>{{ $title ? "{$title} — {$adminTitle}" : $adminTitle }}</title>

    {{-- Dark mode instant boot to avoid flash (runs synchronously before any styles/scripts) --}}
    <script>
        (function() {
            var mode = localStorage.getItem('appearance') || localStorage.getItem('theme');
            if (!mode) {
                var cookieMatch = document.cookie.match(/(?:^|;\s*)appearance=([^;]+)/);
                if (cookieMatch) mode = cookieMatch[1];
            }
            mode = mode || '{{ $appearance ?? "system" }}';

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

    <x-critical-css page-background />

    <x-favicon />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Outfit:400,500,600,700&display=swap" rel="stylesheet" />

    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
</head>
<body class="font-sans antialiased text-foreground bg-background min-h-screen selection:bg-primary selection:text-primary-foreground">

    {{-- Global Top Navigation Progress Bar --}}
    <div id="frnkln-progress-bar" aria-hidden="true"><div class="frnkln-progress-peg"></div></div>

    {{-- Toast Group (stacking & grouping, configurable position) --}}
    <x-ui.toast-group :position="$toastPosition" />

    {{-- Flash Messages into the toast group --}}
    @if(session('status'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('status')), 'info'))"></div>
    @endif
    @if(session('success'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('success')), 'success'))"></div>
    @endif
    @if(session('error'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('error')), 'danger'))"></div>
    @endif
    @if(session('warning'))
        <div x-data x-init="$nextTick(() => window.showToast(@js(session('warning')), 'warning'))"></div>
    @endif

    @if($authLayout === 'split')
        {{-- Split Screen Layout --}}
        <div class="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0 bg-background">
            <div class="relative hidden h-full flex-col bg-muted p-10 text-white lg:flex dark:border-r overflow-hidden">
                <img
                    src="{{ $backgroundImage }}"
                    alt="{{ __('client.background') }}"
                    class="absolute inset-0 h-full w-full object-cover" />
                <a href="/" class="relative z-20 flex items-center text-lg font-medium">
                    <x-app-logo-icon class="mr-2 size-8 fill-current text-white logo-shadow" />
                    <span class="text-shadow-strong">{{ $adminTitle }}</span>
                </a>
            </div>
            <div class="w-full lg:p-8 bg-background">
                <div class="absolute right-4 top-4 md:right-8 md:top-8 flex items-center gap-2">
                    @if($enableLocaleSelector)
                        <x-language-switcher :show-label="false" />
                    @endif
                    <x-theme-toggle />
                </div>
                <div class="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]">
                    <a href="/" class="relative z-20 flex items-center justify-center lg:hidden">
                        <x-app-logo-icon class="h-10 fill-current text-black dark:text-white sm:h-12 mb-4" />
                    </a>

                    {{ $slot }}
                </div>
            </div>
        </div>

    @elseif($authLayout === 'simple')
        {{-- Simple Centered Layout --}}
        <div class="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <div class="absolute right-4 top-4 md:right-8 md:top-8 flex items-center gap-2">
                @if($enableLocaleSelector)
                    <x-language-switcher :show-label="false" />
                @endif
                <x-theme-toggle />
            </div>
            <div class="w-full max-w-sm">
                <div class="flex flex-col gap-8">
                    <div class="flex flex-col items-center gap-4">
                        <a href="/" class="flex flex-col items-center gap-2 font-medium">
                            <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                                <x-app-logo-icon class="size-9 fill-current text-foreground dark:text-white" />
                            </div>
                            <span class="sr-only">{{ $title }}</span>
                        </a>

                        @if($title || $description)
                            <div class="space-y-2 text-center">
                                @if($title)
                                    <h1 class="text-xl font-medium tracking-tight text-foreground">{{ $title }}</h1>
                                @endif
                                @if($description)
                                    <p class="text-center text-sm text-muted-foreground">{{ $description }}</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{ $slot }}
                </div>
            </div>
        </div>

    @else
        {{-- Card Layout (Default fallback) --}}
        <div class="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-muted/60 p-6 md:p-10">
            <div class="absolute right-4 top-4 md:right-8 md:top-8 flex items-center gap-2">
                @if($enableLocaleSelector)
                    <x-language-switcher :show-label="false" />
                @endif
                <x-theme-toggle />
            </div>

            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="/" class="flex items-center gap-2 self-center font-medium">
                    <div class="flex h-9 w-9 items-center justify-center">
                        <x-app-logo-icon class="size-9 fill-current text-black dark:text-white" />
                    </div>
                </a>

                <div class="flex flex-col gap-6">
                    <x-ui.card class="rounded-xl shadow-md border-border/80">
                        @if($title || $description)
                            <x-ui.card-header class="px-10 pt-6 pb-0 text-center">
                                @if($title)
                                    <x-ui.card-title class="text-xl text-center">{{ $title }}</x-ui.card-title>
                                @endif
                                @if($description)
                                    <x-ui.card-description class="text-center">{{ $description }}</x-ui.card-description>
                                @endif
                            </x-ui.card-header>
                        @endif

                        <div class="px-10 py-6">
                            {{ $slot }}
                        </div>
                    </x-ui.card>
                </div>
            </div>
        </div>
    @endif

</body>
</html>
