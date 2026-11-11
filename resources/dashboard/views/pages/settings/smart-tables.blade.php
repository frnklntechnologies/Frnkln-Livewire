@props([
    'settings' => [
        'pagination_type' => 'simple',
        'show_column_visibility' => true,
        'show_export_button' => true,
        'enable_edit_lock' => true,
    ],
    'paginationTypes' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $currentPagination = old('pagination_type', $settings['pagination_type'] ?? 'simple');
    $showColVis = old('show_column_visibility', $settings['show_column_visibility'] ?? true);
    $showExport = old('show_export_button', $settings['show_export_button'] ?? true);
    $editLock = old('enable_edit_lock', $settings['enable_edit_lock'] ?? true);
@endphp

<x-layouts.system-settings current="smart-tables">
    <div class="space-y-6" x-data="{ currentType: '{{ $currentPagination }}', isSubmitting: false }">
        <form method="POST" action="/{{ $adminDir }}/settings/smart-tables" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Pagination Type Card --}}
            <x-ui.card>
                <x-ui.card-head
                    icon="more-horizontal-square-02"
                    title="{{ __('settings.pagination_type') }}"
                    description="{{ __('settings.pagination_type_desc') }}" />
                <x-ui.card-content class="space-y-4">
                    <input type="hidden" name="pagination_type" :value="currentType" x-model="currentType" />
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        {{-- Option: Simple --}}
                        <button
                            type="button"
                            @click="currentType = 'simple'"
                            class="group relative flex flex-col justify-between gap-3 rounded-xl border p-4 text-left transition-all cursor-pointer"
                            :class="currentType === 'simple' ? 'border-primary bg-primary/5 ring-1 ring-primary shadow-xs' : 'border-border/80 bg-card hover:border-border hover:bg-muted/30'"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="text-sm font-semibold text-foreground">
                                    {{ __('settings.pagination_simple') }}
                                </span>
                                <div
                                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full transition-colors"
                                    :class="currentType === 'simple' ? 'bg-primary text-primary-foreground' : 'border border-muted-foreground/30'"
                                >
                                    <template x-if="currentType === 'simple'">
                                        <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                    </template>
                                </div>
                            </div>

                            {{-- Visual Mockup --}}
                            <div class="flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-border/70 bg-muted/40 px-3 transition-colors dark:bg-muted/20">
                                <span class="flex items-center gap-0.5 rounded-md border border-border/80 bg-background/90 px-2 py-1 text-[11px] font-medium text-muted-foreground shadow-2xs">
                                    <x-hugeicons-arrow-left-01 class="h-3 w-3" />
                                    {{ __('common.previous') }}
                                </span>
                                <span class="px-1 text-[11px] font-semibold text-foreground">
                                    1 / 10
                                </span>
                                <span class="flex items-center gap-0.5 rounded-md border border-border/80 bg-background/90 px-2 py-1 text-[11px] font-medium text-muted-foreground shadow-2xs">
                                    {{ __('common.next') }}
                                    <x-hugeicons-arrow-right-01 class="h-3 w-3" />
                                </span>
                            </div>
                        </button>

                        {{-- Option: Numbers --}}
                        <button
                            type="button"
                            @click="currentType = 'numbers'"
                            class="group relative flex flex-col justify-between gap-3 rounded-xl border p-4 text-left transition-all cursor-pointer"
                            :class="currentType === 'numbers' ? 'border-primary bg-primary/5 ring-1 ring-primary shadow-xs' : 'border-border/80 bg-card hover:border-border hover:bg-muted/30'"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="text-sm font-semibold text-foreground">
                                    {{ __('settings.pagination_numbers') }}
                                </span>
                                <div
                                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full transition-colors"
                                    :class="currentType === 'numbers' ? 'bg-primary text-primary-foreground' : 'border border-muted-foreground/30'"
                                >
                                    <template x-if="currentType === 'numbers'">
                                        <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                    </template>
                                </div>
                            </div>

                            {{-- Visual Mockup --}}
                            <div class="flex h-12 w-full items-center justify-center gap-1 rounded-lg border border-border/70 bg-muted/40 px-2 transition-colors dark:bg-muted/20">
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-[10px] text-muted-foreground shadow-2xs">
                                    <x-hugeicons-arrow-left-01 class="h-3 w-3" />
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary text-[10px] font-bold text-primary-foreground shadow-xs">
                                    1
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-[10px] font-medium text-foreground shadow-2xs">
                                    2
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-[10px] font-medium text-foreground shadow-2xs">
                                    3
                                </span>
                                <span class="px-0.5 text-[10px] text-muted-foreground">
                                    …
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-[10px] font-medium text-foreground shadow-2xs">
                                    10
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-[10px] text-muted-foreground shadow-2xs">
                                    <x-hugeicons-arrow-right-01 class="h-3 w-3" />
                                </span>
                            </div>
                        </button>

                        {{-- Option: Compact --}}
                        <button
                            type="button"
                            @click="currentType = 'compact'"
                            class="group relative flex flex-col justify-between gap-3 rounded-xl border p-4 text-left transition-all cursor-pointer"
                            :class="currentType === 'compact' ? 'border-primary bg-primary/5 ring-1 ring-primary shadow-xs' : 'border-border/80 bg-card hover:border-border hover:bg-muted/30'"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="text-sm font-semibold text-foreground">
                                    {{ __('settings.pagination_compact') }}
                                </span>
                                <div
                                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full transition-colors"
                                    :class="currentType === 'compact' ? 'bg-primary text-primary-foreground' : 'border border-muted-foreground/30'"
                                >
                                    <template x-if="currentType === 'compact'">
                                        <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                    </template>
                                </div>
                            </div>

                            {{-- Visual Mockup --}}
                            <div class="flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-border/70 bg-muted/40 px-3 transition-colors dark:bg-muted/20">
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-muted-foreground shadow-2xs">
                                    <x-hugeicons-arrow-left-01 class="h-3 w-3" />
                                </span>
                                <span class="px-2 text-[11px] font-semibold text-foreground">
                                    1 / 10
                                </span>
                                <span class="flex h-6 w-6 items-center justify-center rounded-md border border-border/80 bg-background/90 text-muted-foreground shadow-2xs">
                                    <x-hugeicons-arrow-right-01 class="h-3 w-3" />
                                </span>
                            </div>
                        </button>
                    </div>
                    @error('pagination_type')
                        <p class="text-sm text-destructive">{{ $message }}</p>
                    @enderror
                </x-ui.card-content>
            </x-ui.card>

            {{-- 2. Features Card: Column Visibility & Export Button & Edit Lock --}}
            <x-ui.card>
                <x-ui.card-head
                    icon="dashboard-square-01"
                    title="{{ __('settings.smart_tables_features') }}"
                    description="{{ __('settings.smart_tables_features_desc') }}" />
                <x-ui.card-content>
                    <div class="divide-y divide-border rounded-xl border border-border/80 bg-card/50 overflow-hidden">
                        {{-- Option 1: Show Column Visibility --}}
                        <div class="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-muted/20">
                            <div class="flex items-start gap-3.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted/70 text-foreground">
                                    <x-hugeicons-layout-3-column class="h-5 w-5" />
                                </div>
                                <div class="space-y-0.5">
                                    <x-ui.label
                                        for="show_column_visibility"
                                        class="text-sm font-semibold text-foreground cursor-pointer"
                                    >
                                        {{ __('settings.show_column_visibility') }}
                                    </x-ui.label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.show_column_visibility_desc') }}
                                    </p>
                                </div>
                            </div>
                            <x-ui.switch
                                id="show_column_visibility"
                                name="show_column_visibility"
                                value="1"
                                :checked="!empty($showColVis)" />
                        </div>

                        {{-- Option 2: Show Export Button --}}
                        <div class="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-muted/20">
                            <div class="flex items-start gap-3.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted/70 text-foreground">
                                    <x-hugeicons-download-01 class="h-5 w-5" />
                                </div>
                                <div class="space-y-0.5">
                                    <x-ui.label
                                        for="show_export_button"
                                        class="text-sm font-semibold text-foreground cursor-pointer"
                                    >
                                        {{ __('settings.show_export_button') }}
                                    </x-ui.label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.show_export_button_desc') }}
                                    </p>
                                </div>
                            </div>
                            <x-ui.switch
                                id="show_export_button"
                                name="show_export_button"
                                value="1"
                                :checked="!empty($showExport)" />
                        </div>

                        {{-- Option 3: Enable Edit Lock --}}
                        <div class="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-muted/20">
                            <div class="flex items-start gap-3.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted/70 text-foreground">
                                    <x-hugeicons-square-lock-02 class="h-5 w-5" />
                                </div>
                                <div class="space-y-0.5">
                                    <x-ui.label
                                        for="enable_edit_lock"
                                        class="text-sm font-semibold text-foreground cursor-pointer"
                                    >
                                        {{ __('settings.enable_edit_lock') }}
                                    </x-ui.label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.enable_edit_lock_desc') }}
                                    </p>
                                </div>
                            </div>
                            <x-ui.switch
                                id="enable_edit_lock"
                                name="enable_edit_lock"
                                value="1"
                                :checked="!empty($editLock)" />
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Submit Button with Loading Action --}}
            <div class="flex items-center justify-start pt-1">
                <x-ui.button
                    type="submit"
                    class="min-w-36"
                    ::loading="isSubmitting"
                    loading-text="{{ __('settings.saving') }}"
                >
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
