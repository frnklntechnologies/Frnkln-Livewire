@props([
    'tableId',
    'search' => '',
    'hasBulkActions' => false,
    'bulkActions' => [],
    'filters' => [],
    'filterState' => [],
    'columns' => [],
    'enableColumnVisibility' => true,
    'enableExport' => true,
])

@php
    $renderHiddenInputs = function ($data, $prefix = '') use (&$renderHiddenInputs) {
        $html = '';
        foreach ($data as $key => $value) {
            $name = $prefix === '' ? (string) $key : "{$prefix}[{$key}]";
            if (is_array($value)) {
                $html .= $renderHiddenInputs($value, $name);
            } elseif ($value !== null && $value !== '') {
                $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            }
        }
        return $html;
    };
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3 flex-1 min-w-0">
        {{-- Bulk Actions Dropdown (visible when rows are selected) --}}
        @if($hasBulkActions)
            @php
                $ungroupedBulkActions = array_filter($bulkActions, fn($a) => empty($a['group']));
                $groupedBulkActions = [];
                foreach ($bulkActions as $a) {
                    if (!empty($a['group'])) {
                        $groupedBulkActions[$a['group']][] = $a;
                    }
                }
            @endphp
            <div x-show="selectedCount > 0" x-cloak class="relative inline-block text-left">
                <x-ui.dropdown align="auto" width="w-52">
                    <x-slot:trigger>
                        <x-ui.button variant="outline" class="min-w-35 justify-between">
                            <span>{{ __('common.bulk_actions') }}</span>
                            <x-hugeicons-chevron-down class="ml-2 h-4 w-4" />
                        </x-ui.button>
                    </x-slot:trigger>

                    @foreach($ungroupedBulkActions as $action)
                        <button
                            type="button"
                            @click="triggerAction({{ json_encode($action) }})"
                            @class([
                                'flex w-full items-center gap-2 px-3 py-2 text-sm text-left cursor-pointer transition-colors hover:bg-accent hover:text-accent-foreground rounded-sm',
                                'text-red-600 focus:text-red-600' => ($action['variant'] ?? '') === 'destructive',
                            ])
                        >
                            @if(!empty($action['icon']))
                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($action['icon'])" class="h-4 w-4 shrink-0" />
                            @elseif(($action['variant'] ?? '') === 'destructive')
                                <x-hugeicons-delete-02 class="h-4 w-4 shrink-0" />
                            @endif
                            <span>{{ $action['label'] ?? __('common.delete_selected') }}</span>
                        </button>
                    @endforeach

                    @if(!empty($ungroupedBulkActions) && !empty($groupedBulkActions))
                        <div class="my-1 border-t border-border"></div>
                    @endif

                    @foreach($groupedBulkActions as $groupName => $actions)
                        <div
                            x-data="{
                                subOpen: false,
                                subPlacement: 'right',
                                checkSubPlacement() {
                                    const rect = this.$el.getBoundingClientRect();
                                    if (rect.right + 180 > window.innerWidth) {
                                        this.subPlacement = 'left';
                                    } else {
                                        this.subPlacement = 'right';
                                    }
                                }
                            }"
                            @mouseenter="checkSubPlacement(); subOpen = true"
                            @mouseleave="subOpen = false"
                            class="relative"
                        >
                            <button
                                type="button"
                                @click.stop="checkSubPlacement(); subOpen = !subOpen"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2 text-sm text-left cursor-pointer transition-colors hover:bg-accent hover:text-accent-foreground rounded-sm"
                            >
                                <span class="flex items-center gap-2">
                                    <x-hugeicons-tick-double-02 class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <span>{{ $groupName }}</span>
                                </span>
                                <x-hugeicons-chevron-right class="h-4 w-4 shrink-0 opacity-70" />
                            </button>

                            <div
                                x-show="subOpen"
                                x-cloak
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                :class="{
                                    'left-full ml-1': subPlacement === 'right',
                                    'right-full mr-1': subPlacement === 'left'
                                }"
                                class="absolute top-0 z-50 w-44 rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md space-y-0.5"
                            >
                                @foreach($actions as $subAction)
                                    <button
                                        type="button"
                                        @click="triggerAction({{ json_encode($subAction) }})"
                                        class="flex w-full items-center gap-2 px-3 py-2 text-sm text-left cursor-pointer transition-colors hover:bg-accent hover:text-accent-foreground rounded-sm"
                                    >
                                        @if(!empty($subAction['icon']))
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($subAction['icon'])" class="h-4 w-4 shrink-0 text-muted-foreground" />
                                        @endif
                                        <span>{{ $subAction['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </x-ui.dropdown>
            </div>
        @endif

        {{-- Search Input Form --}}
        <form
            method="GET"
            action="{{ url()->current() }}"
            class="relative w-full max-w-sm"
            @submit.prevent="if (window.Livewire?.navigate) { const u = new URL($el.action, window.location.origin); new FormData($el).forEach((v, k) => { if (v) u.searchParams.set(k, v); else u.searchParams.delete(k); }); u.searchParams.delete('page'); window.Livewire.navigate(u.toString()); } else { $el.submit(); }"
        >
            {!! $renderHiddenInputs(request()->except(['search', 'page'])) !!}

            <x-hugeicons-search-01 class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground pointer-events-none" />
            <x-ui.input
                name="search"
                :value="$search"
                placeholder="{{ __('common.search') }}"
                @input.debounce.300ms="$el.form.dispatchEvent(new Event('submit', { cancelable: true }))"
                class="pl-9 h-9" />
        </form>

        {{-- Filter Popovers/Dropdowns --}}
        @foreach($filters as $filter)
            @php
                $filterName = $filter['name'];
                $filterType = $filter['type'] ?? 'select';
                $currentVal = $filterState[$filterName] ?? request()->input("filter.{$filterName}");
                $currentArray = is_array($currentVal) ? $currentVal : ($currentVal ? explode(',', (string) $currentVal) : []);
                $activeCount = count(array_filter($currentArray));
                $filterIcon = $filter['icon'] ?? ($filterName === 'status' ? 'CheckmarkCircle02Icon' : null);
            @endphp

            @if(in_array($filterType, ['select', 'multi_select']))
                <x-ui.dropdown align="auto" width="w-56">
                    <x-slot:trigger>
                        <x-ui.button variant="outline" class="border-dashed">
                            @if(!empty($filterIcon))
                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($filterIcon)" class="h-3.5 w-3.5 shrink-0" />
                            @endif
                            <span class="font-normal">{{ $filter['label'] }}</span>
                            @if($activeCount > 0)
                                <x-ui.badge variant="primary" class="ml-1">
                                    {{ $activeCount }}
                                </x-ui.badge>
                            @endif
                        </x-ui.button>
                    </x-slot:trigger>

                    <form
                        method="GET"
                        action="{{ url()->current() }}"
                        class="space-y-1"
                        @submit.prevent="if (window.Livewire?.navigate) { const u = new URL($el.action, window.location.origin); const fd = new FormData($el); u.search = ''; for (const [k, v] of fd.entries()) { if (v) u.searchParams.append(k, v); } u.searchParams.delete('page'); window.Livewire.navigate(u.toString()); } else { $el.submit(); }"
                    >
                        {!! $renderHiddenInputs(request()->except(['filter', 'page'])) !!}
                        @foreach($filterState as $fk => $fv)
                            @if($fk !== $filterName && $fv !== null && $fv !== '')
                                @if(is_array($fv))
                                    @foreach($fv as $valItem)
                                        @if(!is_array($valItem))
                                            <input type="hidden" name="filter[{{ $fk }}][]" value="{{ $valItem }}">
                                        @endif
                                    @endforeach
                                @elseif(str_contains((string) $fv, ','))
                                    @foreach(array_filter(explode(',', (string) $fv)) as $valItem)
                                        <input type="hidden" name="filter[{{ $fk }}][]" value="{{ $valItem }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="filter[{{ $fk }}][]" value="{{ $fv }}">
                                @endif
                            @endif
                        @endforeach

                        @foreach($filter['options'] ?? [] as $opt)
                            @php
                                $val = (string) ($opt['value'] ?? '');
                                $checked = in_array($val, $currentArray);
                            @endphp
                            <label class="flex items-center gap-2 px-2 py-1.5 rounded-sm hover:bg-accent text-sm cursor-pointer select-none">
                                <x-ui.checkbox
                                    name="filter[{{ $filterName }}][]"
                                    value="{{ $val }}"
                                    :checked="$checked"
                                    @change="$el.form.dispatchEvent(new Event('submit', { cancelable: true }))"
                                />
                                @if(!empty($opt['icon']))
                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($opt['icon'])" class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                                @endif
                                <span class="truncate">{{ $opt['label'] ?? $val }}</span>
                            </label>
                        @endforeach

                        @if($activeCount > 0)
                            <div class="pt-1 border-t border-border mt-1">
                                <a
                                    href="{{ request()->fullUrlWithoutQuery(["filter.{$filterName}"]) }}"
                                    wire:navigate
                                    class="block text-center text-xs text-muted-foreground hover:text-foreground py-1"
                                >
                                    {{ __('common.clear_filter') }}
                                </a>
                            </div>
                        @endif
                    </form>
                </x-ui.dropdown>
            @endif
        @endforeach
    </div>

    {{-- Right Utilities: Column Visibility & Export --}}
    @if($enableColumnVisibility || $enableExport)
        <div class="flex items-center gap-2 ml-auto shrink-0">
            @if($enableColumnVisibility)
                <x-ui.dropdown align="auto" width="w-56">
                    <x-slot:trigger>
                        <x-ui.button variant="outline" data-tooltip="{{ __('common.columns_visibility') }}" aria-label="{{ __('common.columns_visibility') }}">
                            <x-hugeicons-layout-3-column class="h-4 w-4" />
                            <x-hugeicons-chevron-down class="h-4 w-4 opacity-70" />
                        </x-ui.button>
                    </x-slot:trigger>

                    <div class="space-y-1">
                        @foreach($columns as $col)
                            @if(empty($col['hidden']))
                                <label class="flex items-center gap-2 px-2 py-1.5 rounded-sm hover:bg-accent text-sm cursor-pointer select-none">
                                    <x-ui.checkbox
                                        x-bind:checked="isColumnVisible('{{ $col['name'] }}')"
                                        @change="toggleColumn('{{ $col['name'] }}')"
                                    />
                                    <span class="truncate">{{ $col['label'] ?? $col['name'] }}</span>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </x-ui.dropdown>
            @endif

            @if($enableExport)
                <x-ui.dropdown align="end" width="w-48">
                    <x-slot:trigger>
                        <x-ui.button variant="outline">
                            <x-hugeicons-download-01 class="h-4 w-4" />
                            <span>{{ __('common.export') }}</span>
                            <x-hugeicons-chevron-down class="h-4 w-4 opacity-70" />
                        </x-ui.button>
                    </x-slot:trigger>

                    <button
                        type="button"
                        @click="exportData('csv')"
                        class="flex w-full items-center gap-2 px-3 py-2 text-sm text-left cursor-pointer hover:bg-accent hover:text-accent-foreground"
                    >
                        <x-hugeicons-csv-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('common.export_csv') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="exportData('json')"
                        class="flex w-full items-center gap-2 px-3 py-2 text-sm text-left cursor-pointer hover:bg-accent hover:text-accent-foreground"
                    >
                        <x-hugeicons-code class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('common.export_json') }}</span>
                    </button>
                </x-ui.dropdown>
            @endif
        </div>
    @endif
</div>
