@props([
    'columns' => [],
    'users' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();

    $columnOptions = collect($columns)->map(fn($c) => [
        'value' => (string) ($c['id'] ?? $c['uuid']),
        'label' => $c['name'],
    ])->all();

    $priorityOptions = [
        ['value' => 'low', 'label' => __('kanban.priority.low')],
        ['value' => 'medium', 'label' => __('kanban.priority.medium')],
        ['value' => 'high', 'label' => __('kanban.priority.high')],
        ['value' => 'urgent', 'label' => __('kanban.priority.urgent')],
    ];
@endphp

{{-- Task Form Floating Drawer (Create / Edit) --}}
<template x-teleport="body">
<div
    x-show="taskModalOpen"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    @keydown.escape.window="taskModalOpen = false"
>
    {{-- Floating Backdrop --}}
    <div
        x-show="taskModalOpen"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="taskModalOpen = false"
        class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
        aria-hidden="true"
    ></div>

    {{-- Slide-over Flex Shell --}}
    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 pointer-events-none">
        <div
            x-show="taskModalOpen"
            x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen max-w-xl md:max-w-2xl my-2 mr-2 sm:my-3 sm:mr-3 h-[calc(100vh-1rem)] sm:h-[calc(100vh-1.5rem)] rounded-2xl sm:rounded-3xl border border-border/80 bg-muted/40 dark:bg-muted/20 text-foreground p-2 sm:p-2.5 shadow-2xl backdrop-blur-sm flex flex-col outline-none overflow-hidden"
        >
            <div class="relative flex-1 min-h-0 flex flex-col rounded-xl sm:rounded-2xl bg-card shadow-2xs overflow-hidden">
                {{-- Drawer Header --}}
            <div class="border-b border-border/70 bg-card flex shrink-0 items-center justify-between px-6 py-4">
                <div class="min-w-0 space-y-0.5">
                    <h3 class="text-base font-bold text-foreground flex items-center gap-2 truncate">
                        <span x-text="editingTask ? '{{ __('kanban.edit_task') }}' : '{{ __('kanban.add_task') }}'"></span>
                        <template x-if="editingTask && editingTask.title">
                            <span class="text-xs font-normal text-muted-foreground truncate max-w-[200px]" x-text="'(' + editingTask.title + ')'"></span>
                        </template>
                    </h3>
                    <p class="text-xs text-muted-foreground truncate">{{ __('kanban.task_form_desc') }}</p>
                </div>

                <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                    type="button"
                    @click="taskModalOpen = false">
                    <x-hugeicons-cancel-01 class="h-4 w-4" />
                </x-ui.button>
            </div>

            {{-- Drawer Form Body --}}
            <form
                :action="editingTask ? '/{{ $adminDir }}/kanban/tasks/' + (editingTask.uuid || editingTask.id) : '/{{ $adminDir }}/kanban/tasks'"
                method="POST"
                x-data="{ isSubmitting: false }"
                @submit="isSubmitting = true"
                class="flex flex-col flex-1 min-h-0 overflow-hidden"
            >
                @csrf
                <template x-if="editingTask">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                    {{-- Title --}}
                    <div class="space-y-1.5">
                        <x-ui.label for="task_title_input" class="text-sm font-medium">
                            {{ __('kanban.task_title') }} <span class="text-destructive">*</span>
                        </x-ui.label>
                        <x-ui.input
                            id="task_title_input"
                            name="title"
                            x-model="taskForm.title"
                            required
                            placeholder="{{ __('kanban.task_title_placeholder') }}"
                            autofocus />
                    </div>

                    {{-- Column & Priority Row --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Column Selection via Combobox --}}
                        <div class="space-y-1.5">
                            <x-ui.label for="task_column_id" class="text-sm font-medium">{{ __('kanban.column') }}</x-ui.label>
                            <x-ui.combobox
                                id="task_column_id"
                                name="column_id"
                                x-model="taskForm.column_id"
                                :options="$columnOptions"
                                placeholder="{{ __('kanban.select_column') }}"
                                search-placeholder="{{ __('kanban.search_column') }}"
                            />
                        </div>

                        {{-- Priority --}}
                        <div class="space-y-1.5">
                            <x-ui.label for="task_priority_input" class="text-sm font-medium">{{ __('kanban.priority_label') }}</x-ui.label>
                            <x-ui.combobox
                                id="task_priority_input"
                                name="priority"
                                x-model="taskForm.priority"
                                :options="$priorityOptions"
                                :searchable="false"
                            />
                        </div>
                    </div>

                    {{-- Due Date --}}
                    <div class="space-y-1.5">
                        <x-ui.label for="task_due_date_input" class="text-sm font-medium">{{ __('kanban.due_date') }}</x-ui.label>
                        <x-ui.date-picker
                            id="task_due_date_input"
                            name="due_date"
                            model="taskForm.due_date" />
                    </div>

                    {{-- Description --}}
                    <div class="space-y-1.5">
                        <x-ui.label for="task_desc_input" class="text-sm font-medium">{{ __('kanban.task_description') }}</x-ui.label>
                        <x-ui.textarea
                            id="task_desc_input"
                            name="description"
                            x-model="taskForm.description"
                            rows="4"
                            placeholder="{{ __('kanban.task_desc_placeholder') }}"
                        ></x-ui.textarea>
                    </div>

                    {{-- Assignees Multi-select with Search & Badges --}}
                    <div class="space-y-2" x-data="{ userSearch: '' }">
                        <div class="flex items-center justify-between">
                            <x-ui.label class="text-sm font-medium">{{ __('kanban.assignees') }}</x-ui.label>
                            <span class="text-xs text-muted-foreground" x-text="taskForm.assignee_ids.length + ' selecionado(s)'"></span>
                        </div>

                        <div class="relative">
                            <x-hugeicons-search-01 class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-muted-foreground pointer-events-none" />
                            <x-ui.input type="text" x-model="userSearch" placeholder="{{ __('kanban.search_assignee') }}" class="w-full pl-8 pr-3 text-xs" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-48 overflow-y-auto p-2 rounded-xl border border-border/80 bg-muted/20">
                            @foreach($users as $u)
                                @php
                                    $uId = (string) ($u->uuid ?? $u->id);
                                    $uName = $u->name;
                                @endphp
                                <label
                                    x-show="!userSearch.trim() || '{{ strtolower(addslashes($uName)) }}'.includes(userSearch.toLowerCase().trim())"
                                    class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-card cursor-pointer transition-colors border border-transparent hover:border-border/60 select-none"
                                >
                                    <x-ui.checkbox
                                        name="assignee_ids[]"
                                        value="{{ $uId }}"
                                        x-bind:checked="taskForm.assignee_ids.includes('{{ $uId }}') || taskForm.assignee_ids.includes({{ $u->id }})"
                                        @change="
                                            const val = '{{ $uId }}';
                                            if ($event.target.checked) {
                                                if (!taskForm.assignee_ids.includes(val)) taskForm.assignee_ids.push(val);
                                            } else {
                                                taskForm.assignee_ids = taskForm.assignee_ids.filter(x => x !== val && x !== {{ $u->id }});
                                            }
                                        "
                                    />
                                    <div class="size-6 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-[10px] shrink-0 overflow-hidden">
                                        @if(!empty($u->avatar))
                                            <img src="{{ $u->avatar }}" alt="{{ $uName }}" class="size-full object-cover" />
                                        @else
                                            {{ strtoupper(substr($uName, 0, 2)) }}
                                        @endif
                                    </div>
                                    <span class="text-xs truncate font-medium text-foreground">{{ $uName }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Drawer Footer --}}
                <div class="border-t border-border/70 bg-card/60 px-6 py-4 flex items-center justify-end gap-2.5 shrink-0">
                    <x-ui.button type="button" variant="outline" @click="taskModalOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <x-ui.button
                        type="submit"
                        ::loading="isSubmitting"
                        loading-text="{{ __('common.saving') }}"
                    >
                        <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                        <span x-text="editingTask ? '{{ __('common.save') }}' : '{{ __('common.create') }}'"></span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
</template>
