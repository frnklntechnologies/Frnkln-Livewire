@props([
    'title',
    'description' => null,
    'backHref' => null,
    'backLabel' => 'Voltar',
    'actions' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6']) }}>
    <div class="flex items-center gap-3 sm:gap-4 min-w-0">
        @if($backHref)
            <x-ui.button variant="outline" size="icon" class="hover:text-accent-foreground shrink-0"
                href="{{ $backHref }}"
               
                aria-label="{{ $backLabel }}">
                <x-hugeicons-arrow-left-01 class="h-4 w-4" />
            </x-ui.button>
        @endif

        <div class="min-w-0 flex-1">
            @if($badge)
                <div class="flex items-center gap-2.5 flex-wrap">
                    <x-heading variant="small" :title="$title" no-margin />
                    {{ $badge }}
                </div>
                @if($description)
                    <p class="text-sm text-muted-foreground mt-0.5">{{ $description }}</p>
                @endif
            @else
                <x-heading variant="small" :title="$title" :description="$description" no-margin />
            @endif
        </div>
    </div>

    @if($actions || $slot->isNotEmpty())
        <div class="flex items-center gap-2.5 shrink-0 flex-wrap sm:flex-nowrap">
            {{ $actions ?? $slot }}
        </div>
    @endif
</div>
