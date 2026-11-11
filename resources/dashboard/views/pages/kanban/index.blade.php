@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $canCreate = $user && (
        (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin', 'admin', 'super-admin'])) ||
        (method_exists($user, 'can') && $user->can('kanban.create'))
    );
    $canEdit = $user && (
        (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin', 'admin', 'super-admin'])) ||
        (method_exists($user, 'can') && $user->can('kanban.edit'))
    );
    $canDelete = $user && (
        (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin', 'admin', 'super-admin'])) ||
        (method_exists($user, 'can') && $user->can('kanban.delete'))
    );

    $currentTab = $filters['tab'] ?? $filters['view'] ?? 'board';
    $search = $filters['search'] ?? '';
    $priority = $filters['priority'] ?? 'all';
    $assigneeId = $filters['assignee_id'] ?? 'all';

    $totalTasks = 0;
    foreach ($columns as $c) {
        $totalTasks += count($c['tasks'] ?? []);
    }

    $priorityFilterOptions = [
        ['value' => 'all', 'label' => __('kanban.priority.all')],
        ['value' => 'low', 'label' => __('kanban.priority.low')],
        ['value' => 'medium', 'label' => __('kanban.priority.medium')],
        ['value' => 'high', 'label' => __('kanban.priority.high')],
        ['value' => 'urgent', 'label' => __('kanban.priority.urgent')],
    ];

    $assigneeFilterOptions = [
        ['value' => 'all', 'label' => __('kanban.assignee.all')],
    ];
    foreach ($users ?? [] as $u) {
        $assigneeFilterOptions[] = [
            'value' => (string) ($u->uuid ?? $u->id),
            'label' => $u->name,
        ];
    }
@endphp

<x-layouts.app
    :title="__('kanban.title')"
    :breadcrumbs="[
        ['title' => __('kanban.title'), 'href' => '#'],
    ]"
>
    <div
        x-ignore
        data-alpine-lazy="kanbanBoard"
        x-data="kanbanBoard({
            currentUser: @js(auth()->user() ? ['name' => auth()->user()->name] : ['name' => __('client.user')]),
            adminDir: @js($adminDir),
            viewMode: @js($currentTab),
            search: @js($search),
            priorityFilter: @js($priority),
            assigneeFilter: @js($assigneeId),
            columns: @js($columns),
            users: @js($users),
            i18n: @js([
                'column_deleted_success' => __('kanban.column_deleted_success'),
                'column_delete_error' => __('kanban.column_delete_error'),
                'task_deleted_success' => __('kanban.task_deleted_success'),
                'task_delete_error' => __('kanban.task_delete_error'),
                'task_moved_success' => __('kanban.task_moved_success'),
                'tasks_reordered_success' => __('kanban.tasks_reordered_success'),
                'task_move_error' => __('kanban.task_move_error'),
                'columns_reordered_success' => __('kanban.columns_reordered_success'),
                'column_reorder_error' => __('kanban.column_reorder_error'),
                'attachment_uploaded' => __('kanban.attachment_uploaded'),
                'attachment_error' => __('kanban.attachment_error'),
                'just_now' => __('client.just_now'),
            ]),
        })"
        class="container py-6 px-4 mx-auto flex flex-col min-h-[calc(100vh-8rem)]"
    >
        {{-- Top Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">{{ __('kanban.title') }}</h1>
            </div>

            {{-- Right Tools: Filters Popover & + Add Dropdown --}}
            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Filters Popover --}}
                <div class="relative" @click.outside="filterPopoverOpen = false">
                    <x-ui.button
                        variant="outline"
                        type="button"
                        @click="filterPopoverOpen = !filterPopoverOpen"
                        class="border-border/80"
                    >
                        <x-hugeicons-filter class="h-4 w-4 mr-2 text-muted-foreground" />
                        <span>{{ __('kanban.filters') }}</span>
                        <template x-if="hasActiveFilters">
                            <span class="ml-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-primary-foreground">!</span>
                        </template>
                    </x-ui.button>

                    <div
                        x-show="filterPopoverOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 top-full mt-1.5 w-80 rounded-xl border border-border bg-popover text-popover-foreground shadow-2xl p-4 space-y-4 z-40"
                    >
                        <div class="flex items-center justify-between pb-2 border-b border-border/60">
                            <h4 class="font-semibold text-xs tracking-tight text-foreground uppercase">{{ __('kanban.filters') }}</h4>
                            <template x-if="hasActiveFilters">
                                <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-primary"
                                    type="button"
                                    @click="clearFilters(); filterPopoverOpen = false">
                                    <x-hugeicons-cancel-01 class="h-3 w-3" />
                                    <span>{{ __('kanban.clear_filters') }}</span>
                                </x-ui.button>
                            </template>
                        </div>

                        {{-- Priority Filter via Combobox --}}
                        <div class="space-y-1.5">
                            <x-ui.label class="text-xs font-semibold text-muted-foreground">{{ __('kanban.filter_priority') }}</x-ui.label>
                            <x-ui.combobox
                                x-model="priorityFilter"
                                :options="$priorityFilterOptions"
                                :searchable="false"
                            />
                        </div>

                        {{-- Assignee Filter via Command Combobox --}}
                        <div class="space-y-1.5">
                            <x-ui.label class="text-xs font-semibold text-muted-foreground">{{ __('kanban.filter_assignee') }}</x-ui.label>
                            <x-ui.combobox
                                x-model="assigneeFilter"
                                :options="$assigneeFilterOptions"
                                :searchable="true"
                                search-placeholder="{{ __('kanban.search_assignee') }}"
                            />
                        </div>

                        <div class="pt-2 flex justify-end">
                            <x-ui.button
                                type="button"
                                @click="updateFilter(); filterPopoverOpen = false"
                                class="w-full"
                            >
                                {{ __('common.apply') }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>

                {{-- + Add Dropdown Button --}}
                @if($canCreate)
                    <div class="relative" @click.outside="addDropdownOpen = false">
                        <x-ui.button
                            type="button"
                            @click="addDropdownOpen = !addDropdownOpen"
                           
                        >
                            <x-hugeicons-plus-sign class="h-4 w-4 mr-2" />
                            <span>{{ __('kanban.add') }}</span>
                        </x-ui.button>

                        <div
                            x-show="addDropdownOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 top-full mt-1.5 w-44 rounded-xl border border-border/80 bg-popover p-1 shadow-xl z-40 text-popover-foreground"
                        >
                            <button
                                type="button"
                                @click="openCreateTask()"
                                class="flex items-center gap-2 w-full px-2.5 py-1.5 text-xs text-foreground hover:bg-muted rounded-lg cursor-pointer transition-colors"
                            >
                                <x-hugeicons-plus-sign class="h-4 w-4 text-primary" />
                                <span>{{ __('kanban.add_task') }}</span>
                            </button>
                            <button
                                type="button"
                                @click="openCreateColumn()"
                                class="flex items-center gap-2 w-full px-2.5 py-1.5 text-xs text-foreground hover:bg-muted rounded-lg cursor-pointer transition-colors"
                            >
                                <x-hugeicons-kanban class="h-4 w-4 text-primary" />
                                <span>{{ __('kanban.add_board') }}</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Sub-Header: Search Input & View Switcher Tabs --}}
        <div class="border-border/60 flex flex-col gap-3 border-b pb-3 sm:flex-row sm:items-center sm:justify-between mb-6">
            {{-- Search & Total Tasks Label --}}
            <div class="flex items-center gap-3 flex-1">
                <div class="relative w-full sm:w-72 md:w-80">
                    <x-hugeicons-search-01 class="text-muted-foreground absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 pointer-events-none" />
                    <x-ui.input
                        x-model="search"
                        @keydown.enter="updateFilter()"
                        placeholder="{{ __('kanban.search_tasks') }}"
                        class="h-9 pl-9 text-xs"
                    />
                </div>
                <div class="text-muted-foreground hidden whitespace-nowrap text-xs sm:block">
                    <span x-text="'{{ __('kanban.total_tasks', ['count' => '__COUNT__']) }}'.replace('__COUNT__', columns.reduce((acc, c) => acc + ((c.tasks || []).length), 0))"></span>
                </div>
            </div>

            {{-- View Switcher (Board, List, Table) --}}
            <div class="border-border/80 bg-muted/30 inline-flex items-center self-end rounded-lg border p-0.5 sm:self-auto">
                <button
                    type="button"
                    @click="setView('board')"
                    class="flex h-8 w-8 items-center justify-center rounded-md cursor-pointer transition-colors"
                    :class="viewMode === 'board' ? 'bg-card text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                    data-tooltip="{{ __('kanban.views.board') }}" aria-label="{{ __('kanban.views.board') }}"
                >
                    <x-hugeicons-kanban class="h-4.5 w-4.5" />
                </button>
                <button
                    type="button"
                    @click="setView('list')"
                    class="flex h-8 w-8 items-center justify-center rounded-md cursor-pointer transition-colors"
                    :class="viewMode === 'list' ? 'bg-card text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                    data-tooltip="{{ __('kanban.views.list') }}" aria-label="{{ __('kanban.views.list') }}"
                >
                    <x-hugeicons-list-view class="h-4.5 w-4.5" />
                </button>
                <button
                    type="button"
                    @click="setView('table')"
                    class="flex h-8 w-8 items-center justify-center rounded-md cursor-pointer transition-colors"
                    :class="viewMode === 'table' ? 'bg-card text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
                    data-tooltip="{{ __('kanban.views.table') }}" aria-label="{{ __('kanban.views.table') }}"
                >
                    <x-hugeicons-table class="h-4.5 w-4.5" />
                </button>
            </div>
        </div>

        {{-- 1. Board View with Sortable Columns & Tasks --}}
        <div x-show="viewMode === 'board'" class="flex-1 overflow-x-auto pb-6 pt-2 sidebar-scrollbar">
            <div x-ref="boardContainer" class="flex items-start gap-4 min-w-max">
                <template x-for="(col, colIdx) in columns" :key="col.uuid || col.id">
                    <div
                        :class="collapsedColumns[col.uuid || col.id] ? 'w-12 min-h-[220px] max-h-[calc(100vh-280px)] p-2.5 hover:bg-muted/70 hover:border-primary/40 cursor-pointer' : 'w-80 max-w-full p-3.5'"
                        class="group relative flex flex-col shrink-0 rounded-2xl bg-muted/40 border border-border/60 shadow-xs transition-colors"
                    >
                        {{-- Collapsed Column State --}}
                        <div
                            x-show="collapsedColumns[col.uuid || col.id]"
                            class="flex flex-col items-center h-full select-none"
                            @click="toggleColumnCollapse(col.uuid || col.id)"
                            @mouseenter="if (window.__kanbanIsDragging) { toggleColumnCollapse(col.uuid || col.id); }"
                            :title="'{{ __('kanban.expand_column') }} &quot;' + col.name + '&quot;'"
                        >
                            {{-- Expand button --}}
                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground"
                                type="button"
                                @click.stop="toggleColumnCollapse(col.uuid || col.id)"
                               
                                data-tooltip="{{ __('kanban.expand_column') }}" aria-label="{{ __('kanban.expand_column') }}">
                                <x-hugeicons-maximize-screen class="h-4 w-4" />
                            </x-ui.button>

                            {{-- Vertical title & count --}}
                            <div class="flex-1 flex items-center justify-center py-4">
                                <div class="flex items-center gap-2 [writing-mode:vertical-rl] rotate-180 font-semibold text-xs tracking-tight text-foreground/80 group-hover:text-foreground">
                                    <template x-if="col.color">
                                        <span
                                            class="h-2 w-2 rounded-full ring-1 ring-border/50 shrink-0"
                                            :style="'background-color: ' + col.color"
                                        ></span>
                                    </template>
                                    <span class="truncate max-h-48" x-text="col.name"></span>
                                    <x-ui.badge variant="neutral" x-text="(col.tasks || []).length"></x-ui.badge>
                                </div>
                            </div>
                        </div>

                        {{-- Expanded Column State --}}
                        <div
                            x-show="!collapsedColumns[col.uuid || col.id]"
                            class="flex flex-col h-full"
                        >
                                {{-- Column Header --}}
                                <div class="flex items-center justify-between pb-3 px-1">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <template x-if="col.color">
                                            <span
                                                class="h-2.5 w-2.5 rounded-full ring-1.5 ring-border/40 shrink-0 shadow-2xs"
                                                :style="'background-color: ' + col.color"
                                            ></span>
                                        </template>
                                        <h3 class="font-semibold text-sm text-foreground tracking-tight truncate" x-text="col.name"></h3>
                                        <x-ui.badge variant="neutral" class="shrink-0" x-text="(col.tasks || []).length"></x-ui.badge>
                                    </div>

                                    <div class="flex items-center gap-0.5 shrink-0">
                                        {{-- Collapse Button --}}
                                        <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                            type="button"
                                            @click="toggleColumnCollapse(col.uuid || col.id)"
                                           
                                            data-tooltip="{{ __('kanban.collapse_column') }}" aria-label="{{ __('kanban.collapse_column') }}">
                                            <x-hugeicons-minimize-screen class="h-3.5 w-3.5" />
                                        </x-ui.button>

                                        {{-- Drag Handle --}}
                                        <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground/70 hover:text-foreground"
                                            type="button"
                                           
                                            data-tooltip="{{ __('kanban.drag_hint') }}" aria-label="{{ __('kanban.drag_hint') }}">
                                            <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                        </x-ui.button>

                                        {{-- Add Task to this Column --}}
                                        @if($canCreate)
                                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                                type="button"
                                                @click="openCreateTask(col.uuid || col.id)"
                                               
                                                data-tooltip="{{ __('kanban.add_task') }}" aria-label="{{ __('kanban.add_task') }}">
                                                <x-hugeicons-plus-sign class="h-4 w-4" />
                                            </x-ui.button>
                                        @endif

                                        {{-- Column Options Dropdown --}}
                                        <div class="relative" x-data="{ menuOpen: false }">
                                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                                type="button"
                                                @click="menuOpen = !menuOpen">
                                                <x-hugeicons-more-horizontal class="h-4 w-4" />
                                            </x-ui.button>
                                            <div
                                                x-show="menuOpen"
                                                x-cloak
                                                @click.outside="menuOpen = false"
                                                class="absolute right-0 top-full mt-1 w-44 rounded-xl border border-border/80 bg-popover p-1 shadow-lg z-30 text-popover-foreground text-xs"
                                            >
                                                <button
                                                    type="button"
                                                    @click="toggleColumnCollapse(col.uuid || col.id); menuOpen = false"
                                                    class="flex items-center gap-2 w-full px-2 py-1.5 text-foreground hover:bg-muted rounded-md cursor-pointer"
                                                >
                                                    <x-hugeicons-minimize-screen class="h-4 w-4 text-muted-foreground" />
                                                    <span>{{ __('kanban.collapse_column') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openEditColumn(col); menuOpen = false"
                                                    class="flex items-center gap-2 w-full px-2 py-1.5 text-foreground hover:bg-muted rounded-md cursor-pointer"
                                                >
                                                    <x-hugeicons-pencil-edit-01 class="h-4 w-4 text-muted-foreground" />
                                                    <span>{{ __('kanban.edit_column') }}</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="navigator.clipboard.writeText(col.name); window.showToast('{{ __('kanban.column_name_copied') }}', 'success'); menuOpen = false"
                                                    class="flex items-center gap-2 w-full px-2 py-1.5 text-foreground hover:bg-muted rounded-md cursor-pointer"
                                                >
                                                    <x-hugeicons-copy-01 class="h-4 w-4 text-muted-foreground" />
                                                    <span>{{ __('kanban.copy_name') }}</span>
                                                </button>
                                                <div class="my-1 border-t border-border/60"></div>
                                                <button
                                                    type="button"
                                                    @click="confirmDeleteColumn(col); menuOpen = false"
                                                    class="flex items-center gap-2 w-full px-2 py-1.5 text-destructive hover:bg-destructive/10 rounded-md cursor-pointer"
                                                >
                                                    <x-hugeicons-delete-02 class="h-4 w-4 text-destructive" />
                                                    <span>{{ __('kanban.delete_column') }}</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Sortable Tasks in Column --}}
                                <div
                                    :data-column-id="col.uuid || col.id"
                                    class="task-sortable-list flex flex-1 flex-col gap-3 min-h-[150px] overflow-y-auto max-h-[calc(100vh-280px)] pr-0.5 sidebar-scrollbar"
                                >
                                    {{-- Empty Tasks State --}}
                                    <template x-if="!col.tasks || col.tasks.length === 0">
                                        <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-border/80 p-6 text-center text-xs text-muted-foreground my-2">
                                            <p>{{ __('kanban.no_tasks') }}</p>
                                            @if($canCreate)
                                                <x-ui.button variant="ghost" size="sm" class="mt-1 text-primary"
                                                    type="button"
                                                    @click="openCreateTask(col.uuid || col.id)">
                                                    + {{ __('kanban.add_task') }}
                                                </x-ui.button>
                                            @endif
                                        </div>
                                    </template>

                                    <template x-for="task in (col.tasks || [])" :key="task.uuid || task.id">
                                        <div
                                            :data-task-id="task.uuid || task.id"
                                            @click="if (!window.__kanbanIsDragging) openDetailDrawer(task)"
                                            class="task-card group relative flex flex-col gap-2 rounded-xl bg-card p-3 border border-border/80 shadow-xs hover:border-primary/50 hover:shadow-md transition-all duration-150 cursor-pointer select-none"
                                        >
                                            {{-- Top Row: Priority + Due Date --}}
                                            <div class="flex items-center justify-between gap-1.5">
                                                <div
                                                    :class="{
                                                        'text-rose-500 bg-rose-500/10 border-rose-500/20': task.priority === 'urgent',
                                                        'text-amber-500 bg-amber-500/10 border-amber-500/20': task.priority === 'high',
                                                        'text-blue-500 bg-blue-500/10 border-blue-500/20': task.priority === 'medium',
                                                        'text-muted-foreground bg-muted border-border': task.priority === 'low'
                                                    }"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold tracking-wide uppercase border shrink-0"
                                                >
                                                    <x-hugeicons-flag-01 class="h-2.5 w-2.5" />
                                                    <span x-text="task.priority === 'urgent' ? '{{ __('kanban.priority.urgent') }}' : (task.priority === 'high' ? '{{ __('kanban.priority.high') }}' : (task.priority === 'medium' ? '{{ __('kanban.priority.medium') }}' : '{{ __('kanban.priority.low') }}'))"></span>
                                                </div>

                                                <template x-if="task.due_date">
                                                    <div
                                                        class="inline-flex items-center gap-1 text-[11px] font-medium transition-colors"
                                                        :class="isOverdue(task.due_date) ? 'text-destructive font-semibold' : 'text-muted-foreground'"
                                                        :title="isOverdue(task.due_date) ? '{{ __('kanban.overdue') }}' : undefined"
                                                    >
                                                        <x-hugeicons-calendar-01 class="h-3 w-3" />
                                                        <span x-text="formatDate(task.due_date)"></span>
                                                    </div>
                                                </template>
                                            </div>

                                            {{-- Task Title & Description --}}
                                            <div class="space-y-1">
                                                <h4 class="font-semibold text-sm leading-snug tracking-tight text-foreground transition-colors group-hover:text-primary line-clamp-2" x-text="task.title"></h4>
                                                <template x-if="task.description">
                                                    <p class="text-xs text-muted-foreground line-clamp-2 leading-relaxed" x-text="task.description"></p>
                                                </template>
                                            </div>

                                            {{-- Footer Badges & Assignee Avatars --}}
                                            <div class="flex items-center justify-between text-xs text-muted-foreground pt-1 border-t border-border/50">
                                                <div class="flex items-center gap-2">
                                                    <template x-if="task.checklists && task.checklists.length > 0">
                                                        <span class="flex items-center gap-0.5 text-[11px]" :class="getCompletedChecklistsCount(task) === task.checklists.length ? 'text-emerald-500 font-bold' : ''">
                                                            <x-hugeicons-tick-02 class="h-3 w-3" />
                                                            <span x-text="getCompletedChecklistsCount(task) + '/' + task.checklists.length"></span>
                                                        </span>
                                                    </template>
                                                    <template x-if="task.attachments && task.attachments.length > 0">
                                                        <span class="flex items-center gap-0.5 text-[11px]">
                                                            <x-hugeicons-attachment-01 class="h-3 w-3" />
                                                            <span x-text="task.attachments.length"></span>
                                                        </span>
                                                    </template>
                                                    <template x-if="task.comments && task.comments.length > 0">
                                                        <span class="flex items-center gap-0.5 text-[11px]">
                                                            <x-hugeicons-comment-01 class="h-3 w-3" />
                                                            <span x-text="task.comments.length"></span>
                                                        </span>
                                                    </template>
                                                </div>

                                                {{-- Assignees Overlapping Stack --}}
                                                <div class="flex -space-x-1.5 overflow-hidden shrink-0">
                                                    <template x-for="a in (task.assignees || []).slice(0, 3)" :key="a.uuid || a.id">
                                                        <div
                                                            class="size-5 rounded-full border border-card bg-primary/20 text-primary flex items-center justify-center font-bold text-[8px] overflow-hidden"
                                                            :title="a.name"
                                                        >
                                                            <template x-if="a.avatar">
                                                                <img :src="a.avatar" :alt="a.name" class="size-full object-cover" />
                                                            </template>
                                                            <template x-if="!a.avatar">
                                                                <span x-text="a.name.slice(0, 2).toUpperCase()"></span>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="task.assignees && task.assignees.length > 3">
                                                        <div class="size-5 rounded-full border border-card bg-muted text-muted-foreground flex items-center justify-center font-bold text-[8px]">
                                                            <span x-text="'+' + (task.assignees.length - 3)"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Add Board / Column placeholder button at end --}}
                @if($canCreate)
                    <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground"
                        type="button"
                        @click="openCreateColumn()">
                        <x-hugeicons-plus-sign class="h-4 w-4" />
                        <span>{{ __('kanban.add_board') }}</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        {{-- 2. List View (Grouped by Column) --}}
        <div x-show="viewMode === 'list'" x-cloak class="space-y-4">
            <template x-for="col in columns" :key="col.uuid || col.id">
                <x-ui.card>
                    <x-ui.card-header class="p-4 border-b flex flex-row items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full" :style="'background-color: ' + (col.color || '#3b82f6')"></span>
                            <h4 class="font-bold text-sm text-foreground" x-text="col.name"></h4>
                            <x-ui.badge variant="neutral" x-text="(col.tasks || []).length"></x-ui.badge>
                        </div>
                    </x-ui.card-header>
                    <x-ui.card-content class="p-0 sm:p-0 divide-y">
                        <template x-for="task in (col.tasks || [])" :key="task.uuid || task.id">
                            <div
                                @click="openDetailDrawer(task)"
                                class="p-3.5 flex items-center justify-between gap-4 hover:bg-muted/40 cursor-pointer transition-colors"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        :class="{
                                            'text-rose-500 bg-rose-500/10 border-rose-500/20': task.priority === 'urgent',
                                            'text-amber-500 bg-amber-500/10 border-amber-500/20': task.priority === 'high',
                                            'text-blue-500 bg-blue-500/10 border-blue-500/20': task.priority === 'medium',
                                            'text-muted-foreground bg-muted border-border': task.priority === 'low'
                                        }"
                                        class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded border shrink-0"
                                        x-text="task.priority"
                                    ></span>
                                    <span class="text-sm font-semibold text-foreground truncate" x-text="task.title"></span>
                                </div>
                                <div class="flex items-center gap-4 shrink-0 text-xs text-muted-foreground">
                                    <span x-text="formatDate(task.due_date)"></span>
                                    <x-hugeicons-chevron-right class="h-4 w-4" />
                                </div>
                            </div>
                        </template>
                    </x-ui.card-content>
                </x-ui.card>
            </template>
        </div>

        {{-- 3. Table View --}}
        <div x-show="viewMode === 'table'" x-cloak>
            <x-ui.card>
                <x-ui.card-content class="p-0 sm:p-0 overflow-hidden">
                    <table class="w-full caption-bottom text-sm border-collapse">
                        <thead class="[&_tr]:border-b">
                            <tr class="border-b transition-colors hover:bg-muted/50">
                                <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('kanban.task_title') }}</th>
                                <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('kanban.column') }}</th>
                                <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('kanban.priority_label') }}</th>
                                <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('kanban.due_date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="[&_tr:last-child]:border-0 divide-y">
                            <template x-for="col in columns" :key="col.uuid || col.id">
                                <template x-for="task in (col.tasks || [])" :key="task.uuid || task.id">
                                    <tr
                                        @click="openDetailDrawer(task)"
                                        class="border-b transition-colors hover:bg-muted/40 cursor-pointer"
                                    >
                                        <td class="p-4 align-middle font-semibold text-foreground" x-text="task.title"></td>
                                        <td class="p-4 align-middle text-muted-foreground" x-text="col.name"></td>
                                        <td class="p-4 align-middle">
                                            <span
                                                :class="{
                                                    'text-rose-500 bg-rose-500/10 border-rose-500/20': task.priority === 'urgent',
                                                    'text-amber-500 bg-amber-500/10 border-amber-500/20': task.priority === 'high',
                                                    'text-blue-500 bg-blue-500/10 border-blue-500/20': task.priority === 'medium',
                                                    'text-muted-foreground bg-muted border-border': task.priority === 'low'
                                                }"
                                                class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded border"
                                                x-text="task.priority"
                                            ></span>
                                        </td>
                                        <td class="p-4 align-middle text-muted-foreground text-xs" x-text="formatDate(task.due_date) || '—'"></td>
                                    </tr>
                                </template>
                            </template>
                        </tbody>
                    </table>
                </x-ui.card-content>
            </x-ui.card>
        </div>

        {{-- Modals & Drawer Partials --}}
        @include('dashboard::pages.kanban.partials.task-modal', ['columns' => $columns, 'users' => $users])
        @include('dashboard::pages.kanban.partials.column-modal')
        @include('dashboard::pages.kanban.partials.task-detail-drawer', ['columns' => $columns])

        {{-- Confirm Delete Column Modal Dialog --}}
        <template x-teleport="body">
            <div x-show="deleteColumnDialogOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div
                    x-show="deleteColumnDialogOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="deleteColumnDialogOpen = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="deleteColumnDialogOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.outside="deleteColumnDialogOpen = false"
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="h-10 w-10 rounded-full bg-destructive/10 text-destructive flex items-center justify-center shrink-0">
                                <x-hugeicons-delete-02 class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h3 class="font-bold text-base text-foreground">{{ __('kanban.delete_column_title') }}</h3>
                                <p class="text-xs text-muted-foreground leading-relaxed">{{ __('kanban.delete_column_desc') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                        <x-ui.button type="button" variant="outline" @click="deleteColumnDialogOpen = false">
                            {{ __('common.cancel') }}
                        </x-ui.button>
                        <x-ui.button type="button" variant="destructive" @click="executeDeleteColumn()" x-bind:disabled="isDeletingColumn">
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span x-show="!isDeletingColumn">{{ __('common.delete') }}</span>
                            <span x-show="isDeletingColumn">{{ __('common.deleting') }}</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Confirm Delete Task Modal Dialog --}}
        <template x-teleport="body">
            <div x-show="deleteTaskDialogOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div
                    x-show="deleteTaskDialogOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="deleteTaskDialogOpen = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="deleteTaskDialogOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.outside="deleteTaskDialogOpen = false"
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="h-10 w-10 rounded-full bg-destructive/10 text-destructive flex items-center justify-center shrink-0">
                                <x-hugeicons-delete-02 class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h3 class="font-bold text-base text-foreground">{{ __('kanban.delete_task_title') }}</h3>
                                <p class="text-xs text-muted-foreground leading-relaxed">{{ __('kanban.delete_task_desc') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                        <x-ui.button type="button" variant="outline" @click="deleteTaskDialogOpen = false">
                            {{ __('common.cancel') }}
                        </x-ui.button>
                        <x-ui.button type="button" variant="destructive" @click="executeDeleteTask()" x-bind:disabled="isDeletingTask">
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span x-show="!isDeletingTask">{{ __('common.delete') }}</span>
                            <span x-show="isDeletingTask">{{ __('common.deleting') }}</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
