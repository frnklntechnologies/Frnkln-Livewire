@props([
    'variant' => 'sidebar',
    'class' => '',
])

@if($variant === 'header')
    <button
        type="button"
        @click="$dispatch('open-search')"
        class="group flex h-9 w-9 cursor-pointer items-center justify-center rounded-md transition-colors {{ $class ?: 'text-muted-foreground hover:text-foreground hover:bg-accent' }}"
        data-tooltip="{{ __('views.nav_search.search_the_system_ctrl_k') }}" aria-label="{{ __('views.nav_search.search_the_system_ctrl_k') }}"
    >
        <x-hugeicons-search-01 class="h-4 w-4 shrink-0 opacity-80 group-hover:opacity-100" />
        <span class="sr-only">{{ __('views.shared.search') }}</span>
    </button>
@else
    <button
        type="button"
        @click="$dispatch('open-search')"
        class="border-input bg-background text-muted-foreground hover:text-accent-foreground shadow-2xs relative flex h-9 w-60 cursor-pointer items-center justify-start rounded-md border px-3 py-2 text-left text-sm font-medium transition-colors sm:w-72 sm:px-4 sm:pr-12 md:w-80 lg:w-96 {{ $class }}"
    >
        <span class="inline-flex w-full min-w-0 items-center gap-2">
            <x-hugeicons-search-01 class="text-muted-foreground h-4 w-4 shrink-0" />
            <span class="inline-flex truncate font-normal">
                {{ __('views.nav_search.search_the_system') }}
            </span>
        </span>
        <kbd class="bg-muted pointer-events-none absolute right-1.5 top-1.5 hidden h-6 select-none items-center gap-1 rounded border px-1.5 font-mono text-[12px] font-medium opacity-100 sm:flex">
            <span class="text-xs">⌘</span>K
        </kbd>
    </button>

    <x-command-palette />
@endif
