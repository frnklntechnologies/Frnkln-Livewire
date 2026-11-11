@props([
    'meta',
    'activePaginationType' => null,
    'hasBulkActions' => false,
])

@php
    $activePaginationType = $activePaginationType ?: (string) app(\App\Services\SettingsService::class)->get('tables.pagination_type', 'simple');
    $currentPage = (int) ($meta['current_page'] ?? 1);
    $lastPage = (int) ($meta['last_page'] ?? 1);
    $total = (int) ($meta['total'] ?? 0);
    $from = $meta['from'] ?? 0;
    $to = $meta['to'] ?? 0;

    // Helper to generate page URL preserving all existing query params
    $pageUrl = function ($page) {
        $query = request()->query();
        $query['page'] = $page;
        return url()->current() . '?' . http_build_query($query);
    };

    // Calculate pages for 'numbers' style
    $pages = [];
    if ($lastPage <= 7) {
        $pages = range(1, max(1, $lastPage));
    } elseif ($currentPage <= 4) {
        $pages = [1, 2, 3, 4, 5, '...', $lastPage];
    } elseif ($currentPage >= $lastPage - 3) {
        $pages = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
    } else {
        $pages = [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
    }
@endphp

<div class="flex flex-col sm:flex-row items-center justify-between gap-3 py-3 px-1">
    <div class="text-sm text-muted-foreground text-center sm:text-left order-2 sm:order-1">
        <template x-if="selectedCount > 0">
            <span x-text="'{{ addslashes(__('common.rows_selected', ['count' => '__COUNT__', 'total' => $total])) }}'.replace('__COUNT__', selectedCount)"></span>
        </template>
        <template x-if="selectedCount === 0">
            @if($total > 0)
                <span>{{ __('common.showing_entries', ['from' => $from, 'until' => $to, 'total' => $total]) }}</span>
            @else
                <span></span>
            @endif
        </template>
    </div>

    <div class="flex items-center gap-1.5 justify-center sm:justify-end shrink-0 order-1 sm:order-2 w-full sm:w-auto">
        @if($activePaginationType === 'numbers' || $activePaginationType === 'numbered')
            {{-- First Page --}}
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage > 1 ? $pageUrl(1) : null"
                :disabled="$currentPage <= 1"
               
                data-tooltip="{{ __('common.first_page') }}" aria-label="{{ __('common.first_page') }}"
            >
                <x-hugeicons-arrow-left-double class="h-4 w-4 shrink-0" />
            </x-ui.button>

            {{-- Previous Page --}}
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage > 1 ? $pageUrl($currentPage - 1) : null"
                :disabled="$currentPage <= 1"
               
                data-tooltip="{{ __('common.previous_page') }}" aria-label="{{ __('common.previous_page') }}"
            >
                <x-hugeicons-chevron-left class="h-4 w-4 shrink-0" />
            </x-ui.button>

            {{-- Page Numbers --}}
            <div class="flex items-center gap-1">
                @foreach($pages as $p)
                    @if($p === '...')
                        <span class="px-2 text-sm text-muted-foreground select-none">…</span>
                    @else
                        @php $isCurrent = ($p === $currentPage); @endphp
                        @if($isCurrent)
                            <x-ui.button
                                variant="default"
                                size="sm"
                                class="w-9 pointer-events-none"
                            >
                                {{ $p }}
                            </x-ui.button>
                        @else
                            <x-ui.button
                                variant="outline"
                                size="sm"
                                :href="$pageUrl($p)"
                                class="w-9"
                            >
                                {{ $p }}
                            </x-ui.button>
                        @endif
                    @endif
                @endforeach
            </div>

            {{-- Next Page --}}
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage < $lastPage ? $pageUrl($currentPage + 1) : null"
                :disabled="$currentPage >= $lastPage"
               
                data-tooltip="{{ __('common.next_page') }}" aria-label="{{ __('common.next_page') }}"
            >
                <x-hugeicons-chevron-right class="h-4 w-4 shrink-0" />
            </x-ui.button>

            {{-- Last Page --}}
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage < $lastPage ? $pageUrl($lastPage) : null"
                :disabled="$currentPage >= $lastPage"
               
                data-tooltip="{{ __('common.last_page') }}" aria-label="{{ __('common.last_page') }}"
            >
                <x-hugeicons-arrow-right-double class="h-4 w-4 shrink-0" />
            </x-ui.button>

        @elseif($activePaginationType === 'compact')
            <x-ui.button
                variant="outline"
                size="icon"
                :href="$currentPage > 1 ? $pageUrl($currentPage - 1) : null"
                :disabled="$currentPage <= 1"
                class="w-9"
            >
                <x-hugeicons-chevron-left class="h-4 w-4" />
            </x-ui.button>
            <span class="text-sm text-muted-foreground px-2 font-medium select-none">
                {{ $currentPage }} / {{ max(1, $lastPage) }}
            </span>
            <x-ui.button
                variant="outline"
                size="icon"
                :href="$currentPage < $lastPage ? $pageUrl($currentPage + 1) : null"
                :disabled="$currentPage >= $lastPage"
                class="w-9"
            >
                <x-hugeicons-chevron-right class="h-4 w-4" />
            </x-ui.button>

        @else
            {{-- Default 'simple' style --}}
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage > 1 ? $pageUrl($currentPage - 1) : null"
                :disabled="$currentPage <= 1"
               
            >
                <x-hugeicons-chevron-left class="h-4 w-4 shrink-0" />
                <span>{{ __('common.previous') }}</span>
            </x-ui.button>
            <span class="text-sm text-muted-foreground whitespace-nowrap px-2 select-none font-medium">
                {{ $currentPage }} / {{ max(1, $lastPage) }}
            </span>
            <x-ui.button
                variant="outline"
                size="sm"
                :href="$currentPage < $lastPage ? $pageUrl($currentPage + 1) : null"
                :disabled="$currentPage >= $lastPage"
               
            >
                <span>{{ __('common.next') }}</span>
                <x-hugeicons-chevron-right class="h-4 w-4 shrink-0" />
            </x-ui.button>
        @endif
    </div>
</div>
