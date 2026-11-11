@props([
    'payload' => null,
    'table' => null,
    'wrapInCard' => false,
    'paginationType' => null,
    'showColumnVisibility' => null,
    'showExportButton' => null,
])

@php
    if ($table instanceof \Frnkln\Tables\TableAbstract) {
        $data = $table->toArray();
    } elseif (is_array($table)) {
        $data = $table;
    } elseif (is_array($payload)) {
        $data = $payload;
    } else {
        $data = [
            'id' => 'table',
            'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10, 15, 25, 50]],
            'rows' => [],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0, 'from' => null, 'to' => null],
            'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 15],
        ];
    }

    $tableId = $data['id'] ?? 'table';
    $schema = $data['schema'] ?? [];
    $columns = array_values(array_filter($schema['columns'] ?? [], fn($c) => empty($c['hidden'])));
    $actions = $schema['actions'] ?? [];
    $filters = $schema['filters'] ?? [];
    $rows = $data['rows'] ?? [];
    $meta = $data['meta'] ?? [];
    $state = $data['state'] ?? [];
    $options = $data['options'] ?? [];

    $rowActions = array_values(array_filter($actions, fn($a) => ($a['context'] ?? 'row') === 'row'));
    $bulkActions = array_values(array_filter($actions, fn($a) => ($a['context'] ?? '') === 'bulk'));
    $hasBulkActions = count($bulkActions) > 0;

    $settingsService = app(\App\Services\SettingsService::class);
    $defaultPaginationType = (string) $settingsService->get('tables.pagination_type', 'simple');
    $activePaginationType = $paginationType ?: $defaultPaginationType;

    $showColumnVisibility = $showColumnVisibility !== null
        ? filter_var($showColumnVisibility, FILTER_VALIDATE_BOOLEAN)
        : ($options['columnVisibility'] ?? $settingsService->bool('tables.show_column_visibility', true));

    $showExportButton = $showExportButton !== null
        ? filter_var($showExportButton, FILTER_VALIDATE_BOOLEAN)
        : ($options['export'] ?? $settingsService->bool('tables.show_export_button', true));
    $currentSort = (string) ($state['sort'] ?? request()->input('sort', $schema['defaultSort'] ?? '-id'));

    // Helper to build column sort URL
    $sortUrl = function ($colName, $isSortable) use ($currentSort) {
        if (!$isSortable) return '#';
        $desc = $currentSort === "-{$colName}";
        $asc = $currentSort === $colName;
        $next = $asc ? "-{$colName}" : ($desc ? '' : $colName);
        $query = request()->query();
        if ($next) {
            $query['sort'] = $next;
        } else {
            unset($query['sort']);
        }
        $query['page'] = 1;
        return url()->current() . '?' . http_build_query($query);
    };

    // Primary column name
    $preferred = ['title', 'name', 'username', 'slug'];
    $primaryCol = null;
    foreach ($columns as $c) {
        if (in_array($c['name'], $preferred)) {
            $primaryCol = $c['name'];
            break;
        }
    }
    if (!$primaryCol && !empty($columns)) {
        $primaryCol = $columns[0]['name'];
    }
@endphp

