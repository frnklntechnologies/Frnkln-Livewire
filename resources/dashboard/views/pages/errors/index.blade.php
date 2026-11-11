@props([
    'status' => 500,
    'message' => null,
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $status = (int) $status;
    $title = __('errors.' . $status . '.title');
    if ($title === 'errors.' . $status . '.title') {
        $title = __('errors.500.title');
    }
    $description = __('errors.' . $status . '.description');
    if ($description === 'errors.' . $status . '.description') {
        $description = __('errors.500.description');
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} - {{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
</head>
<body class="relative min-h-screen w-full bg-[#090a0f] flex flex-col items-center justify-center p-4 sm:p-6 overflow-hidden text-white font-sans select-none" x-data="{ showDetails: false }">
    {{-- Background Dot Matrix Pattern --}}
    <div class="absolute inset-0 bg-[radial-gradient(#27272a_1.2px,transparent_1.2px)] [background-size:24px_24px] opacity-45 pointer-events-none"></div>

    {{-- Ambient Purple Central Glow --}}
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[620px] h-[400px] bg-[radial-gradient(ellipse_at_center,rgba(99,102,241,0.14)_0%,rgba(168,85,247,0.06)_40%,transparent_70%)] blur-3xl pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-xl mx-auto flex flex-col items-center text-center">
        {{-- Visual Assembly --}}
        <div class="flex items-center justify-center my-6 sm:my-8">
            {{-- Left Box: System primary rounded container with sparkle cursor icon --}}
            <div class="size-11 sm:size-12 rounded-2xl bg-primary flex items-center justify-center text-primary-foreground shrink-0 relative z-20">
                <x-hugeicons-cursor-magic-selection-03 class="size-5 text-primary-foreground" />
            </div>

            {{-- Connecting Track Left: Semicircular radar rings expand strictly on left, clipped at right edge --}}
            <div class="relative w-20 sm:w-28 h-28 overflow-hidden shrink-0 flex items-center">
                <div class="absolute right-0 top-1/2 rounded-full border border-rose-500/40 pointer-events-none error-radar-pulse-1"></div>
                <div class="absolute right-0 top-1/2 rounded-full border border-rose-500/35 pointer-events-none error-radar-pulse-2"></div>
                <div class="absolute right-0 top-1/2 rounded-full border border-rose-500/25 pointer-events-none error-radar-pulse-3"></div>

                {{-- Smooth thin horizontal line pinned to exact vertical center --}}
                <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 h-[1px] bg-zinc-800/90 pointer-events-none">
                    <div class="absolute top-1 -translate-y-1/2 size-1.5 rounded-full bg-indigo-400 shadow-[0_0_6px_#818cf8] error-dot-travel"></div>
                </div>
            </div>

            {{-- Vertical Laser Barrier Line: Boundary where the particle strikes --}}
            <div class="w-[1px] h-16 sm:h-20 bg-gradient-to-b from-transparent via-rose-500/80 to-transparent shrink-0 error-barrier-pulse"></div>

            {{-- Large Error Status Code --}}
            <div class="pl-3.5 pr-4 sm:pl-4 sm:pr-5 text-5xl sm:text-6xl font-bold tracking-tight text-white select-none shrink-0 font-sans">
                {{ $status }}
            </div>

            {{-- Connecting Track Right: Dashed line --}}
            <div class="relative w-14 sm:w-20 h-6 flex items-center shrink-0">
                <div class="w-full h-0 border-t border-dashed border-zinc-700/60"></div>
            </div>

            {{-- Right Box: Dashed rounded container with question file icon --}}
            <div class="size-11 sm:size-12 rounded-2xl border border-dashed border-zinc-700/80 bg-zinc-900/40 flex items-center justify-center text-zinc-500 shrink-0 relative z-20">
                <x-hugeicons-file-question-mark class="size-5 text-zinc-500" />
            </div>
        </div>

        {{-- Title --}}
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white text-center mt-3 sm:mt-4 mb-2.5">
            {{ $title }}
        </h1>

        {{-- Subtitle / Description --}}
        <p class="text-zinc-400 text-sm sm:text-base max-w-md mx-auto text-center leading-relaxed mb-7 sm:mb-8">
            {{ $description }}
        </p>

        {{-- Action Buttons --}}
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="/" class="inline-flex items-center justify-center h-10 px-5 rounded-xl font-medium text-sm transition-all bg-white text-zinc-950 hover:bg-zinc-200 cursor-pointer">
                <x-hugeicons-arrow-left-01 class="h-4 w-4 mr-2" />
                <span>{{ __('errors.back_to_home') }}</span>
            </a>

            <x-ui.button variant="outline" size="default" href="/{{ $adminDir }}">
                <span>{{ __('errors.back_to_dashboard') }}</span>
            </x-ui.button>

            @if(in_array($status, [500, 503, 419, 429]))
                <x-ui.button variant="ghost" size="default" class="hover:text-white" type="button" onclick="window.location.reload()">
                    <x-hugeicons-refresh class="h-4 w-4 mr-2" />
                    <span>{{ __('errors.reload') }}</span>
                </x-ui.button>
            @endif
        </div>

        {{-- Technical message (collapsible in local / dev) --}}
        @if(!empty($message))
            <div class="w-full max-w-md mx-auto mt-8 text-left">
                <button
                    type="button"
                    @click="showDetails = !showDetails"
                    class="flex items-center justify-between w-full px-3.5 py-2 text-xs font-medium text-zinc-400 bg-zinc-900/60 hover:bg-zinc-900 rounded-xl border border-zinc-800 transition-colors cursor-pointer"
                >
                    <span>{{ __('errors.technical_details') }}</span>
                    <x-hugeicons-chevron-down class="h-4 w-4 ml-1 opacity-70" x-show="!showDetails" />
                    <x-hugeicons-chevron-up class="h-4 w-4 ml-1 opacity-70" x-show="showDetails" x-cloak />
                </button>
                <div x-show="showDetails" x-cloak class="mt-2 p-3 bg-zinc-950/80 border border-zinc-800/90 rounded-xl text-xs font-mono text-zinc-400 break-all max-h-48 overflow-y-auto">
                    {{ $message }}
                </div>
            </div>
        @endif
    </div>
</body>
</html>
