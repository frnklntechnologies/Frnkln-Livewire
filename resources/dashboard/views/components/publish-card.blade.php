@props([
    'title' => null,
    'submitLabel' => null,
    'savingLabel' => null,
    'cancelHref' => '#',
    'cancelLabel' => null,
    'submitType' => 'submit',
    'disabled' => false,
])

<x-ui.card {{ $attributes->merge(['class' => 'gap-2']) }}>
    <x-ui.card-header>
        <x-ui.card-title>{{ $title ?: __('common.actions') }}</x-ui.card-title>
    </x-ui.card-header>
    <x-ui.card-content class="space-y-3 p-3.5">
        <div class="flex items-center justify-start gap-2">
            @if($submitType === 'submit')
                <x-save-button :label="$submitLabel" :saving-label="$savingLabel" :disabled="$disabled" />
            @else
                <x-ui.button
                    :type="$submitType"
                    :disabled="$disabled"
                    ::disabled="Boolean({{ $disabled ? 'true' : 'false' }} || ($data.isLockedByOther ?? false))"
                    loading-text="{{ $savingLabel ?: __('common.saving') }}"
                >
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ $submitLabel ?: __('common.save') }}</span>
                </x-ui.button>
            @endif

            @if($cancelHref)
                <x-ui.button variant="outline" as-child>
                    <a href="{{ $cancelHref }}">
                        {{ $cancelLabel ?: __('common.cancel') }}
                    </a>
                </x-ui.button>
            @endif
        </div>

        {{ $slot }}
    </x-ui.card-content>
</x-ui.card>
