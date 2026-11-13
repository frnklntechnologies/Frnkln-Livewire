@props([
    'adminDir' => null,
    'name' => null,
    'pluginMenus' => [],
    'pluginSettings' => [],
    'auth' => [],
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $adminTitle = ($name ?? null) ?: \Frnkln\Support\Helpers::adminTitle();
    $user = auth()->user();
    $userName = $user?->name ?? __('client.user');
    $userEmail = $user?->email ?? '';
    $userAvatar = $user?->avatar ?? null;
    $initials = collect(explode(' ', $userName))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $unreadCount = $user ? app(\App\Services\NotificationService::class)->getUnreadCount($user) : 0;

    $navService = app(\App\Services\DashboardNavigationService::class);
    $navigation = $navService->buildNavigation($user, is_array($pluginMenus) ? $pluginMenus : [], $adminDir);
    $menuGroups = $navigation['menuGroups'];
    $currentPath = request()->path();
    $isActive = fn (string $url): bool => $navService->isActive($url, $adminDir);
    $formatTitle = fn (?string $title): string => $navService->formatTitle($title);
@endphp

{{-- 1. Desktop Sidebar Gap (reserves space for the fixed sidebar container) --}}
<div
    data-slot="sidebar-gap"
    class="relative bg-transparent transition-[width] duration-200 ease-linear shrink-0 hidden md:block"
    :class="sidebarOpen ? 'w-64' : 'w-16'"
></div>

{{-- 2. Desktop Fixed Sidebar Container --}}
<div
    data-slot="sidebar-container"
    :class="sidebarOpen ? 'w-64' : 'w-16'"
    class="fixed inset-y-0 left-0 z-20 hidden h-svh transition-[width] duration-200 ease-linear md:flex p-2 shrink-0 group"
    :data-state="sidebarOpen ? 'expanded' : 'collapsed'"
    :data-collapsible="sidebarOpen ? '' : 'icon'"
    data-variant="inset"
    data-side="left"
    data-slot="sidebar"
>
    <div
        data-sidebar="sidebar"
        data-slot="sidebar-inner"
        class="bg-sidebar text-sidebar-foreground flex h-full w-full flex-col select-none rounded-lg relative"
    >
        {{-- Sidebar Header --}}
        <div data-slot="sidebar-header" data-sidebar="header" class="flex flex-col gap-2 px-2 py-1">
            <ul data-slot="sidebar-menu" class="flex w-full min-w-0 flex-col gap-1">
                <li data-slot="sidebar-menu-item" class="group/menu-item relative flex items-center justify-between">
                    <a
                        href="/{{ $adminDir }}"
                        wire:navigate
                        class="flex w-full items-center gap-2 rounded-md p-3 text-left text-sm font-medium transition-[color,background-color,padding] duration-200 ease-linear hover:bg-sidebar-accent hover:text-sidebar-accent-foreground text-sidebar-foreground cursor-pointer overflow-hidden group-data-[collapsible=icon]:p-1"
                        aria-label="{{ $adminTitle }}"
                    >
                        <x-app-logo />
                    </a>
                </li>
            </ul>
        </div>

        {{-- Sidebar Content (Scrollable) --}}
        <div
            data-slot="sidebar-content"
            data-sidebar="content"
            class="sidebar-scrollbar flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto overflow-x-hidden group-data-[collapsible=icon]:overflow-visible px-2 py-1"
        >
            @hook('sidebar.content.start')

            @foreach($menuGroups as $group)
                @if(!empty($group['items']))
                    <div data-slot="sidebar-group" data-sidebar="group" class="relative flex w-full min-w-0 flex-col py-1">
                        <div
                            data-slot="sidebar-group-label"
                            data-sidebar="group-label"
                            class="text-sidebar-foreground/70 flex h-8 shrink-0 items-center rounded-md px-2 text-xs font-medium group-data-[collapsible=icon]:h-6 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0"
                        >
                            <span class="truncate group-data-[collapsible=icon]:hidden">
                                {{ $group['label'] }}
                            </span>
                            <hr class="hidden w-4 border-t border-sidebar-foreground/30 group-data-[collapsible=icon]:block" />
                        </div>

                        <ul data-slot="sidebar-menu" class="flex w-full min-w-0 flex-col gap-1">
                            @foreach($group['items'] as $item)
                                @php
                                    $itemTitle = $formatTitle($item['title'] ?? '');
                                    $itemHref = $item['href'] ?? '#';
                                    $subItems = $item['items'] ?? [];
                                    $subGroups = $item['groups'] ?? [];
                                    // Only the most specific sibling link is active (e.g. Widgets, not Themes, on /themes/widgets).
                                    $siblingHrefs = array_values(array_filter([...array_column($subItems, 'href'), ...collect($subGroups)->flatMap(fn ($group) => array_column($group['items'] ?? [], 'href'))->all()], 'is_string'));
                                    $isSubActive = fn (string $url): bool => $navService->isActiveAmong($url, $siblingHrefs, $adminDir);
                                    $hasSubs = !empty($subItems) || !empty($subGroups);
                                    $iconName = $item['icon'] ?? 'folder-01';

                                    $isItemActive = $isActive($itemHref);
                                    if ($hasSubs && !$isItemActive) {
                                        foreach ($subItems as $sub) {
                                            if ($isActive($sub['href'] ?? '#')) {
                                                $isItemActive = true;
                                                break;
                                            }
                                        }
                                        if (!$isItemActive) {
                                            foreach ($subGroups as $sg) {
                                                foreach ($sg['items'] ?? [] as $sub) {
                                                    if ($isActive($sub['href'] ?? '#')) {
                                                        $isItemActive = true;
                                                        break 2;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                @endphp

                                @if($hasSubs)
                                    <li
                                        data-slot="sidebar-menu-item"
                                        class="group/menu-item relative"
                                        x-data="{
                                            titleKey: 'menu_expanded:' + @js($itemTitle),
                                            open: {{ json_encode($isItemActive) }},
                                            hoverFlyout: false,
                                            init() {
                                                const stored = localStorage.getItem(this.titleKey);
                                                if (stored !== null) {
                                                    this.open = stored === 'true' || {{ json_encode($isItemActive) }};
                                                }
                                            },
                                            toggle() {
                                                this.open = !this.open;
                                                try {
                                                    localStorage.setItem(this.titleKey, this.open ? 'true' : 'false');
                                                } catch (e) {}
                                            }
                                        }"
                                        @mouseenter="hoverFlyout = true"
                                        @mouseleave="hoverFlyout = false"
                                    >
                                        {{-- Parent Trigger Button --}}
                                        <button
                                            type="button"
                                            @click="toggle()"
                                            class="flex w-full items-center gap-2 overflow-hidden rounded-md border border-transparent px-2 py-1.5 text-left text-sm transition-colors cursor-pointer group-data-[collapsible=icon]:size-8 group-data-[collapsible=icon]:p-2 group-data-[collapsible=icon]:justify-center {{ $isItemActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                            data-tooltip="{{ $itemTitle }}" aria-label="{{ $itemTitle }}"
                                        >
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="size-4 shrink-0" />
                                            <span class="truncate flex-1 group-data-[collapsible=icon]:hidden">{{ $itemTitle }}</span>
                                            <x-hugeicons-chevron-right class="ml-auto size-4 group-data-[collapsible=icon]:hidden"
                                                ::class="open ? 'rotate-90' : ''" />
                                        </button>

                                        {{-- Expanded In-Sidebar Subitems --}}
                                        <div
                                            x-show="open"
                                            class="group-data-[collapsible=icon]:hidden border-sidebar-border ml-3.5 flex min-w-0 translate-x-px flex-col gap-1 border-l py-0.5 pl-2.5 mt-1"
                                        >
                                            @if(!empty($subGroups))
                                                @foreach($subGroups as $sg)
                                                    <div class="px-2 pt-1 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">
                                                        {{ $sg['title'] }}
                                                    </div>
                                                    @foreach($sg['items'] ?? [] as $sub)
                                                        @php
                                                            $subTitle = $formatTitle($sub['title'] ?? '');
                                                            $subHref = $sub['href'] ?? '#';
                                                            $subActive = $isSubActive($subHref);
                                                        @endphp
                                                        <a
                                                            href="{{ $subHref }}"
                                                            wire:navigate
                                                            class="flex h-7 min-w-0 -translate-x-px items-center gap-2 overflow-hidden rounded-md border border-transparent px-2 text-sm transition-colors cursor-pointer {{ $subActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                                        >
                                                            <span class="truncate">{{ $subTitle }}</span>
                                                        </a>
                                                    @endforeach
                                                @endforeach
                                            @endif

                                            @foreach($subItems as $sub)
                                                @php
                                                    $subTitle = $formatTitle($sub['title'] ?? '');
                                                    $subHref = $sub['href'] ?? '#';
                                                    $subActive = $isSubActive($subHref);
                                                @endphp
                                                <a
                                                    href="{{ $subHref }}"
                                                    wire:navigate
                                                    class="flex h-7 min-w-0 -translate-x-px items-center gap-2 overflow-hidden rounded-md border border-transparent px-2 text-sm transition-colors cursor-pointer {{ $subActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                                >
                                                    <span class="truncate">{{ $subTitle }}</span>
                                                </a>
                                            @endforeach
                                        </div>

                                        {{-- Collapsed Mode Flyout (HoverCard on Icon Mode) --}}
                                        <div
                                            x-show="hoverFlyout && !sidebarOpen"
                                            x-transition:enter="transition ease-out duration-200"
                                            x-transition:enter-start="opacity-0 -translate-x-2 scale-95"
                                            x-transition:enter-end="opacity-100 translate-x-0 scale-100"
                                            x-transition:leave="transition ease-in duration-100"
                                            x-transition:leave-start="opacity-100 translate-x-0 scale-100"
                                            x-transition:leave-end="opacity-0 -translate-x-1 scale-95" x-cloak
                                            class="absolute left-full top-0 w-60 pl-2 z-50 origin-top-left pointer-events-auto"
                                        >
                                          <div class="w-52 rounded-xl bg-popover text-popover-foreground border shadow-xl p-2">
                                            <div class="px-2 py-1 text-xs font-semibold text-muted-foreground border-b border-border/60 mb-1">
                                                {{ $itemTitle }}
                                            </div>
                                            <div class="flex flex-col gap-1 max-h-72 overflow-y-auto">
                                                @if(!empty($subGroups))
                                                    @foreach($subGroups as $sg)
                                                        <div class="px-2 pt-1 text-[10px] font-semibold text-muted-foreground uppercase">
                                                            {{ $sg['title'] }}
                                                        </div>
                                                        @foreach($sg['items'] ?? [] as $sub)
                                                            <a
                                                                href="{{ $sub['href'] ?? '#' }}"
                                                                wire:navigate
                                                                class="flex items-center gap-2 px-2 py-1.5 text-xs rounded-md transition-colors hover:bg-accent hover:text-accent-foreground {{ $isSubActive($sub['href'] ?? '#') ? 'bg-accent font-semibold' : '' }}"
                                                            >
                                                                <span class="truncate">{{ $formatTitle($sub['title'] ?? '') }}</span>
                                                            </a>
                                                        @endforeach
                                                    @endforeach
                                                @endif
                                                @foreach($subItems as $sub)
                                                    <a
                                                        href="{{ $sub['href'] ?? '#' }}"
                                                        wire:navigate
                                                        class="flex items-center gap-2 px-2 py-1.5 text-xs rounded-md transition-colors hover:bg-accent hover:text-accent-foreground {{ $isSubActive($sub['href'] ?? '#') ? 'bg-accent font-semibold' : '' }}"
                                                    >
                                                        <span class="truncate">{{ $formatTitle($sub['title'] ?? '') }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                          </div>
                                        </div>
                                    </li>
                                @else
                                    <li
                                        data-slot="sidebar-menu-item"
                                        class="group/menu-item relative"
                                        x-data="{ hoverTooltip: false }"
                                        @mouseenter="hoverTooltip = true"
                                        @mouseleave="hoverTooltip = false"
                                    >
                                        <a
                                            href="{{ $itemHref }}"
                                            wire:navigate
                                            class="flex w-full items-center gap-2 overflow-hidden rounded-md border border-transparent px-2 py-1.5 text-left text-sm transition-colors cursor-pointer group-data-[collapsible=icon]:size-8 group-data-[collapsible=icon]:p-2 group-data-[collapsible=icon]:justify-center {{ $isItemActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground' }}"
                                        >
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="size-4 shrink-0" />
                                            <span class="truncate group-data-[collapsible=icon]:hidden">{{ $itemTitle }}</span>
                                        </a>

                                        {{-- Collapsed Mode Tooltip --}}
                                        <div
                                            x-show="hoverTooltip && !sidebarOpen"
                                            x-transition:enter="transition ease-out duration-100"
                                            x-transition:enter-start="opacity-0 translate-x-1"
                                            x-transition:enter-end="opacity-100 translate-x-0" x-cloak
                                            class="absolute left-full top-1/2 -translate-y-1/2 ml-2 rounded-md bg-popover text-popover-foreground border px-2.5 py-1 text-xs shadow-md z-50 whitespace-nowrap pointer-events-none"
                                        >
                                            {{ $itemTitle }}
                                        </div>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach

            @hook('sidebar.content.end')
        </div>

        {{-- Sidebar Footer (NavUser) --}}
        <div data-slot="sidebar-footer" data-sidebar="footer" class="p-2 border-t border-sidebar-border/40 relative" x-data="{ userMenuOpen: false }">
            @hook('sidebar.footer.start')

            <button
                type="button"
                @click="userMenuOpen = !userMenuOpen"
                class="flex w-full items-center gap-2 rounded-lg p-1.5 text-left text-sm transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground text-sidebar-foreground cursor-pointer group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0"
            >
                <div class="relative size-8 shrink-0">
                    <div class="size-full overflow-hidden rounded-full {{ $unreadCount > 0 ? 'ring-2 ring-rose-500' : 'ring-1 ring-border' }}">
                        @if($userAvatar)
                            <img src="{{ $userAvatar }}" alt="{{ $userName }}" class="size-full object-cover">
                        @else
                            <div class="size-full flex items-center justify-center bg-neutral-300 text-black dark:bg-neutral-800 dark:text-white font-medium text-xs">
                                {{ $initials }}
                            </div>
                        @endif
                    </div>
                    @if($unreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-rose-500 ring-2 ring-sidebar animate-pulse" aria-label="{{ __('views.notifications_notification_bell.notifications') }}"></span>
                    @endif
                </div>

                <div class="grid flex-1 text-left text-sm leading-tight min-w-0 group-data-[collapsible=icon]:hidden">
                    <span class="truncate font-medium text-sidebar-foreground">{{ $userName }}</span>
                    <span class="text-sidebar-foreground/70 truncate text-xs">{{ $userEmail }}</span>
                </div>

                <x-hugeicons-unfold-more class="ml-auto size-4 shrink-0 text-sidebar-foreground/70 group-data-[collapsible=icon]:hidden" />
            </button>

            {{-- User Menu Content Dropdown --}}
            <div
                x-show="userMenuOpen"
                @click.outside="userMenuOpen = false"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-1 scale-95" x-cloak
                class="absolute bottom-full left-0 mb-2 w-64 rounded-2xl dark [color-scheme:dark] bg-neutral-950 text-sidebar-foreground border border-white/10 shadow-2xl shadow-black/40 backdrop-blur-md p-1.5 z-50"
            >
                <x-user-menu-content :user="$user" :admin-dir="$adminDir" />
            </div>

            @hook('sidebar.footer.end')
        </div>

        {{-- Sidebar Interactive Resize Rail --}}
        <div
            data-slot="sidebar-rail"
            class="absolute -right-1 top-0 bottom-0 w-1 cursor-col-resize select-none hidden md:block hover:bg-primary/20 transition-colors"
            @click="toggleSidebar()"
            title="{{ __('views.shared.toggle_sidebar') }}"
        ></div>
    </div>
</div>

{{-- 3. Mobile Slide-out Drawer (Sheet) with 100% parity --}}
<div x-show="openMobile" class="fixed inset-0 z-50 md:hidden" x-cloak>
    <div
        x-show="openMobile"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="openMobile = false"
        class="fixed inset-0 backdrop-blur-xs"
    ></div>

    <div
        x-show="openMobile"
        x-transition:enter="transition ease-in-out duration-300 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-300 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 z-50 h-full w-72 bg-sidebar text-sidebar-foreground shadow-2xl flex flex-col p-2"
    >
        {{-- Mobile Drawer Header --}}
        <div class="flex items-center justify-between p-2 border-b border-sidebar-border">
            <a href="/{{ $adminDir }}" wire:navigate class="flex items-center gap-2 text-sidebar-foreground">
                <x-app-logo />
            </a>
            <button
                type="button"
                @click="openMobile = false"
                class="h-8 w-8 text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground cursor-pointer rounded-lg flex items-center justify-center"
            >
                <x-hugeicons-cancel-01 class="h-5 w-5" />
            </button>
        </div>

        {{-- Mobile Drawer Content --}}
        <div class="sidebar-scrollbar flex-1 overflow-y-auto px-1 py-2 space-y-4">
            @foreach($menuGroups as $group)
                @if(!empty($group['items']))
                    <div class="space-y-1">
                        <div class="px-2 text-xs font-semibold text-sidebar-foreground/70 uppercase">
                            {{ $group['label'] }}
                        </div>
                        @foreach($group['items'] as $item)
                            @php
                                $itemTitle = $formatTitle($item['title'] ?? '');
                                $itemHref = $item['href'] ?? '#';
                                $subItems = $item['items'] ?? [];
                                $subGroups = $item['groups'] ?? [];
                                // Only the most specific sibling link is active (e.g. Widgets, not Themes, on /themes/widgets).
                                $siblingHrefs = array_values(array_filter([...array_column($subItems, 'href'), ...collect($subGroups)->flatMap(fn ($group) => array_column($group['items'] ?? [], 'href'))->all()], 'is_string'));
                                $isSubActive = fn (string $url): bool => $navService->isActiveAmong($url, $siblingHrefs, $adminDir);
                                $hasSubs = !empty($subItems) || !empty($subGroups);
                                $iconName = $item['icon'] ?? 'folder-01';
                                $isItemActive = $isActive($itemHref);
                            @endphp

                            @if($hasSubs)
                                <div x-data="{ open: false }" class="space-y-1">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        class="flex w-full items-center justify-between rounded-md px-2 py-1.5 text-sm text-sidebar-foreground/80 hover:bg-sidebar-accent cursor-pointer"
                                    >
                                        <span class="flex items-center gap-2">
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="size-4 shrink-0" />
                                            <span>{{ $itemTitle }}</span>
                                        </span>
                                        <x-hugeicons-chevron-right class="size-4" ::class="open ? 'rotate-90' : ''" />
                                    </button>
                                    <div x-show="open" class="ml-4 border-l border-sidebar-border pl-2 space-y-1 py-1">
                                        @if(!empty($subGroups))
                                            @foreach($subGroups as $sg)
                                                <div class="px-2 pt-1 text-[10px] font-semibold text-muted-foreground uppercase">
                                                    {{ $sg['title'] }}
                                                </div>
                                                @foreach($sg['items'] ?? [] as $sub)
                                                    <a
                                                        href="{{ $sub['href'] ?? '#' }}"
                                                        wire:navigate
                                                        class="block rounded-md px-2 py-1.5 text-sm text-sidebar-foreground/70 hover:bg-sidebar-accent {{ $isSubActive($sub['href'] ?? '#') ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold' : '' }}"
                                                    >
                                                        {{ $formatTitle($sub['title'] ?? '') }}
                                                    </a>
                                                @endforeach
                                            @endforeach
                                        @endif
                                        @foreach($subItems as $sub)
                                            <a
                                                href="{{ $sub['href'] ?? '#' }}"
                                                wire:navigate
                                                class="block rounded-md px-2 py-1.5 text-sm text-sidebar-foreground/70 hover:bg-sidebar-accent {{ $isSubActive($sub['href'] ?? '#') ? 'bg-sidebar-accent text-sidebar-accent-foreground font-semibold' : '' }}"
                                            >
                                                {{ $formatTitle($sub['title'] ?? '') }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a
                                    href="{{ $itemHref }}"
                                    wire:navigate
                                    class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm {{ $isItemActive ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-sidebar-foreground/80 hover:bg-sidebar-accent' }}"
                                >
                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="size-4 shrink-0" />
                                    <span>{{ $itemTitle }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Mobile Drawer Footer --}}
        <div class="p-2 border-t border-sidebar-border" x-data="{ userMenuOpen: false }">
            <button
                type="button"
                @click="userMenuOpen = !userMenuOpen"
                class="flex w-full items-center gap-2 rounded-lg p-2 text-left text-sm text-sidebar-foreground hover:bg-sidebar-accent cursor-pointer"
            >
                <div class="size-8 shrink-0 overflow-hidden rounded-full ring-1 ring-border">
                    @if($userAvatar)
                        <img src="{{ $userAvatar }}" alt="{{ $userName }}" class="size-full object-cover">
                    @else
                        <div class="size-full flex items-center justify-center bg-neutral-300 text-black font-medium text-xs">
                            {{ $initials }}
                        </div>
                    @endif
                </div>
                <div class="grid flex-1 text-left text-sm leading-tight min-w-0">
                    <span class="truncate font-medium text-sidebar-foreground">{{ $userName }}</span>
                    <span class="text-sidebar-foreground/70 truncate text-xs">{{ $userEmail }}</span>
                </div>
                <x-hugeicons-unfold-more class="ml-auto size-4 shrink-0 text-sidebar-foreground/70" />
            </button>

            <div
                x-show="userMenuOpen"
                @click.outside="userMenuOpen = false"
                class="mt-2 w-full rounded-2xl dark [color-scheme:dark] bg-neutral-950 text-sidebar-foreground border border-white/10 p-1.5" x-cloak
            >
                <x-user-menu-content :user="$user" :admin-dir="$adminDir" />
            </div>
        </div>
    </div>
</div>