<div
    x-data="{
        tableId: '{{ $tableId }}',
        selected: [],
        columns: {{ json_encode($columns) }},
        rows: {{ json_encode($rows) }},
        columnVisibility: {},
        confirmModalOpen: false,
        pendingAction: null,
        pendingRowId: null,

        init() {
            try {
                const saved = localStorage.getItem('smart_table_cols_' + this.tableId);
                if (saved) {
                    this.columnVisibility = JSON.parse(saved);
                }
            } catch (e) {}
        },

        get selectedCount() {
            return this.selected.length;
        },

        isColumnVisible(colName) {
            return this.columnVisibility[colName] !== false;
        },

        toggleColumn(colName) {
            const current = this.isColumnVisible(colName);
            this.columnVisibility[colName] = !current;
            try {
                localStorage.setItem('smart_table_cols_' + this.tableId, JSON.stringify(this.columnVisibility));
            } catch (e) {}
        },

        toggleRow(id) {
            id = String(id);
            const idx = this.selected.indexOf(id);
            if (idx > -1) {
                this.selected.splice(idx, 1);
            } else {
                this.selected.push(id);
            }
        },

        toggleAll(event) {
            if (event.target.checked) {
                this.selected = this.rows
                    .filter(r => !r._lock || !r._lock.is_locked)
                    .map(r => String(r.id));
            } else {
                this.selected = [];
            }
        },

        isAllSelected() {
            const selectable = this.rows.filter(r => !r._lock || !r._lock.is_locked);
            return selectable.length > 0 && this.selected.length === selectable.length;
        },

        triggerAction(action, rowId = null) {
            if (action.confirm) {
                this.pendingAction = action;
                this.pendingRowId = rowId;
                this.confirmModalOpen = true;
                return;
            }
            this.executeAction(action, rowId);
        },

        executeAction(action, rowId = null) {
            if (!action.url) return;
            let url = action.url;
            if (rowId !== null) {
                url = url.replace('{id}', rowId);
            }

            if (action.target === '_blank') {
                window.open(url, '_blank');
                return;
            }

            const method = (action.method || 'get').toLowerCase();
            if (method === 'get') {
                if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                    window.Livewire.navigate(url);
                } else {
                    window.location.href = url;
                }
                return;
            }

            // Submit via async fetch with CSRF to avoid full page reload
            const token = '{{ csrf_token() }}';
            const formData = new FormData();
            formData.append('_token', token);
            if (method !== 'post') {
                formData.append('_method', method.toUpperCase());
            }

            if (action.context === 'bulk') {
                this.selected.forEach(id => {
                    formData.append('ids[]', id);
                });
            }

            if (action.payload && typeof action.payload === 'object') {
                Object.entries(action.payload).forEach(([key, val]) => {
                    if (val !== undefined && val !== null) {
                        formData.append(key, val);
                    }
                });
            }

            window.http.raw(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json, text/html, */*',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            }).then(async res => {
                if (res.ok) {
                    let msg = @js(__('client.action_success'));
                    try {
                        const data = await res.json();
                        if (data && data.message) msg = data.message;
                    } catch (e) {}
                    if (window.$toast) window.$toast.success(msg);
                    this.selected = [];
                    if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                        window.Livewire.navigate(window.location.href);
                    } else {
                        window.location.reload();
                    }
                } else {
                    let errMsg = '{{ __('common.error_occurred') }}';
                    try {
                        const errData = await res.json();
                        if (errData && errData.message) errMsg = errData.message;
                    } catch (e) {}
                    if (window.$toast) window.$toast.error(errMsg);
                }
            }).catch(() => {
                if (window.$toast) window.$toast.error(@js(__('client.connection_error_action')));
            });
        },

        exportData(type) {
            const filename = (this.tableId || 'export').toLowerCase() + '_export_' + new Date().toISOString().slice(0, 10);
            const activeCols = this.columns.filter(c => !c.hidden && this.isColumnVisible(c.name));
            const activeRows = this.selected.length > 0
                ? this.rows.filter(r => this.selected.includes(String(r.id)))
                : this.rows;

            if (type === 'csv' && window.exportToCsv) {
                window.exportToCsv(filename, activeCols, activeRows);
            } else if (type === 'json' && window.exportToJson) {
                window.exportToJson(filename, activeCols, activeRows);
            }
        }
    }"
    class="space-y-4 min-w-0"
    data-table-id="{{ $tableId }}"
>
    @if($wrapInCard)
        <x-ui.card class="min-w-0">
            <x-ui.card-header class="px-4 sm:px-6 pt-3 pb-3">
                <div data-slot="card-title" class="w-full">
                    <x-smart-table.toolbar
                        :table-id="$tableId"
                        :search="$state['search'] ?? request()->input('search', '')"
                        :has-bulk-actions="$hasBulkActions"
                        :bulk-actions="$bulkActions"
                        :filters="$filters"
                        :filter-state="$state['filter'] ?? []"
                        :columns="$columns"
                        :enable-column-visibility="$showColumnVisibility"
                        :enable-export="$showExportButton" />
                </div>
            </x-ui.card-header>

            <x-ui.card-content class="p-0 sm:p-0 overflow-hidden">
                <div class="relative w-full overflow-x-auto">
                    <table class="w-full caption-bottom text-sm border-collapse">
                        <thead class="[&_tr]:border-b">
                            <tr class="border-b transition-colors hover:bg-muted/50 data-[state=selected]:bg-muted">
                                @if($hasBulkActions)
                                    <th class="h-10 pl-4 sm:pl-6 pr-2 text-left align-middle font-medium text-foreground whitespace-nowrap w-10">
                                        <x-ui.checkbox
                                            @change="toggleAll($event)"
                                            x-bind:checked="isAllSelected()" />
                                    </th>
                                @endif

                                @foreach($columns as $idx => $col)
                                    @php
                                        $colName = $col['name'];
                                        $sortable = !empty($col['sortable']);
                                        $align = $col['align'] ?? 'left';
                                        $isAsc = ($currentSort === $colName);
                                        $isDesc = ($currentSort === "-{$colName}");
                                        $isFirst = (!$hasBulkActions && $idx === 0);
                                    @endphp
                                    <th
                                        x-show="isColumnVisible('{{ $colName }}')"
                                        @class([
                                            'h-10 px-2 align-middle font-medium text-foreground whitespace-nowrap',
                                            'pl-4 sm:pl-6' => $isFirst,
                                            'text-right' => $align === 'right',
                                            'text-center' => $align === 'center',
                                            'text-left' => $align !== 'right' && $align !== 'center',
                                        ])
                                        @if(!empty($col['width'])) style="width: {{ $col['width'] }};" @endif
                                    >
                                        @if($sortable)
                                            <a
                                                href="{{ $sortUrl($colName, true) }}"
                                                wire:navigate
                                                class="inline-flex items-center gap-1 cursor-pointer hover:text-foreground transition-colors {{ $align === 'right' ? 'justify-end' : ($align === 'center' ? 'justify-center' : '') }}"
                                            >
                                                <span>{{ $col['label'] ?? $colName }}</span>
                                                @if($isAsc)
                                                    <x-hugeicons-sort-by-up-01 class="h-3 w-3 text-primary" />
                                                @elseif($isDesc)
                                                    <x-hugeicons-sort-by-down-01 class="h-3 w-3 text-primary" />
                                                @else
                                                    <x-hugeicons-unfold-more class="h-3 w-3 opacity-40" />
                                                @endif
                                            </a>
                                        @else
                                            <span>{{ $col['label'] ?? $colName }}</span>
                                        @endif
                                    </th>
                                @endforeach

                                @if(count($rowActions) > 0)
                                    <th class="h-10 px-2 pl-2 pr-4 sm:pr-6 align-middle font-medium text-foreground whitespace-nowrap w-25 text-right">
                                        {{ __('common.actions') }}
                                    </th>
                                @endif
                            </tr>
                        </thead>

                        <tbody class="[&_tr:last-child]:border-0">
                            @forelse($rows as $row)
                                @php
                                    $rowArr = is_array($row) ? $row : (array) $row;
                                    $rowId = $rowArr['id'] ?? null;
                                    $lock = $rowArr['_lock'] ?? null;
                                    $isRowLocked = !empty($lock['is_locked']);

                                    $editAction = collect($rowActions)->first(fn($a) => in_array($a['name'] ?? '', ['edit', 'show', 'view']));
                                    $rowEditUrl = null;
                                    if ($editAction && !empty($editAction['url']) && $rowId !== null) {
                                        $rowEditUrl = str_replace('{id}', (string) $rowId, $editAction['url']);
                                        if (isset($rowArr['uuid'])) {
                                            $rowEditUrl = str_replace('{uuid}', (string) $rowArr['uuid'], $rowEditUrl);
                                        }
                                    }
                                @endphp
                                <tr
                                    class="border-b transition-colors hover:bg-muted/50 data-[state=selected]:bg-muted"
                                    :class="{ 'bg-muted/50': selected.includes('{{ (string) $rowId }}') }"
                                >
                                    @if($hasBulkActions)
                                        <td class="p-2 pl-4 sm:pl-6 align-middle w-10">
                                            @if($isRowLocked)
                                                <div class="flex items-center justify-center">
                                                    <span class="inline-flex items-center text-amber-500 cursor-help shrink-0 animate-pulse" data-tooltip="{{ $lock['user_name'] ?? __('client.other_user') }} {{ __('client.is_editing') }}">
                                                        <x-hugeicons-lock-key class="h-3.5 w-3.5" />
                                                    </span>
                                                </div>
                                            @else
                                                <x-ui.checkbox
                                                    value="{{ $rowId }}"
                                                    x-bind:checked="selected.includes('{{ (string) $rowId }}')"
                                                    @change="toggleRow('{{ (string) $rowId }}')" />
                                            @endif
                                        </td>
                                    @endif

                                    @foreach($columns as $idx => $col)
                                        @php
                                            $colName = $col['name'];
                                            $isFirst = (!$hasBulkActions && $idx === 0);
                                        @endphp
                                        <td
                                            x-show="isColumnVisible('{{ $colName }}')"
                                            @class([
                                                'p-2 align-middle',
                                                'pl-4 sm:pl-6' => $isFirst,
                                            ])
                                        >
                                            <x-smart-table.cell
                                                :column="$col"
                                                :row="$rowArr"
                                                :is-primary="$colName === $primaryCol"
                                                :edit-url="$rowEditUrl"
                                                :has-bulk-actions="$hasBulkActions" />
                                        </td>
                                    @endforeach

                                    @if(count($rowActions) > 0)
                                        <td class="p-2 pl-2 pr-4 sm:pr-6 align-middle whitespace-nowrap text-right">
                                            <x-ui.dropdown align="end" :teleport="true" width="w-48">
                                                <x-slot:trigger>
                                                    <x-ui.button variant="ghost" size="icon-sm" class="w-8">
                                                        <x-hugeicons-chevron-down class="h-4 w-4" />
                                                    </x-ui.button>
                                                </x-slot:trigger>

                                                @foreach($rowActions as $action)
                                                    @php
                                                        $actionVisible = true;
                                                        if (!empty($action['visible_when']) && empty($rowArr[$action['visible_when']])) {
                                                            $actionVisible = false;
                                                        }
                                                        $isEdit = ($action['name'] ?? '') === 'edit';
                                                        $disabled = $isRowLocked && $isEdit;
                                                    @endphp
                                                    @if($actionVisible)
                                                        <button
                                                            type="button"
                                                            @if(!$disabled) @click="triggerAction({{ json_encode($action) }}, '{{ $rowId }}')" @endif
                                                            @class([
                                                                'flex w-full items-center justify-between px-3 py-2 text-sm text-left transition-colors',
                                                                'text-red-600 focus:text-red-600 hover:bg-accent' => ($action['variant'] ?? '') === 'destructive' && !$disabled,
                                                                'hover:bg-accent hover:text-accent-foreground cursor-pointer' => !$disabled && ($action['variant'] ?? '') !== 'destructive',
                                                                'opacity-50 cursor-not-allowed' => $disabled,
                                                            ])
                                                        >
                                                            <div class="flex items-center gap-2">
                                                                @if(!empty($action['icon']))
                                                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($action['icon'])" class="h-4 w-4 shrink-0" />
                                                                @elseif($isEdit)
                                                                    <x-hugeicons-pencil-edit-02 class="h-4 w-4 shrink-0" />
                                                                @elseif(($action['variant'] ?? '') === 'destructive')
                                                                    <x-hugeicons-delete-02 class="h-4 w-4 shrink-0" />
                                                                @endif
                                                                <span>{{ $action['label'] ?? $action['name'] }}</span>
                                                            </div>

                                                            @if($disabled)
                                                                <span class="inline-flex items-center ml-2 text-amber-500" data-tooltip="{{ $lock['user_name'] ?? __('client.other_user') }} {{ __('client.is_editing') }}">
                                                                    <x-hugeicons-lock-key class="h-3.5 w-3.5" />
                                                                </span>
                                                            @endif
                                                        </button>
                                                    @endif
                                                @endforeach
                                            </x-ui.dropdown>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        colspan="{{ count($columns) + ($hasBulkActions ? 1 : 0) + (count($rowActions) > 0 ? 1 : 0) }}"
                                        class="h-24 text-center text-muted-foreground p-4 align-middle"
                                    >
                                        {{ __('common.no_results') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card-content>
        </x-ui.card>
    @else
        {{-- Standalone without card container --}}
        <x-smart-table.toolbar
            :table-id="$tableId"
            :search="$state['search'] ?? request()->input('search', '')"
            :has-bulk-actions="$hasBulkActions"
            :bulk-actions="$bulkActions"
            :filters="$filters"
            :filter-state="$state['filter'] ?? []"
            :columns="$columns"
            :enable-column-visibility="$showColumnVisibility"
            :enable-export="$showExportButton" />

        <div class="rounded-md border overflow-hidden">
            <div class="relative w-full overflow-x-auto">
                <table class="w-full caption-bottom text-sm border-collapse">
                    <thead class="[&_tr]:border-b">
                        <tr class="border-b transition-colors hover:bg-muted/50">
                            @if($hasBulkActions)
                                <th class="h-10 pl-4 sm:pl-6 pr-2 text-left align-middle font-medium text-foreground whitespace-nowrap w-10">
                                    <x-ui.checkbox
                                        @change="toggleAll($event)" />
                                </th>
                            @endif

                            @foreach($columns as $idx => $col)
                                @php
                                    $colName = $col['name'];
                                    $sortable = !empty($col['sortable']);
                                    $align = $col['align'] ?? 'left';
                                    $isAsc = ($currentSort === $colName);
                                    $isDesc = ($currentSort === "-{$colName}");
                                    $isFirst = (!$hasBulkActions && $idx === 0);
                                @endphp
                                <th
                                    x-show="isColumnVisible('{{ $colName }}')"
                                    @class([
                                        'h-10 px-2 align-middle font-medium text-foreground whitespace-nowrap',
                                        'pl-4 sm:pl-6' => $isFirst,
                                        'text-right' => $align === 'right',
                                        'text-center' => $align === 'center',
                                        'text-left' => $align !== 'right' && $align !== 'center',
                                    ])
                                    @if(!empty($col['width'])) style="width: {{ $col['width'] }};" @endif
                                >
                                    @if($sortable)
                                        <a
                                            href="{{ $sortUrl($colName, true) }}"
                                            wire:navigate
                                            class="inline-flex items-center gap-1 cursor-pointer hover:text-foreground transition-colors {{ $align === 'right' ? 'justify-end' : ($align === 'center' ? 'justify-center' : '') }}"
                                        >
                                            <span>{{ $col['label'] ?? $colName }}</span>
                                            @if($isAsc)
                                                <x-hugeicons-sort-by-up-01 class="h-3 w-3 text-primary" />
                                            @elseif($isDesc)
                                                <x-hugeicons-sort-by-down-01 class="h-3 w-3 text-primary" />
                                            @else
                                                <x-hugeicons-unfold-more class="h-3 w-3 opacity-40" />
                                            @endif
                                        </a>
                                    @else
                                        <span>{{ $col['label'] ?? $colName }}</span>
                                    @endif
                                </th>
                            @endforeach

                            @if(count($rowActions) > 0)
                                <th class="h-10 px-2 pl-2 pr-4 sm:pr-6 align-middle font-medium text-foreground whitespace-nowrap w-25 text-right">
                                    {{ __('common.actions') }}
                                </th>
                            @endif
                        </tr>
                    </thead>

                    <tbody class="[&_tr:last-child]:border-0">
                        @forelse($rows as $row)
                            @php
                                $rowArr = is_array($row) ? $row : (array) $row;
                                $rowId = $rowArr['id'] ?? null;
                                $lock = $rowArr['_lock'] ?? null;
                                $isRowLocked = !empty($lock['is_locked']);

                                $editAction = collect($rowActions)->first(fn($a) => in_array($a['name'] ?? '', ['edit', 'show', 'view']));
                                $rowEditUrl = null;
                                if ($editAction && !empty($editAction['url']) && $rowId !== null) {
                                    $rowEditUrl = str_replace('{id}', (string) $rowId, $editAction['url']);
                                    if (isset($rowArr['uuid'])) {
                                        $rowEditUrl = str_replace('{uuid}', (string) $rowArr['uuid'], $rowEditUrl);
                                    }
                                }
                            @endphp
                            <tr
                                class="border-b transition-colors hover:bg-muted/50"
                                :class="{ 'bg-muted/50': selected.includes('{{ (string) $rowId }}') }"
                            >
                                @if($hasBulkActions)
                                    <td class="p-2 pl-4 sm:pl-6 align-middle w-10">
                                        @if($isRowLocked)
                                            <div class="flex items-center justify-center">
                                                <span class="inline-flex items-center text-amber-500 cursor-help shrink-0 animate-pulse" data-tooltip="{{ $lock['user_name'] ?? __('client.other_user') }} {{ __('client.is_editing') }}">
                                                    <x-hugeicons-lock-key class="h-3.5 w-3.5" />
                                                </span>
                                            </div>
                                        @else
                                            <x-ui.checkbox
                                                value="{{ $rowId }}"
                                                x-bind:checked="selected.includes('{{ (string) $rowId }}')"
                                                @change="toggleRow('{{ (string) $rowId }}')" />
                                        @endif
                                    </td>
                                @endif

                                @foreach($columns as $idx => $col)
                                    @php
                                        $colName = $col['name'];
                                        $isFirst = (!$hasBulkActions && $idx === 0);
                                    @endphp
                                    <td
                                        x-show="isColumnVisible('{{ $colName }}')"
                                        @class([
                                            'p-2 align-middle',
                                            'pl-4 sm:pl-6' => $isFirst,
                                        ])
                                    >
                                        <x-smart-table.cell
                                            :column="$col"
                                            :row="$rowArr"
                                            :is-primary="$colName === $primaryCol"
                                            :edit-url="$rowEditUrl"
                                            :has-bulk-actions="$hasBulkActions" />
                                    </td>
                                @endforeach

                                @if(count($rowActions) > 0)
                                    <td class="p-2 pl-2 pr-4 sm:pr-6 align-middle whitespace-nowrap text-right">
                                        <x-ui.dropdown align="end" :teleport="true" width="w-48">
                                            <x-slot:trigger>
                                                <x-ui.button variant="ghost" size="icon-sm" class="w-8">
                                                    <x-hugeicons-chevron-down class="h-4 w-4" />
                                                </x-ui.button>
                                            </x-slot:trigger>

                                            @foreach($rowActions as $action)
                                                @php
                                                    $actionVisible = true;
                                                    if (!empty($action['visible_when']) && empty($rowArr[$action['visible_when']])) {
                                                        $actionVisible = false;
                                                    }
                                                    $isEdit = ($action['name'] ?? '') === 'edit';
                                                    $disabled = $isRowLocked && $isEdit;
                                                @endphp
                                                @if($actionVisible)
                                                    <button
                                                        type="button"
                                                        @if(!$disabled) @click="triggerAction({{ json_encode($action) }}, '{{ $rowId }}')" @endif
                                                        @class([
                                                            'flex w-full items-center justify-between px-3 py-2 text-sm text-left transition-colors',
                                                            'text-red-600 focus:text-red-600 hover:bg-accent' => ($action['variant'] ?? '') === 'destructive' && !$disabled,
                                                            'hover:bg-accent hover:text-accent-foreground cursor-pointer' => !$disabled && ($action['variant'] ?? '') !== 'destructive',
                                                            'opacity-50 cursor-not-allowed' => $disabled,
                                                        ])
                                                    >
                                                        <div class="flex items-center gap-2">
                                                            @if(!empty($action['icon']))
                                                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($action['icon'])" class="h-4 w-4 shrink-0" />
                                                            @elseif($isEdit)
                                                                <x-hugeicons-pencil-edit-02 class="h-4 w-4 shrink-0" />
                                                            @elseif(($action['variant'] ?? '') === 'destructive')
                                                                <x-hugeicons-delete-02 class="h-4 w-4 shrink-0" />
                                                            @endif
                                                            <span>{{ $action['label'] ?? $action['name'] }}</span>
                                                        </div>

                                                        @if($disabled)
                                                            <span class="inline-flex items-center ml-2 text-amber-500" data-tooltip="{{ $lock['user_name'] ?? __('client.other_user') }} {{ __('client.is_editing') }}">
                                                                <x-hugeicons-lock-key class="h-3.5 w-3.5" />
                                                            </span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach
                                        </x-ui.dropdown>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="{{ count($columns) + ($hasBulkActions ? 1 : 0) + (count($rowActions) > 0 ? 1 : 0) }}"
                                    class="h-24 text-center text-muted-foreground p-4 align-middle"
                                >
                                    {{ __('common.no_results') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Footer Pagination --}}
    <x-smart-table.pagination
        :meta="$meta"
        :active-pagination-type="$activePaginationType"
        :has-bulk-actions="$hasBulkActions" />

    {{-- Confirmation Modal Dialog --}}
    <x-ui.alert-dialog x-model="confirmModalOpen">
        <div class="space-y-3">
            <h3 class="text-lg font-semibold leading-none tracking-tight">
                {{ __('common.are_you_sure') }}
            </h3>
            <p class="text-sm text-muted-foreground" x-text="pendingAction ? pendingAction.confirm : ''"></p>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
            <x-ui.button variant="outline" @click="confirmModalOpen = false">
                {{ __('common.cancel') }}
            </x-ui.button>
            <x-ui.button
                ::variant="pendingAction && pendingAction.variant === 'destructive' ? 'destructive' : 'default'"
                @click="confirmModalOpen = false; executeAction(pendingAction, pendingRowId)"
            >
                <span x-text="pendingAction ? pendingAction.label : 'Confirmar'"></span>
            </x-ui.button>
        </div>
    </x-ui.alert-dialog>
</div>
