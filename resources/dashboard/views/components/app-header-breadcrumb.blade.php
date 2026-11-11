@props([
    'breadcrumbs' => [],
    'showHome' => false,
    'class' => '',
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $homeHref = '/' . $adminDir;
    $currentPath = request()->path();
    $isHomeCurrent = $currentPath === $adminDir;

    $navService = app(\App\Services\DashboardNavigationService::class);
    $user = auth()->user();
    $navigation = $navService->buildNavigation($user, [], $adminDir);

    // Auto-infer breadcrumbs if empty
    $effectiveBreadcrumbs = $breadcrumbs;
    if (empty($effectiveBreadcrumbs)) {
        if ($currentPath === $adminDir) {
            $effectiveBreadcrumbs = [];
        } else {
            // Find in navigation
            foreach ($navigation['allItems'] as $item) {
                if ($navService->isActive($item['href'] ?? '', $adminDir)) {
                    $effectiveBreadcrumbs[] = ['title' => $item['title'], 'href' => $item['href']];
                    break;
                }
                foreach ($item['items'] ?? [] as $sub) {
                    if ($navService->isActive($sub['href'] ?? '', $adminDir)) {
                        $effectiveBreadcrumbs[] = ['title' => $item['title'], 'href' => $item['href'] !== '#' ? $item['href'] : null];
                        $effectiveBreadcrumbs[] = ['title' => $sub['title'], 'href' => $sub['href']];
                        break 2;
                    }
                }
            }
        }
    }

    $findChildren = function($title) use ($navigation) {
        foreach ($navigation['allItems'] as $item) {
            if (strcasecmp($item['title'] ?? '', $title) === 0 && !empty($item['items'])) {
                return $item['items'];
            }
        }
        return [];
    };
@endphp

<nav
    aria-label="{{ __('client.breadcrumb') }}"
    class="hidden md:flex items-center gap-1.5 sm:gap-2 text-sm sm:text-[15px] min-w-0 overflow-visible py-1 select-none {{ $class }}"
>
    @if($showHome)
        <a
            href="{{ $homeHref }}"
            wire:navigate
            class="group flex items-center justify-center p-1.5 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent/50 transition-colors shrink-0 {{ $isHomeCurrent ? 'text-foreground' : '' }}"
            data-tooltip="{{ __('common.sidebar.dashboard', ['default' => 'Dashboard']) }}"
            aria-label="{{ __('common.sidebar.dashboard', ['default' => 'Dashboard']) }}"
        >
            <x-hugeicons-home-04 class="h-4 w-4" />
        </a>
    @endif

    @if(empty($effectiveBreadcrumbs))
        <span class="text-muted-foreground/40 font-mono text-sm sm:text-[15px] shrink-0">
            /
        </span>
        <span
            class="flex items-center gap-1.5 px-2 py-1 text-sm sm:text-[15px] font-semibold text-foreground tracking-tight shrink-0"
            aria-current="page"
        >
            {{ __('common.sidebar.dashboard', ['default' => 'Dashboard']) }}
        </span>
    @else
        @foreach($effectiveBreadcrumbs as $index => $item)
            @php
                $isLast = $loop->last;
                $hasHref = !empty($item['href']) && $item['href'] !== '#';
                $title = is_array($item) ? ($item['title'] ?? '') : $item;
                $children = !$isLast ? $findChildren($title) : [];
            @endphp

            <span class="text-muted-foreground/40 font-mono text-sm sm:text-[15px] shrink-0">
                /
            </span>

            @if(!$isLast && !empty($children))
                @php
                    $targetHref = $hasHref ? $item['href'] : ($children[0]['href'] ?? null);
                @endphp
                {{-- Dropdown for non-last segment with child pages (Split trigger: text navigates, chevron opens menu) --}}
                <div class="relative flex items-center shrink-0" x-data="{ segmentOpen: false }">
                    <button
                        type="button"
                        @click.stop="segmentOpen = !segmentOpen"
                        class="group flex items-center gap-1.5 px-2 py-1 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent/50 transition-colors shrink-0 max-w-[160px] sm:max-w-[220px] cursor-pointer"
                        data-tooltip="{{ __('views.app_header_breadcrumb.view_related_pages') }}"
                        aria-label="{{ __('views.app_header_breadcrumb.view_related_pages') }}"
                    >
                        <span class="flex items-center">
                            <span class="font-medium truncate max-w-[140px] sm:max-w-[200px]">{{ $title }}</span>
                        </span>
                        <x-hugeicons-arrow-down-01 class="h-3 w-3 opacity-60" />
                    </button>

                    <div
                        x-show="segmentOpen"
                        @click.outside="segmentOpen = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-1 scale-95" x-cloak
                        class="absolute left-0 top-full mt-1.5 min-w-48 rounded-xl border border-border/80 bg-popover text-popover-foreground shadow-xl p-1.5 z-50"
                    >
                        @foreach($children as $child)
                            <a
                                href="{{ $child['href'] }}"
                                wire:navigate
                                @click="segmentOpen = false"
                                class="flex items-center px-2.5 py-1.5 font-medium rounded-lg hover:bg-accent hover:text-accent-foreground transition-colors {{ request()->is(ltrim($child['href'], '/')) ? 'bg-accent font-semibold text-accent-foreground' : '' }}"
                            >
                                {{ $child['title'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @elseif($isLast)
                <span
                    class="flex items-center gap-1.5 px-2 py-1 text-sm sm:text-[15px] font-semibold text-foreground tracking-tight truncate max-w-[180px] sm:max-w-[280px]"
                    aria-current="page"
                >
                    <span class="truncate">{{ $title }}</span>
                </span>
            @elseif($hasHref)
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    class="group flex items-center gap-1.5 px-2 py-1 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent/50 transition-colors shrink-0 max-w-[160px] sm:max-w-[220px]"
                >
                    <span class="font-medium truncate">{{ $title }}</span>
                </a>
            @else
                <span class="group flex items-center gap-1.5 px-2 py-1 rounded-md text-muted-foreground shrink-0 max-w-[160px] sm:max-w-[220px]">
                    <span class="font-medium truncate">{{ $title }}</span>
                </span>
            @endif
        @endforeach
    @endif
</nav>
