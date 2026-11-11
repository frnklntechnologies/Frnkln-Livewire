@props([
    'columns' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

{{-- Task Detail Slide-over Floating Drawer --}}
<template x-teleport="body">
<div
    x-show="detailDrawerOpen"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    @keydown.escape.window="detailDrawerOpen = false"
>
    {{-- Floating Backdrop --}}
    <div
        x-show="detailDrawerOpen"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="detailDrawerOpen = false"
        class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
        aria-hidden="true"
    ></div>

    {{-- Slide-over Flex Shell --}}
    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 z-10 pointer-events-none">
        <div
            x-show="detailDrawerOpen"
            x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen max-w-xl md:max-w-2xl my-2 mr-2 sm:my-3 sm:mr-3 h-[calc(100vh-1rem)] sm:h-[calc(100vh-1.5rem)] rounded-2xl sm:rounded-3xl border border-border/80 bg-muted/40 dark:bg-muted/20 text-foreground p-2 sm:p-2.5 shadow-2xl backdrop-blur-sm flex flex-col outline-none overflow-hidden"
        >
            <template x-if="activeTask">
                <div class="relative flex-1 min-h-0 flex flex-col rounded-xl sm:rounded-2xl bg-card shadow-2xs overflow-hidden">
                    {{-- Header --}}
                    <div class="border-b border-border/70 bg-card flex shrink-0 items-start justify-between gap-4 px-6 py-4">
                        <div class="flex-1 space-y-1.5 pr-2 min-w-0">
                            <div class="flex items-center gap-2 pb-1">
                                <x-ui.badge variant="neutral" x-text="getColumnName(activeTask.column_id)"></x-ui.badge>
                                <x-ui.badge variant="neutral" class="gap-1.5">
                                    <span class="size-2 rounded-full" :class="{
                                        'bg-rose-500': activeTask.priority === 'urgent',
                                        'bg-red-500': activeTask.priority === 'high',
                                        'bg-amber-500': activeTask.priority === 'medium',
                                        'bg-blue-500': activeTask.priority === 'low'
                                    }"></span>
                                    <span class="uppercase text-[10px] font-bold" x-text="activeTask.priority"></span>
                                </x-ui.badge>
                            </div>
                            <h2 class="text-foreground text-xl font-bold leading-snug truncate" x-text="activeTask.title"></h2>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 -mr-2">
                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                type="button"
                                @click="openEditTask(activeTask)"
                               
                                data-tooltip="{{ __('kanban.edit_task') }}" aria-label="{{ __('kanban.edit_task') }}">
                                <x-hugeicons-pencil-edit-01 class="h-4 w-4" />
                            </x-ui.button>
                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                type="button"
                                @click="confirmDeleteTask(activeTask)"
                               
                                data-tooltip="{{ __('kanban.delete_task') }}" aria-label="{{ __('kanban.delete_task') }}">
                                <x-hugeicons-delete-02 class="h-4 w-4" />
                            </x-ui.button>
                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                type="button"
                                @click="detailDrawerOpen = false"
                               
                                data-tooltip="{{ __('common.close') }}" aria-label="{{ __('common.close') }}">
                                <x-hugeicons-cancel-01 class="h-4 w-4" />
                            </x-ui.button>
                        </div>
                    </div>

                    {{-- Scrollable Drawer Body --}}
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                        {{-- Meta Info Grid --}}
                        <div class="bg-muted/40 border-border/60 grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl border p-4 text-sm">
                            {{-- Assignees --}}
                            <div class="space-y-1">
                                <span class="text-muted-foreground block text-xs font-medium uppercase tracking-wider">{{ __('kanban.assignees') }}</span>
                                <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                    <template x-if="activeTask.assignees && activeTask.assignees.length > 0">
                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="u in activeTask.assignees" :key="u.id">
                                                <div class="bg-card border border-border/60 shadow-2xs flex items-center gap-1.5 rounded-full px-2 py-0.5">
                                                    <div class="size-4 rounded-full bg-primary/20 text-primary flex items-center justify-center text-[9px] font-bold">
                                                        <span x-text="u.name.slice(0, 2).toUpperCase()"></span>
                                                    </div>
                                                    <span class="text-xs truncate max-w-[100px]" x-text="u.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!activeTask.assignees || activeTask.assignees.length === 0">
                                        <span class="text-muted-foreground text-xs italic">{{ __('kanban.none') }}</span>
                                    </template>
                                </div>
                            </div>

                            {{-- Due Date --}}
                            <div class="space-y-1">
                                <span class="text-muted-foreground block text-xs font-medium uppercase tracking-wider">{{ __('kanban.due_date') }}</span>
                                <div class="flex items-center gap-1.5 pt-1 text-xs font-medium">
                                    <x-hugeicons-calendar-03 class="h-4 w-4 text-muted-foreground shrink-0" />
                                    <template x-if="activeTask.due_date">
                                        <span x-text="formatDate(activeTask.due_date)" :class="isOverdue(activeTask.due_date) ? 'text-destructive font-bold' : 'text-foreground'"></span>
                                    </template>
                                    <template x-if="!activeTask.due_date">
                                        <span class="text-muted-foreground">{{ __('kanban.not_defined') }}</span>
                                    </template>
                                </div>
                            </div>

                            {{-- Progress --}}
                            <div class="space-y-1">
                                <span class="text-muted-foreground block text-xs font-medium uppercase tracking-wider">{{ __('kanban.progress') }}</span>
                                <div class="space-y-1.5 pt-0.5">
                                    <div class="flex justify-between text-xs font-medium">
                                        <span>{{ __('kanban.completion') }}</span>
                                        <span x-text="calculateProgress(activeTask) + '%'"></span>
                                    </div>
                                    <div class="h-1.5 w-full bg-secondary rounded-full overflow-hidden">
                                        <div class="h-full bg-primary rounded-full transition-all duration-300" :style="'width: ' + calculateProgress(activeTask) + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Description --}}
                        <template x-if="activeTask.description">
                            <div class="space-y-1.5">
                                <h4 class="text-muted-foreground text-xs font-semibold uppercase tracking-wider">{{ __('kanban.task_description') }}</h4>
                                <p class="text-foreground bg-muted/20 border-border/40 whitespace-pre-line rounded-lg border p-3.5 text-sm leading-relaxed" x-text="activeTask.description"></p>
                            </div>
                        </template>

                        {{-- Checklists / Subtasks --}}
                        <div class="space-y-3 pt-2">
                            <h4 class="text-muted-foreground flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider">
                                <x-hugeicons-tick-02 class="h-4 w-4 text-primary" />
                                <span>{{ __('kanban.checklists') }}</span>
                                <span x-text="'(' + getCompletedChecklistsCount(activeTask) + '/' + (activeTask.checklists ? activeTask.checklists.length : 0) + ')'"></span>
                            </h4>

                            <div class="space-y-2">
                                <template x-for="item in (activeTask.checklists || [])" :key="item.uuid || item.id">
                                    <div class="border-border/60 bg-card hover:bg-muted/30 group flex items-center justify-between gap-3 rounded-lg border p-3 transition-colors">
                                        <div class="flex min-w-0 flex-1 items-center gap-3">
                                            <x-ui.checkbox ::checked="item.is_completed" @change="toggleChecklist(item)" />
                                            <span
                                                :class="item.is_completed ? 'text-muted-foreground line-through' : 'text-foreground'"
                                                class="flex-1 cursor-pointer select-none truncate text-sm transition-all"
                                                x-text="item.title"
                                                @click="toggleChecklist(item)"
                                            ></span>
                                        </div>
                                        <x-ui.button variant="ghost-destructive" size="icon-sm" class="shrink-0 opacity-60"
                                            type="button"
                                            @click="deleteChecklist(item)"
                                           
                                            data-tooltip="{{ __('kanban.delete_checklist_item') }}" aria-label="{{ __('kanban.delete_checklist_item') }}">
                                            <x-hugeicons-delete-02 class="h-4 w-4" />
                                        </x-ui.button>
                                    </div>
                                </template>

                                <form @submit.prevent="addChecklist()" class="flex gap-2 pt-1">
                                    <x-ui.input
                                        x-model="newChecklistTitle"
                                        placeholder="{{ __('kanban.add_subtask') }}"
                                        class="h-9 text-xs"
                                    />
                                    <x-ui.button type="submit" size="sm" class="shrink-0">
                                        <x-hugeicons-plus-sign class="h-4 w-4 mr-1" />
                                        <span>{{ __('kanban.add') }}</span>
                                    </x-ui.button>
                                </form>
                            </div>
                        </div>

                        {{-- Attachments --}}
                        <div class="space-y-3 pt-3 border-t border-border/50">
                            <div class="flex items-center justify-between">
                                <h4 class="text-muted-foreground flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider">
                                    <x-hugeicons-attachment-01 class="h-4 w-4" />
                                    <span>{{ __('kanban.attachments') }}</span>
                                    <span x-text="'(' + (activeTask.attachments ? activeTask.attachments.length : 0) + ')'"></span>
                                </h4>

                                <label class="cursor-pointer text-primary hover:underline text-xs font-medium inline-flex items-center gap-1">
                                    <x-hugeicons-plus-sign class="h-3.5 w-3.5" />
                                    <span>{{ __('kanban.add_attachment_file') }}</span>
                                    <input type="file" class="hidden" @change="uploadAttachment($event)" />
                                </label>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="file in (activeTask.attachments || [])" :key="file.uuid || file.id">
                                    <div class="border-border/60 bg-card flex items-center justify-between rounded-lg border p-3 text-sm">
                                        <div class="flex items-center gap-2.5 overflow-hidden">
                                            <x-hugeicons-attachment-01 class="text-muted-foreground h-4 w-4 shrink-0" />
                                            <span class="truncate font-medium text-xs" x-text="file.file_name"></span>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <a
                                                :href="file.file_path"
                                                target="_blank"
                                                class="text-muted-foreground hover:text-foreground hover:bg-muted p-1 rounded transition-colors"
                                                data-tooltip="{{ __('kanban.download_attachment') }}" aria-label="{{ __('kanban.download_attachment') }}"
                                            >
                                                <x-hugeicons-download-01 class="h-4 w-4" />
                                            </a>
                                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                                type="button"
                                                @click="deleteAttachment(file)"
                                               
                                                data-tooltip="{{ __('kanban.delete_attachment') }}" aria-label="{{ __('kanban.delete_attachment') }}">
                                                <x-hugeicons-delete-02 class="h-4 w-4" />
                                            </x-ui.button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <template x-if="!activeTask.attachments || activeTask.attachments.length === 0">
                                <p class="text-muted-foreground text-xs italic">{{ __('kanban.no_attachments') }}</p>
                            </template>
                        </div>

                        {{-- Comments Thread --}}
                        <div class="space-y-4 pt-3 border-t border-border/50">
                            <h4 class="text-muted-foreground flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider">
                                <x-hugeicons-comment-01 class="h-4 w-4" />
                                <span>{{ __('kanban.comments') }}</span>
                                <span x-text="'(' + (activeTask.comments ? activeTask.comments.length : 0) + ')'"></span>
                            </h4>

                            <div class="space-y-3.5">
                                <template x-for="comment in (activeTask.comments || [])" :key="comment.uuid || comment.id">
                                    <div class="flex gap-3 text-sm">
                                        <div class="size-8 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                                            <span x-text="comment.user ? comment.user.name.slice(0, 2).toUpperCase() : 'U'"></span>
                                        </div>
                                        <div class="bg-muted/40 border-border/40 flex-1 rounded-xl border p-3.5 space-y-1">
                                            <div class="flex items-center justify-between pb-1">
                                                <span class="font-semibold text-xs text-foreground" x-text="comment.user ? comment.user.name : @js(__('client.user'))"></span>
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[11px] text-muted-foreground" x-text="comment.created_at || 'Recente'"></span>
                                                    <x-ui.button variant="ghost-destructive" size="icon-sm"
                                                        type="button"
                                                        @click="deleteComment(comment)"
                                                       
                                                        data-tooltip="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                                        <x-hugeicons-delete-02 class="h-3 w-3" />
                                                    </x-ui.button>
                                                </div>
                                            </div>
                                            <p class="text-xs text-foreground whitespace-pre-line leading-relaxed" x-text="comment.content"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Add Comment Form --}}
                            <form @submit.prevent="addComment()" class="space-y-2 pt-2">
                                <x-ui.textarea x-model="newCommentText" rows="2" placeholder="{{ __('kanban.write_comment') }}" required />
                                <div class="flex justify-end">
                                    <x-ui.button type="submit">
                                        <x-hugeicons-comment-add-01 class="h-4 w-4 mr-2" />
                                        <span>{{ __('kanban.post_comment') }}</span>
                                    </x-ui.button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
</template>

