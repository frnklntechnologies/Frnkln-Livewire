@props([
    'breadcrumbs' => [],
    'adminDir' => null,
    'name' => null,
    'pluginMenus' => [],
    'pluginSettings' => [],
    'auth' => [],
    'general' => [],
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $adminTitle = ($name ?? null) ?: \Frnkln\Support\Helpers::adminTitle();
    $user = auth()->user();
    $uName = $user?->name ?? __('client.user');
    $uAvatar = $user?->avatar ?? null;
    $initials = collect(explode(' ', $uName))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $unreadCount = $user ? app(\App\Services\NotificationService::class)->getUnreadCount($user) : 0;

    $navService = app(\App\Services\DashboardNavigationService::class);
    $navigation = $navService->buildNavigation($user, is_array($pluginMenus) ? $pluginMenus : [], $adminDir);
    $visibleItems = $navigation['visibleItems'];
    $overflowItems = $navigation['overflowItems'];
    $menuGroups = $navigation['menuGroups'];
@endphp

<div
    class="flex min-h-screen w-full flex-col bg-sidebar"
    x-data="{
        mobileOpen: false,
        openDropdown: null,
        toggleDropdown(name) {
            this.openDropdown = this.openDropdown === name ? null : name;
        },
        closeAll() {
            this.openDropdown = null;
        }
    }"
    @click.outside="closeAll()"
>
    {{-- Header Bar --}}
    <div class="border-sidebar-border bg-sidebar text-sidebar-foreground relative z-30">
        <div class="mx-auto flex h-16 items-center px-4 container">
            {{-- Mobile Menu Button --}}
            <div class="lg:hidden">
                <button
                    type="button"
                    @click="mobileOpen = true"
                    class="mr-2 h-[34px] w-[34px] rounded-lg flex items-center justify-center text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-foreground cursor-pointer transition-colors"
                    aria-label="{{ __('views.app_header.open_menu') }}"
                >
                    <x-hugeicons-menu-01 class="h-5 w-5" />
                </button>
            </div>

            {{-- Brand Logo --}}
            <a
                href="/{{ $adminDir }}"
                wire:navigate
                class="flex items-center space-x-2 text-sidebar-foreground hover:opacity-90 transition-opacity"
            >
                <x-app-logo />
            </a>

            {{-- Desktop Horizontal Navigation --}}
            <div class="ml-6 hidden h-full items-center space-x-2 lg:flex">
                <nav class="flex h-full items-stretch">
                    <ul class="flex h-full items-stretch space-x-1">
                        @foreach($visibleItems as $index => $item)
                            @php
                                $hasGroups = !empty($item['groups']);
                                $hasItems = !empty($item['items']);
                                $hasChildren = $hasGroups || $hasItems;
                                $isActive = request()->is(ltrim($item['href'], '/')) || (isset($item['items']) && collect($item['items'])->contains(fn($sub) => request()->is(ltrim($sub['href'], '/'))));
                                $itemKey = 'item_' . $index;
                            @endphp

                            @if($hasGroups)
                                {{-- Mega-menu Dropdown with Multi-column Grid --}}
                                <li class="relative flex h-full items-center" x-data="{ open: false }" @click.outside="open = false">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :class="open ? 'bg-sidebar-accent text-sidebar-foreground' : 'text-sidebar-foreground/80 hover:text-sidebar-foreground hover:bg-sidebar-accent'"
                                        class="h-9 cursor-pointer px-3 inline-flex items-center gap-1 rounded-md text-sm font-medium transition-colors select-none"
                                    >
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="mr-2 h-4 w-4" />
                                        <span>{{ $item['title'] }}</span>
                                        <x-hugeicons-chevron-down class="h-3 w-3 opacity-60 ml-1 transition-transform" ::class="open ? 'rotate-180' : ''" />
                                    </button>

                                    <div
                                        x-show="open"
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
                                        class="absolute left-0 top-full mt-1.5 z-50 w-[min(94vw,840px)] rounded-2xl p-4 sm:p-5 shadow-2xl border border-border/80 bg-popover/95 backdrop-blur-md text-popover-foreground"
                                    >
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            @foreach($item['groups'] as $group)
                                                <div class="flex flex-col space-y-1.5 rounded-xl bg-card/50 border border-border/40 p-3 shadow-xs">
                                                    <div class="flex items-center gap-2 pb-2 border-b border-border/40 text-xs font-semibold uppercase tracking-wider text-muted-foreground/90">
                                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($group['icon'])" class="h-3.5 w-3.5 text-primary shrink-0" />
                                                        <span class="truncate">{{ $group['title'] }}</span>
                                                    </div>
                                                    <div class="flex flex-col space-y-0.5 pt-0.5">
                                                        @foreach($group['items'] as $sub)
                                                            @php $subActive = request()->is(ltrim($sub['href'], '/')); @endphp
                                                            <a
                                                                href="{{ $sub['href'] }}"
                                                                wire:navigate
                                                                class="cursor-pointer rounded-lg text-popover-foreground hover:bg-accent hover:text-accent-foreground focus:bg-accent focus:text-accent-foreground px-2 py-1.5 transition-colors flex items-center gap-2.5 w-full {{ $subActive ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                                            >
                                                                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md border border-border/50 bg-background/50 text-muted-foreground transition-colors {{ $subActive ? 'bg-primary/10 border-primary/30 text-primary' : '' }}">
                                                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'])" class="h-3.5 w-3.5" />
                                                                </div>
                                                                <span class="text-xs sm:text-sm font-medium leading-tight truncate">
                                                                    {{ $sub['title'] }}
                                                                </span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </li>
                            @elseif($hasItems)
                                {{-- Standard Dropdown Menu --}}
                                <li class="relative flex h-full items-center" x-data="{ open: false }" @click.outside="open = false">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :class="open ? 'bg-sidebar-accent text-sidebar-foreground' : 'text-sidebar-foreground/80 hover:text-sidebar-foreground hover:bg-sidebar-accent'"
                                        class="h-9 cursor-pointer px-3 inline-flex items-center gap-1 rounded-md text-sm font-medium transition-colors select-none"
                                    >
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="mr-2 h-4 w-4" />
                                        <span>{{ $item['title'] }}</span>
                                        <x-hugeicons-chevron-down class="h-3 w-3 opacity-60 ml-1 transition-transform" ::class="open ? 'rotate-180' : ''" />
                                    </button>

                                    <div
                                        x-show="open"
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
                                        class="absolute left-0 top-full mt-1.5 z-50 w-56 rounded-xl p-1.5 shadow-lg border border-border/80 bg-popover text-popover-foreground"
                                    >
                                        @foreach($item['items'] as $sub)
                                            <a
                                                href="{{ $sub['href'] }}"
                                                wire:navigate
                                                class="flex items-center w-full px-2 py-1.5 cursor-pointer rounded-lg text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ request()->is(ltrim($sub['href'], '/')) ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                            >
                                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'])" class="mr-2.5 h-4 w-4 shrink-0" />
                                                <span class="truncate text-sm">{{ $sub['title'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </li>
                            @else
                                {{-- Flat Nav Link --}}
                                <li class="relative flex h-full items-center">
                                    <a
                                        href="{{ $item['href'] }}"
                                        wire:navigate
                                        class="h-9 cursor-pointer px-3 inline-flex items-center rounded-md text-sm font-medium transition-colors {{ $isActive ? 'text-sidebar-foreground bg-sidebar-accent font-semibold' : 'text-sidebar-foreground/80 hover:text-sidebar-foreground hover:bg-sidebar-accent' }}"
                                    >
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="mr-2 h-4 w-4" />
                                        <span>{{ $item['title'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach

                        {{-- Overflow Menu for items beyond MAX_VISIBLE_ITEMS --}}
                        @if(count($overflowItems) > 0)
                            <li class="relative flex h-full items-center" x-data="{ open: false }" @click.outside="open = false">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    :class="open ? 'bg-sidebar-accent text-sidebar-foreground' : 'text-sidebar-foreground/80 hover:text-sidebar-foreground hover:bg-sidebar-accent'"
                                    class="h-9 cursor-pointer px-3 inline-flex items-center gap-1 rounded-md text-sm font-medium transition-colors"
                                    data-tooltip="{{ __('views.app_header.more_options') }}" aria-label="{{ __('views.app_header.more_options') }}"
                                >
                                    <x-hugeicons-more-horizontal class="h-5 w-5" />
                                </button>

                                <div
                                    x-show="open"
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
                                    class="absolute left-0 top-full mt-1.5 z-50 w-60 rounded-xl p-1.5 shadow-2xl border border-border/80 bg-popover text-popover-foreground"
                                >
                                    @foreach($overflowItems as $over)
                                        @php
                                            $hasOverGroups = !empty($over['groups']);
                                            $hasOverItems = !empty($over['items']);
                                            $isOverActive = request()->is(ltrim($over['href'] ?? '', '/'))
                                                || ($hasOverItems && collect($over['items'])->contains(fn($s) => request()->is(ltrim($s['href'] ?? '', '/'))))
                                                || ($hasOverGroups && collect($over['groups'])->contains(fn($g) => collect($g['items'] ?? [])->contains(fn($s) => request()->is(ltrim($s['href'] ?? '', '/')))));
                                        @endphp

                                        @if($hasOverGroups)
                                            <div
                                                class="relative"
                                                x-data="{ subOpen: false }"
                                                @mouseenter="subOpen = true"
                                                @mouseleave="subOpen = false"
                                            >
                                                <button
                                                    type="button"
                                                    @click="subOpen = !subOpen"
                                                    class="flex items-center justify-between w-full px-2 py-1.5 cursor-pointer rounded-lg text-sm text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ $isOverActive ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                                >
                                                    <div class="flex items-center gap-2 truncate">
                                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($over['icon'] ?? 'folder01')" class="h-4 w-4 shrink-0" />
                                                        <span class="truncate">{{ $over['title'] }}</span>
                                                    </div>
                                                    <x-hugeicons-chevron-right class="h-3.5 w-3.5 opacity-60 ml-2 shrink-0" />
                                                </button>

                                                <div
                                                    x-show="subOpen"
                                                    x-transition:enter="transition ease-out duration-100"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    x-transition:leave="transition ease-in duration-75"
                                                    x-transition:leave-start="opacity-100 scale-100"
                                                    x-transition:leave-end="opacity-0 scale-95" x-cloak
                                                    class="absolute left-full top-0 ml-1 z-50 w-60 max-h-[80vh] overflow-y-auto rounded-xl p-1.5 shadow-xl border border-border/80 bg-popover text-popover-foreground"
                                                >
                                                    @foreach($over['groups'] as $gIndex => $group)
                                                        <div class="py-1">
                                                            <div class="flex items-center gap-1.5 px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground/70">
                                                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($group['icon'] ?? 'folder01')" class="h-3.5 w-3.5 text-primary/80 shrink-0" />
                                                                <span class="truncate">{{ $group['title'] }}</span>
                                                            </div>
                                                            @foreach($group['items'] ?? [] as $sub)
                                                                <a
                                                                    href="{{ $sub['href'] ?? '#' }}"
                                                                    wire:navigate
                                                                    class="flex items-center w-full px-2 py-1.5 cursor-pointer rounded-lg text-sm text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ request()->is(ltrim($sub['href'] ?? '', '/')) ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                                                >
                                                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'] ?? 'folder-01')" class="mr-2 h-4 w-4 shrink-0" />
                                                                    <span class="truncate">{{ $sub['title'] }}</span>
                                                                </a>
                                                            @endforeach
                                                            @if($gIndex < count($over['groups']) - 1)
                                                                <div class="h-px bg-border/60 my-1"></div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @elseif($hasOverItems)
                                            <div
                                                class="relative"
                                                x-data="{ subOpen: false }"
                                                @mouseenter="subOpen = true"
                                                @mouseleave="subOpen = false"
                                            >
                                                <button
                                                    type="button"
                                                    @click="subOpen = !subOpen"
                                                    class="flex items-center justify-between w-full px-2 py-1.5 cursor-pointer rounded-lg text-sm text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ $isOverActive ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                                >
                                                    <div class="flex items-center gap-2 truncate">
                                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($over['icon'] ?? 'folder01')" class="h-4 w-4 shrink-0" />
                                                        <span class="truncate">{{ $over['title'] }}</span>
                                                    </div>
                                                    <x-hugeicons-chevron-right class="h-3.5 w-3.5 opacity-60 ml-2 shrink-0" />
                                                </button>

                                                <div
                                                    x-show="subOpen"
                                                    x-transition:enter="transition ease-out duration-100"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    x-transition:leave="transition ease-in duration-75"
                                                    x-transition:leave-start="opacity-100 scale-100"
                                                    x-transition:leave-end="opacity-0 scale-95" x-cloak
                                                    class="absolute left-full top-0 ml-1 z-50 w-56 rounded-xl p-1.5 shadow-xl border border-border/80 bg-popover text-popover-foreground"
                                                >
                                                    @foreach($over['items'] as $sub)
                                                        <a
                                                            href="{{ $sub['href'] ?? '#' }}"
                                                            wire:navigate
                                                            class="flex items-center w-full px-2 py-1.5 cursor-pointer rounded-lg text-sm text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ request()->is(ltrim($sub['href'] ?? '', '/')) ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                                        >
                                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'] ?? 'folder-01')" class="mr-2.5 h-4 w-4 shrink-0" />
                                                            <span class="truncate">{{ $sub['title'] }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <a
                                                href="{{ $over['href'] ?? '#' }}"
                                                wire:navigate
                                                class="flex items-center w-full px-2 py-1.5 cursor-pointer rounded-lg text-sm text-popover-foreground hover:bg-accent hover:text-accent-foreground transition-colors {{ $isOverActive ? 'bg-accent/80 font-medium text-accent-foreground' : '' }}"
                                            >
                                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($over['icon'] ?? 'folder-01')" class="mr-2.5 h-4 w-4 shrink-0" />
                                                <span class="truncate">{{ $over['title'] }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>

            {{-- Right Header Actions --}}
            <div class="ml-auto flex items-center space-x-1">
                @hook('header.actions.start')

                {{-- Search Icon Button (triggers ⌘K palette) --}}
                <x-nav-search
                    variant="header"
                    class="text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent" />

                @hook('header.actions', ['className' => 'text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent'])

                @php
                    $enableLocaleSelector = $general['enable_locale_selector'] ?? app(\App\Services\SettingsService::class)->bool('general.enable_locale_selector', true);
                @endphp

                @if($enableLocaleSelector)
                    {{-- Language Switcher Dropdown --}}
                    <x-language-switcher
                        :show-label="false"
                        class="text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent" />

                    <div class="h-4 w-px mx-0.5"></div>
                @endif

                @hook('header.actions.end')

                {{-- User Avatar Button & Dropdown --}}
                <div class="relative" x-data="{ userOpen: false }" @click.outside="userOpen = false">
                    <button
                        type="button"
                        @click="userOpen = !userOpen"
                        class="rounded-full p-0 cursor-pointer flex items-center justify-center hover:bg-transparent focus-visible:ring-0 {{ $unreadCount > 0 ? 'size-9' : 'size-8' }} relative"
                        aria-label="{{ __('views.app_header.user_menu') }}"
                    >
                        @if($unreadCount > 0)
                            <div class="p-0.5 rounded-full bg-linear-to-tr from-rose-500 via-pink-500 to-rose-500 shrink-0">
                                <div class="rounded-full p-[1px] bg-sidebar flex items-center justify-center shrink-0">
                                    <div class="size-7 overflow-hidden rounded-full shrink-0">
                                        @if($uAvatar)
                                            <img src="{{ $uAvatar }}" alt="{{ $uName }}" class="size-full object-cover">
                                        @else
                                            <div class="size-full flex items-center justify-center bg-neutral-200 text-black dark:bg-neutral-900 dark:text-white font-medium text-xs">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="absolute -top-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-sidebar animate-pulse"></span>
                        @else
                            <div class="size-8 aspect-square overflow-hidden rounded-full ring-1 ring-sidebar-border hover:ring-sidebar-foreground/30 transition-all shrink-0">
                                @if($uAvatar)
                                    <img src="{{ $uAvatar }}" alt="{{ $uName }}" class="size-full object-cover">
                                @else
                                    <div class="size-full flex items-center justify-center bg-neutral-200 text-black dark:bg-neutral-900 dark:text-white font-medium text-xs">
                                        {{ $initials }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </button>

                    {{-- User Dropdown Content --}}
                    <div
                        x-show="userOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
                        class="absolute right-0 top-full mt-5 z-50 w-64 rounded-2xl p-1.5 shadow-xl border border-border/50 dark:border-white/10 bg-neutral-100 dark:bg-neutral-950 text-popover-foreground"
                    >
                        <x-user-menu-content :admin-dir="$adminDir" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile Sheet Slide-over Drawer --}}
    <div
        x-show="mobileOpen" x-cloak
        class="relative z-50 lg:hidden"
    >
        {{-- Backdrop --}}
        <div
            x-show="mobileOpen"
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileOpen = false"
            class="fixed inset-0 backdrop-blur-xs"
        ></div>

        {{-- Slide Drawer --}}
        <div
            x-show="mobileOpen"
            x-transition:enter="transition ease-in-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-300 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 flex h-full w-72 max-w-[85vw] flex-col p-0 gap-0 bg-sidebar dark text-sidebar-foreground border-r border-sidebar-border shadow-2xl z-50"
        >
            <div class="flex h-16 items-center justify-between px-6 shrink-0 border-b border-sidebar-border">
                <a href="/{{ $adminDir }}" wire:navigate class="flex items-center space-x-2 text-sidebar-foreground">
                    <x-app-logo />
                </a>
                <button
                    type="button"
                    @click="mobileOpen = false"
                    class="h-8 w-8 text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground cursor-pointer rounded-lg flex items-center justify-center transition-colors"
                >
                    <x-hugeicons-cancel-01 class="h-5 w-5" />
                    <span class="sr-only">{{ __('views.shared.close') }}</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-3 py-4 space-y-4">
                @foreach($menuGroups as $group)
                    @if(count($group['items']) > 0)
                        <div class="flex flex-col space-y-1">
                            <span class="px-3 text-xs font-semibold uppercase tracking-wider text-sidebar-foreground/60">
                                {{ $group['label'] }}
                            </span>
                            @foreach($group['items'] as $item)
                                @php
                                    $hasChildren = !empty($item['items']) || !empty($item['groups']);
                                    $itemActive = request()->is(ltrim($item['href'], '/'));
                                @endphp

                                @if(!$hasChildren)
                                    <a
                                        href="{{ $item['href'] }}"
                                        wire:navigate
                                        class="flex items-center space-x-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground {{ $itemActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold' : '' }}"
                                    >
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-5 w-5 shrink-0" />
                                        <span>{{ $item['title'] }}</span>
                                    </a>
                                @else
                                    <div x-data="{ expanded: false }" class="w-full">
                                        <button
                                            type="button"
                                            @click="expanded = !expanded"
                                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium transition-colors cursor-pointer text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
                                        >
                                            <div class="flex items-center space-x-2.5">
                                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-5 w-5 shrink-0" />
                                                <span>{{ $item['title'] }}</span>
                                            </div>
                                            <x-hugeicons-chevron-right class="h-4 w-4 shrink-0 text-sidebar-foreground/60 transition-transform duration-200" ::class="expanded ? 'rotate-90' : ''" />
                                        </button>
                                        <div x-show="expanded" x-cloak class="space-y-1 pt-1 pl-3">
                                            @if(!empty($item['groups']))
                                                @foreach($item['groups'] as $grp)
                                                    <div class="flex items-center gap-1.5 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-sidebar-foreground/50">
                                                        <span>{{ $grp['title'] }}</span>
                                                    </div>
                                                    @foreach($grp['items'] as $sub)
                                                        <a
                                                            href="{{ $sub['href'] }}"
                                                            wire:navigate
                                                            class="flex items-center space-x-2 rounded-lg px-3 py-1.5 pl-6 text-sm transition-colors text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground {{ request()->is(ltrim($sub['href'], '/')) ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold' : '' }}"
                                                        >
                                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'])" class="mr-2 h-4 w-4" />
                                                            <span>{{ $sub['title'] }}</span>
                                                        </a>
                                                    @endforeach
                                                @endforeach
                                            @elseif(!empty($item['items']))
                                                @foreach($item['items'] as $sub)
                                                    <a
                                                        href="{{ $sub['href'] }}"
                                                        wire:navigate
                                                        class="flex items-center space-x-2 rounded-lg px-3 py-1.5 pl-6 text-sm transition-colors text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground {{ request()->is(ltrim($sub['href'], '/')) ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold' : '' }}"
                                                    >
                                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($sub['icon'])" class="mr-2 h-4 w-4" />
                                                        <span>{{ $sub['title'] }}</span>
                                                    </a>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- Inset content card with soft rounded corners --}}
    <div class="flex-1 flex flex-col min-h-0">
        <div class="relative flex-1 flex flex-col w-full bg-background rounded-t-2xl md:rounded-t-3xl shadow-sm overflow-hidden">
            {{-- Breadcrumb Sub-Bar on Desktop --}}
            <div class="relative hidden md:flex w-full border-b border-border/70 bg-background/95 z-20 overflow-visible">
                <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-linear-to-r from-transparent via-foreground/20 to-transparent"></div>
                <div class="mx-auto flex h-12 w-full items-center justify-start px-3 text-muted-foreground container overflow-visible">
                    <x-app-header-breadcrumb :breadcrumbs="$breadcrumbs" :show-home="true" />
                </div>
            </div>

            {{-- Main Page Content --}}
            <main class="flex-1 flex flex-col">
                @hook('content.before')
                {{ $slot }}
                @hook('content.after')
            </main>
        </div>
    </div>
</div>
