@props([
    'label' => null,
    'savingLabel' => null,
    'disabled' => false,
])

{{--
    Split "save" button for CRUD forms. Must sit inside the <form>: it submits `_after_save`
    (`stay` = keep editing, `exit` = back to the listing), read by Concerns\RedirectsAfterSave.
    The last choice is remembered per browser.
--}}
<div
    x-data="{
        mode: 'stay',
        open: false,
        storageKey: 'frnkln.after_save',
        init() {
            try {
                const saved = localStorage.getItem(this.storageKey);
                if (saved === 'stay' || saved === 'exit') this.mode = saved;
            } catch (e) {}
        },
        choose(mode) {
            this.mode = mode;
            this.open = false;
            try { localStorage.setItem(this.storageKey, mode); } catch (e) {}
        },
    }"
    @keydown.escape="open = false"
    @click.outside="open = false"
    {{ $attributes->merge(['class' => 'relative inline-flex [&>[data-slot=button]:first-of-type]:rounded-r-none [&>[data-slot=button]:last-of-type]:rounded-l-none']) }}
>
    <input type="hidden" name="_after_save" :value="mode" />

    <x-ui.button
        type="submit"
        :disabled="$disabled"
        ::disabled="Boolean({{ $disabled ? 'true' : 'false' }} || ($data.isLockedByOther ?? false))"
        loading-text="{{ $savingLabel ?: __('common.saving') }}"
    >
        <x-hugeicons-floppy-disk x-show="mode === 'stay'" class="mr-2 h-4 w-4" />
        <x-hugeicons-logout-03 x-show="mode === 'exit'" x-cloak class="mr-2 h-4 w-4" />
        <span x-show="mode === 'stay'">{{ $label ?: __('common.save') }}</span>
        <span x-show="mode === 'exit'" x-cloak>{{ __('common.save_and_exit') }}</span>
    </x-ui.button>

    <x-ui.button
        type="button"
        size="icon"
        class="border-l border-primary-foreground/20"
        @click="open = !open"
        ::aria-expanded="open"
        aria-haspopup="menu"
        aria-label="{{ __('common.save_options') }}"
        :disabled="$disabled"
    >
        <x-hugeicons-arrow-down-01 class="h-4 w-4 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
    </x-ui.button>

    <div
        x-show="open"
        x-cloak
        x-transition.origin.top.left
        role="menu"
        class="absolute left-0 top-full z-50 mt-1.5 w-64 rounded-lg border bg-popover p-1 text-popover-foreground shadow-md"
    >
        <p class="px-2 pb-1 pt-1.5 text-xs font-medium text-muted-foreground">{{ __('common.after_saving') }}</p>

        @foreach([
            'stay' => ['label' => __('common.continue_editing'), 'hint' => __('common.continue_editing_hint')],
            'exit' => ['label' => __('common.back_to_listing'), 'hint' => __('common.back_to_listing_hint')],
        ] as $mode => $option)
            <button
                type="button"
                role="menuitemradio"
                :aria-checked="mode === '{{ $mode }}'"
                @click="choose('{{ $mode }}')"
                class="flex w-full cursor-pointer items-start gap-2.5 rounded-md px-2 py-2 text-left transition-colors hover:bg-accent hover:text-accent-foreground"
            >
                <span
                    class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full border transition-colors"
                    :class="mode === '{{ $mode }}' ? 'border-primary' : 'border-muted-foreground/50'"
                >
                    <span x-show="mode === '{{ $mode }}'" class="size-2 rounded-full bg-primary"></span>
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-medium">{{ $option['label'] }}</span>
                    <span class="block text-xs text-muted-foreground">{{ $option['hint'] }}</span>
                </span>
            </button>
        @endforeach
    </div>
</div>
