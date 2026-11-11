@props([
    'breadcrumbs' => [],
    'adminDir' => null,
    'name' => null,
    'auth' => [],
    'general' => [],
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $userName = $user?->name ?? __('client.user');
    $userEmail = $user?->email ?? '';
    $userAvatar = $user?->avatar ?? null;
    $initials = collect(explode(' ', $userName))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $unreadCount = $user ? app(\App\Services\NotificationService::class)->getUnreadCount($user) : 0;
    $enableLocaleSelector = $general['enable_locale_selector'] ?? app(\App\Services\SettingsService::class)->bool('general.enable_locale_selector', true);
@endphp

{{-- Mobile Header Bar --}}
<header class="md:hidden flex h-16 shrink-0 items-center justify-between px-4 border-b border-sidebar-border bg-sidebar text-sidebar-foreground select-none relative z-30">
    <div class="flex items-center gap-2">
        <button
            type="button"
            @click="toggleSidebar()"
            class="mr-1 h-[34px] w-[34px] text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-foreground cursor-pointer rounded-lg p-0 flex items-center justify-center transition-colors"
            data-tooltip="{{ __('views.app_sidebar_header.menu') }}" aria-label="{{ __('views.app_sidebar_header.menu') }}"
        >
            <x-hugeicons-menu-01 class="h-5 w-5" />
            <span class="sr-only">{{ __('views.app_sidebar_header.menu') }}</span>
        </button>

        <a href="/{{ $adminDir }}" wire:navigate class="flex items-center space-x-2 text-sidebar-foreground hover:opacity-90 transition-opacity">
            <x-app-logo />
        </a>
    </div>

    <div class="flex items-center space-x-1 shrink-0">
        {{-- Search Trigger Mobile --}}
        <button
            type="button"
            @click="$dispatch('open-search')"
            class="text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent group flex h-9 w-9 cursor-pointer items-center justify-center rounded-md transition-colors"
            data-tooltip="{{ __('views.app_sidebar_header.search_ctrl_k') }}" aria-label="{{ __('views.app_sidebar_header.search_ctrl_k') }}"
        >
            <x-hugeicons-search-01 class="size-5 opacity-80 group-hover:opacity-100" />
            <span class="sr-only">{{ __('views.shared.search') }}</span>
        </button>

        @hook('header.actions.start')
        @hook('header.actions', ['className' => 'text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent'])

        @if($enableLocaleSelector)
            <x-language-switcher :show-label="false" class="text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent" />
            <div class="h-4 w-px bg-sidebar-border mx-1"></div>
        @endif

        @hook('header.actions.end')

        {{-- Mobile User Avatar Dropdown --}}
        <div class="relative" x-data="{ mobileUserOpen: false }">
            <button
                type="button"
                @click="mobileUserOpen = !mobileUserOpen"
                class="rounded-full p-0 cursor-pointer flex items-center justify-center hover:bg-transparent focus-visible:ring-0 size-8 relative"
            >
                <div class="size-8 overflow-hidden rounded-full ring-1 ring-sidebar-border shrink-0 {{ $unreadCount > 0 ? 'ring-2 ring-rose-500 animate-pulse' : '' }}">
                    @if($userAvatar)
                        <img src="{{ $userAvatar }}" alt="{{ $userName }}" class="size-full object-cover">
                    @else
                        <div class="size-full flex items-center justify-center bg-neutral-800 text-white font-medium text-xs">
                            {{ $initials }}
                        </div>
                    @endif
                </div>
                @if($unreadCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-rose-500 ring-2 ring-background"></span>
                @endif
            </button>

            <div
                x-show="mobileUserOpen"
                @click.outside="mobileUserOpen = false" x-cloak
                class="absolute right-0 mt-2 w-64 rounded-2xl p-1.5 shadow-xl border border-border/50 dark:border-white/10 bg-neutral-100 dark:bg-neutral-950 text-popover-foreground z-50"
            >
                <x-user-menu-content :user="$user" :admin-dir="$adminDir" />
            </div>
        </div>
    </div>
</header>

{{-- Desktop Header Bar --}}
<header class="hidden md:flex sticky top-0 z-30 bg-background/95 backdrop-blur supports-backdrop-filter:bg-background/60 h-16 shrink-0 items-center justify-between gap-2 border-b px-3 sm:px-6 transition-[width,height] ease-linear md:px-4 rounded-tl-xl rounded-tr-xl overflow-visible max-w-full select-none">
    {{-- Left: SidebarTrigger + Full Hierarchy Breadcrumbs --}}
    <div class="flex items-center gap-2 sm:gap-3 mr-2 min-w-0">
        <button
            type="button"
            @click="toggleSidebar()"
            class="-ml-1 text-muted-foreground hover:text-foreground shrink-0 cursor-pointer p-1.5 rounded-lg hover:bg-accent transition-colors size-7 flex items-center justify-center"
            data-tooltip="{{ __('views.shared.toggle_sidebar') }}" aria-label="{{ __('views.shared.toggle_sidebar') }}"
        >
            <x-hugeicons-sidebar-left class="size-4" />
            <span class="sr-only">{{ __('views.shared.toggle_sidebar') }}</span>
        </button>

        <x-app-header-breadcrumb :breadcrumbs="$breadcrumbs" />
    </div>

    {{-- Center: NavSearch Button --}}
    <div class="flex items-center gap-2 sm:gap-3">
        <button
            type="button"
            @click="$dispatch('open-search')"
            class="border-input bg-background text-muted-foreground hover:text-accent-foreground shadow-2xs relative flex h-9 w-60 cursor-pointer items-center justify-start rounded-md border px-3 py-2 text-left text-sm font-medium transition-colors sm:w-72 sm:px-4 sm:pr-12 md:w-80 lg:w-96"
        >
            <span class="inline-flex w-full min-w-0 items-center gap-2">
                <x-hugeicons-search-01 class="text-muted-foreground h-4 w-4 shrink-0" />
                <span class="inline-flex truncate font-normal">
                    {{ __('common.search_system', ['default' => 'Buscar no sistema...']) }}
                </span>
            </span>
            <kbd class="bg-muted pointer-events-none absolute right-1.5 top-1.5 hidden h-6 select-none items-center gap-1 rounded border px-1.5 font-mono text-[12px] font-medium opacity-100 sm:flex">
                <span class="text-xs">⌘</span>K
            </kbd>
        </button>
    </div>

    {{-- Right: Actions Hooks + Language + User Avatar --}}
    <div class="flex items-center gap-1.5 shrink-0">
        @hook('header.actions.start')

        @hook('header.actions', ['className' => 'text-muted-foreground hover:text-foreground hover:bg-accent'])

        @if($enableLocaleSelector)
            <x-language-switcher :show-label="false" class="text-muted-foreground hover:text-foreground hover:bg-accent" />
            <div class="h-4 w-px bg-border mx-1"></div>
        @endif

        @hook('header.actions.end')

        {{-- Desktop User Avatar Dropdown --}}
        <div class="relative" x-data="{ desktopUserOpen: false }">
            <button
                type="button"
                @click="desktopUserOpen = !desktopUserOpen"
                class="rounded-full p-0 cursor-pointer flex items-center justify-center hover:bg-transparent focus-visible:ring-0 size-8 relative"
            >
                @if($unreadCount > 0)
                    <div class="p-0.5 rounded-full bg-linear-to-tr from-rose-500 via-pink-500 to-rose-500">
                        <div class="size-7 overflow-hidden rounded-full shrink-0">
                            @if($userAvatar)
                                <img src="{{ $userAvatar }}" alt="{{ $userName }}" class="size-full object-cover">
                            @else
                                <div class="size-full flex items-center justify-center bg-neutral-200 text-black dark:bg-neutral-900 dark:text-white font-medium text-xs">
                                    {{ $initials }}
                                </div>
                            @endif
                        </div>
                    </div>
                    <span class="absolute -top-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-background animate-pulse"></span>
                @else
                    <div class="size-8 overflow-hidden rounded-full ring-1 ring-border hover:ring-foreground/30 transition-all shrink-0">
                        @if($userAvatar)
                            <img src="{{ $userAvatar }}" alt="{{ $userName }}" class="size-full object-cover">
                        @else
                            <div class="size-full flex items-center justify-center bg-neutral-200 text-black dark:bg-neutral-900 dark:text-white font-medium text-xs">
                                {{ $initials }}
                            </div>
                        @endif
                    </div>
                @endif
            </button>

            <div
                x-show="desktopUserOpen"
                @click.outside="desktopUserOpen = false" x-cloak
                class="absolute right-0 mt-2 w-64 rounded-2xl p-1.5 shadow-xl border border-border/50 dark:border-white/10 bg-neutral-100 dark:bg-neutral-950 text-popover-foreground z-50"
            >
                <x-user-menu-content :user="$user" :admin-dir="$adminDir" />
            </div>
        </div>
    </div>
</header>
