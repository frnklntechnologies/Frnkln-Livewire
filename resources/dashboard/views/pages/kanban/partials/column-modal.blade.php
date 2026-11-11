@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

{{-- Column Form Floating Drawer (Create / Edit) --}}
<template x-teleport="body">
<div
    x-show="columnModalOpen"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
    @keydown.escape.window="columnModalOpen = false"
>
    {{-- Floating Backdrop --}}
    <div
        x-show="columnModalOpen"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="columnModalOpen = false"
        class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
        aria-hidden="true"
    ></div>

    {{-- Slide-over Flex Shell --}}
    <div class="fixed inset-y-0 right-0 max-w-full flex pl-10 z-10 pointer-events-none">
        <div
            x-show="columnModalOpen"
            x-transition:enter="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300 sm:duration-400"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen max-w-md my-2 mr-2 sm:my-3 sm:mr-3 h-[calc(100vh-1rem)] sm:h-[calc(100vh-1.5rem)] rounded-2xl sm:rounded-3xl border border-border/80 bg-muted/40 dark:bg-muted/20 text-foreground p-2 sm:p-2.5 shadow-2xl backdrop-blur-sm flex flex-col outline-none overflow-hidden"
        >
            <div class="relative flex-1 min-h-0 flex flex-col rounded-xl sm:rounded-2xl bg-card shadow-2xs overflow-hidden">
                <form
                    :action="editingColumn ? '/{{ $adminDir }}/kanban/columns/' + (editingColumn.uuid || editingColumn.id) : '/{{ $adminDir }}/kanban/columns'"
                    method="POST"
                    x-data="{ isSubmitting: false }"
                    @submit="isSubmitting = true"
                    class="flex h-full min-h-0 flex-col"
                >
                    @csrf
                    <template x-if="editingColumn">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    {{-- Drawer Header --}}
                    <div class="border-b border-border/70 bg-card flex shrink-0 flex-row items-center justify-between gap-4 px-5 sm:px-6 py-3.5 sm:py-4 text-left">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-8 w-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center ring-1 ring-primary/20 shrink-0">
                                <x-hugeicons-kanban class="h-4 w-4" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-foreground text-base font-bold flex items-center gap-2 truncate">
                                    <span x-text="editingColumn ? '{{ __('kanban.edit_column') }}' : '{{ __('kanban.create_column') }}'"></span>
                                    <template x-if="editingColumn && editingColumn.name">
                                        <span class="text-xs font-normal text-muted-foreground truncate max-w-[180px]" x-text="'(' + editingColumn.name + ')'"></span>
                                    </template>
                                </h3>
                                <p class="text-muted-foreground text-xs truncate">
                                    {{ __('kanban.column_form_desc') }}
                                </p>
                            </div>
                        </div>

                        <div class="-mr-1 -mt-1 flex items-center gap-1">
                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                type="button"
                                @click="columnModalOpen = false">
                                <x-hugeicons-cancel-01 class="h-4 w-4" />
                                <span class="sr-only">{{ __('common.cancel') }}</span>
                            </x-ui.button>
                        </div>
                    </div>

                    {{-- Drawer Body --}}
                    <div class="space-y-4 px-6 py-5 overflow-y-auto flex-1">
                        <div class="space-y-1.5">
                            <x-ui.label for="col_name">{{ __('kanban.column_name') }} <span class="text-destructive">*</span></x-ui.label>
                            <x-ui.input
                                id="col_name"
                                name="name"
                                x-model="columnName"
                                required
                                :placeholder="__('views.kanban_partials_column_modal.e_g_in_progress_review')"
                                autofocus />
                        </div>

                        <div class="space-y-1.5">
                            <x-ui.label>{{ __('kanban.color') }}</x-ui.label>
                            <div class="flex items-center gap-3">
                                <input
                                    type="color"
                                    name="color"
                                    x-model="columnColor"
                                    class="size-10 rounded-xl border border-border/80 cursor-pointer p-0.5 bg-background shadow-2xs" />
                                <x-ui.input
                                    type="text"
                                    x-model="columnColor"
                                    class="font-mono text-xs uppercase w-32" />
                            </div>
                        </div>
                    </div>

                    {{-- Drawer Footer --}}
                    <div class="border-t border-border/70 bg-card/60 px-6 py-4 flex items-center justify-end gap-2.5 shrink-0">
                        <x-ui.button type="button" variant="outline" @click="columnModalOpen = false">
                            {{ __('common.cancel') }}
                        </x-ui.button>
                        <x-ui.button
                            type="submit"
                            ::loading="isSubmitting"
                            loading-text="{{ __('common.saving') }}"
                        >
                            <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                            <span>{{ __('common.save') }}</span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</template>
