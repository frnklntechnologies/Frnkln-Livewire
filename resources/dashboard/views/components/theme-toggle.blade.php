@props([
    'class' => '',
])

<x-ui.dropdown align="end" width="w-36">
    <x-slot:trigger>
        <button
            type="button"
            class="h-9 w-9 rounded-md text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center transition-colors relative {{ $class }}"
            data-tooltip="{{ __('views.theme_toggle.toggle_theme') }}" aria-label="{{ __('views.theme_toggle.toggle_theme') }}"
        >
            <x-hugeicons-sun-01 class="h-[1.2rem] w-[1.2rem] scale-100 rotate-0 transition-all dark:scale-0 dark:-rotate-90" />
            <x-hugeicons-moon-02 class="absolute h-[1.2rem] w-[1.2rem] scale-0 rotate-90 transition-all dark:scale-100 dark:rotate-0" />
            <span class="sr-only">{{ __('views.theme_toggle.toggle_theme') }}</span>
        </button>
    </x-slot:trigger>

    <div class="flex flex-col gap-0.5">
        <button
            type="button"
            @click="$store.appearance.set('light')"
            :class="$store.appearance.current === 'light' ? 'bg-accent text-accent-foreground font-medium' : 'text-foreground'"
            class="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-sm cursor-pointer hover:bg-accent hover:text-accent-foreground dark:hover:bg-sidebar-accent dark:hover:text-sidebar-accent-foreground transition-colors"
        >
            <div class="flex items-center gap-2">
                <x-hugeicons-sun-01 class="h-4 w-4" />
                <span>{{ __('common.light', ['default' => 'Claro']) }}</span>
            </div>
            <template x-if="$store.appearance.current === 'light'">
                <x-hugeicons-checkmark-badge-01 class="h-3.5 w-3.5 text-primary" />
            </template>
        </button>
        <button
            type="button"
            @click="$store.appearance.set('dark')"
            :class="$store.appearance.current === 'dark' ? 'bg-accent text-accent-foreground font-medium' : 'text-foreground'"
            class="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-sm cursor-pointer hover:bg-accent hover:text-accent-foreground dark:hover:bg-sidebar-accent dark:hover:text-sidebar-accent-foreground transition-colors"
        >
            <div class="flex items-center gap-2">
                <x-hugeicons-moon-02 class="h-4 w-4" />
                <span>{{ __('common.dark', ['default' => 'Escuro']) }}</span>
            </div>
            <template x-if="$store.appearance.current === 'dark'">
                <x-hugeicons-checkmark-badge-01 class="h-3.5 w-3.5 text-primary" />
            </template>
        </button>
        <button
            type="button"
            @click="$store.appearance.set('system')"
            :class="$store.appearance.current === 'system' ? 'bg-accent text-accent-foreground font-medium' : 'text-foreground'"
            class="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-sm cursor-pointer hover:bg-accent hover:text-accent-foreground dark:hover:bg-sidebar-accent dark:hover:text-sidebar-accent-foreground transition-colors"
        >
            <div class="flex items-center gap-2">
                <x-icons.monitor class="h-4 w-4" />
                <span>{{ __('common.system', ['default' => 'Sistema']) }}</span>
            </div>
            <template x-if="$store.appearance.current === 'system'">
                <x-hugeicons-checkmark-badge-01 class="h-3.5 w-3.5 text-primary" />
            </template>
        </button>
    </div>
</x-ui.dropdown>
