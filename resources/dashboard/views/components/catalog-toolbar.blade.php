@props([
    'tabs' => [],
    'active' => 'all',
    'placeholder' => '',
    'searchValue' => '',
    'searchAction' => null,
    'hiddenFields' => [],
])

{{-- Shared toolbar for catalog pages (plugins/themes): search, status tabs with counts and grid/list switch.
     Needs `viewMode`, `setViewMode()` and, in client mode, `search`/`statusFilter` in the parent Alpine scope. --}}
<div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center">
    <div class="inline-flex h-9 w-full shrink-0 items-center gap-1 overflow-x-auto rounded-lg bg-muted p-[3px] text-muted-foreground lg:w-auto" role="tablist">
        @foreach ($tabs as $tab)
            @php
                $tabClasses = 'inline-flex h-full items-center gap-2 whitespace-nowrap rounded-md px-3 text-xs font-medium transition-all cursor-pointer';
            @endphp
            @if (! empty($tab['href']))
                <a
                    href="{{ $tab['href'] }}"
                    wire:navigate
                    role="tab"
                    aria-selected="{{ $active === $tab['key'] ? 'true' : 'false' }}"
                    class="{{ $tabClasses }} {{ $active === $tab['key'] ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <x-ui.badge variant="neutral" class="tabular-nums">{{ $tab['count'] }}</x-ui.badge>
                </a>
            @else
                <button
                    type="button"
                    role="tab"
                    @click="statusFilter = '{{ $tab['key'] }}'"
                    :aria-selected="statusFilter === '{{ $tab['key'] }}'"
                    :class="statusFilter === '{{ $tab['key'] }}' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                    class="{{ $tabClasses }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <x-ui.badge variant="neutral" class="tabular-nums">{{ $tab['count'] }}</x-ui.badge>
                </button>
            @endif
        @endforeach
    </div>

    <div class="flex flex-1 items-center gap-2">
        @if ($searchAction)
            <form method="GET" action="{{ $searchAction }}" class="relative flex-1 lg:max-w-sm">
                @foreach ($hiddenFields as $field => $fieldValue)
                    <input type="hidden" name="{{ $field }}" value="{{ $fieldValue }}">
                @endforeach
                <x-hugeicons-search-01 class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <x-ui.input type="search" name="search" :value="$searchValue" :placeholder="$placeholder" class="w-full pl-9" />
            </form>
        @else
            <div class="relative flex-1 lg:max-w-sm">
                <x-hugeicons-search-01 class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <x-ui.input type="search" x-model="search" :placeholder="$placeholder" class="w-full pl-9" />
            </div>
        @endif

        <div class="ml-auto flex h-9 items-center gap-1 rounded-lg border p-[3px]">
            <button
                type="button"
                @click="setViewMode('grid')"
                :class="viewMode === 'grid' ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground'"
                class="inline-flex h-full cursor-pointer items-center rounded-md px-2 transition-colors"
                x-tooltip="@js(__('client.view_grid'))"
            >
                <x-hugeicons-layout-2-column class="h-4 w-4" />
            </button>
            <button
                type="button"
                @click="setViewMode('list')"
                :class="viewMode === 'list' ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground'"
                class="inline-flex h-full cursor-pointer items-center rounded-md px-2 transition-colors"
                x-tooltip="@js(__('client.view_list'))"
            >
                <x-hugeicons-menu-01 class="h-4 w-4" />
            </button>
        </div>
    </div>
</div>
