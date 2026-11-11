@props([
    'class' => '',
])

<div
    {{ $attributes->merge(['class' => 'inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800 ' . $class]) }}
>
    {{-- Light --}}
    <button
        type="button"
        @click="$store.appearance.set('light')"
        :class="$store.appearance.current === 'light'
            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60'"
        class="flex items-center rounded-md px-3.5 py-1.5 transition-colors cursor-pointer select-none"
    >
        <x-hugeicons-sun-01 class="-ml-1 mr-1.5 h-4 w-4 shrink-0" />
        <span class="text-sm font-medium">{{ __('common.light') ?: (__('appearance.account.light')) }}</span>
    </button>

    {{-- Dark --}}
    <button
        type="button"
        @click="$store.appearance.set('dark')"
        :class="$store.appearance.current === 'dark'
            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60'"
        class="flex items-center rounded-md px-3.5 py-1.5 transition-colors cursor-pointer select-none"
    >
        <x-hugeicons-moon-02 class="-ml-1 mr-1.5 h-4 w-4 shrink-0" />
        <span class="text-sm font-medium">{{ __('common.dark') ?: (__('appearance.account.dark')) }}</span>
    </button>

    {{-- System --}}
    <button
        type="button"
        @click="$store.appearance.set('system')"
        :class="$store.appearance.current === 'system'
            ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
            : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60'"
        class="flex items-center rounded-md px-3.5 py-1.5 transition-colors cursor-pointer select-none"
    >
        <x-icons.monitor class="-ml-1 mr-1.5 h-4 w-4 shrink-0" />
        <span class="text-sm font-medium">{{ __('common.system') ?: (__('appearance.account.system')) }}</span>
    </button>
</div>
