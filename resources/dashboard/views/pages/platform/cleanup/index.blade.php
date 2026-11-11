@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $cachedCount = collect($items)->filter(fn($item) => !empty($item['is_cached']))->count();
    $totalCacheable = collect($items)->filter(fn($item) => isset($item['is_cached']))->count();

    $colorClasses = [
        'blue' => 'bg-blue-50/90 text-blue-600 border-blue-200/80 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900/50',
        'amber' => 'bg-amber-50/90 text-amber-600 border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900/50',
        'cyan' => 'bg-cyan-50/90 text-cyan-600 border-cyan-200/80 dark:bg-cyan-950/40 dark:text-cyan-400 dark:border-cyan-900/50',
        'emerald' => 'bg-emerald-50/90 text-emerald-600 border-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/50',
        'rose' => 'bg-rose-50/90 text-rose-600 border-rose-200/80 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900/50',
        'purple' => 'bg-purple-50/90 text-purple-600 border-purple-200/80 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-900/50',
    ];
@endphp

<x-layouts.app
    :title="__('platform.cleanup.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => '/' . $adminDir . '/platform'],
        ['title' => __('platform.cleanup.title'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            showClearAllModal: false,
            loadingKey: null,
            isClearingAll: false,
        }"
        class="container py-6 px-4 mx-auto space-y-6"
    >
        {{-- Header Section --}}
        <x-page-header
            :back-href="'/' . $adminDir . '/platform'"
            :title="__('platform.cleanup.title')"
            :description="__('platform.cleanup.description')"
        >
            <x-slot:actions>
                <x-ui.button
                    type="button"
                    @click.stop="showClearAllModal = true"
                    ::disabled="isClearingAll || loadingKey !== null"
                   
                >
                    <x-hugeicons-sparkles class="h-4 w-4 mr-2" />
                    <span>{{ __('platform.cleanup.clear_all') }}</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        {{-- Summary Metric Cards (3 Cards) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            {{-- Card 1: Total Size --}}
            <div class="rounded-2xl border bg-card p-4.5 text-card-foreground shadow-2xs flex items-center gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                    <x-hugeicons-database-01 class="h-5 w-5" />
                </div>
                <div class="space-y-0.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                        {{ __('platform.cleanup.total_cache') }}
                    </p>
                    <p class="text-xl font-bold text-foreground tracking-tight">
                        {{ $totalSize ?? '0 B' }}
                    </p>
                </div>
            </div>

            {{-- Card 2: Optimized Engines --}}
            <div class="rounded-2xl border bg-card p-4.5 text-card-foreground shadow-2xs flex items-center gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <x-hugeicons-database-01 class="h-5 w-5" />
                </div>
                <div class="space-y-0.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                        {{ __('platform.cleanup.stats_cached') }}
                    </p>
                    <p class="text-xl font-bold text-foreground tracking-tight">
                        {{ $cachedCount }} / {{ $totalCacheable }}
                    </p>
                </div>
            </div>

            {{-- Card 3: Last Cleaned --}}
            <div class="rounded-2xl border bg-card p-4.5 text-card-foreground shadow-2xs flex items-center gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                    <x-hugeicons-clock-01 class="h-5 w-5" />
                </div>
                <div class="space-y-0.5">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">
                        {{ __('platform.cleanup.last_cleaned') }}
                    </p>
                    <p class="text-sm font-semibold text-foreground truncate">
                        {{ $lastCleanup ?: ($lastCleanupAt ?: __('platform.cleanup.never')) }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Main Table Card --}}
        <x-ui.card class="rounded-2xl border bg-card text-card-foreground shadow-xs overflow-hidden py-0">
            <x-ui.card-content class="p-0 sm:p-0">
                {{-- Table Column Headers (Desktop) --}}
                <div class="hidden md:grid md:grid-cols-12 gap-6 px-6 py-4 bg-muted/20 border-b text-[11px] font-bold uppercase tracking-wider text-muted-foreground/90">
                    <div class="col-span-1">{{ __('platform.cleanup.type') }}</div>
                    <div class="col-span-9">{{ __('platform.cleanup.description_col') }}</div>
                    <div class="col-span-2 text-right">{{ __('platform.cleanup.action') }}</div>
                </div>

                {{-- List Items --}}
                <div class="divide-y divide-border/60">
                    @foreach($items as $item)
                        @php
                            $color = $item['color'] ?? 'blue';
                            $style = $colorClasses[$color] ?? $colorClasses['blue'];
                            $rawIcon = $item['icon'] ?? 'database-01';
                            $iconName = \App\Services\IconService::toHugeIcon($rawIcon);
                            if (in_array(strtolower($rawIcon), ['filecodeicon', 'codeicon', 'file-code', 'code'])) {
                                $iconName = 'file-code';
                            }
                        @endphp

                        <div class="group grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-6 items-center px-5 sm:px-6 py-4 hover:bg-muted/25 transition-all duration-200">
                            {{-- TYPE / ICON --}}
                            <div class="md:col-span-1 flex items-center gap-4">
                                <div class="flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl border {{ $style }} shadow-2xs transition-all duration-300 group-hover:scale-105 group-hover:shadow-xs">
                                    <x-dynamic-component :component="'hugeicons-' . $iconName" class="h-6 w-6 stroke-[1.8]" />
                                </div>
                                <div class="md:hidden">
                                    <h3 class="font-bold text-base text-foreground">
                                        {{ __($item['title']) }}
                                    </h3>
                                </div>
                            </div>

                            {{-- DESCRIPTION & STATUS --}}
                            <div class="md:col-span-9 space-y-1">
                                <div class="hidden md:block">
                                    <h3 class="font-bold text-base text-foreground tracking-tight">
                                        {{ __($item['title']) }}
                                    </h3>
                                </div>

                                <p class="text-sm text-muted-foreground leading-relaxed">
                                    {{ __($item['description']) }}
                                </p>

                                {{-- Badges / Indicators --}}
                                <div class="flex flex-wrap items-center gap-2.5 pt-0.5">
                                    @if(isset($item['size']))
                                        <x-ui.badge variant="info">
                                            {{ __('platform.cleanup.current_size') }}: {{ $item['size'] }}
                                            @if(!empty($item['count']))
                                                <span class="opacity-75">
                                                    ({{ $item['count'] }})
                                                </span>
                                            @endif
                                        </x-ui.badge>
                                    @endif

                                    @if(isset($item['is_cached']))
                                        <x-ui.badge :variant="$item['is_cached'] ? 'success' : 'neutral'">
                                            {{ $item['is_cached'] ? (__('platform.cleanup.cached')) : (__('platform.cleanup.not_cached')) }}
                                        </x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            {{-- ACTION BUTTON --}}
                            <div class="md:col-span-2 flex justify-start md:justify-end">
                                <form method="POST" action="{{ route('cleanup.clear') }}" x-data="{ isSubmitting: false }" @submit="isSubmitting = true; loadingKey = '{{ $item['key'] }}'" class="w-full md:w-auto">
                                    @csrf
                                    <input type="hidden" name="type" value="{{ $item['key'] }}">
                                    <x-ui.button
                                        variant="outline"
                                        type="submit"
                                        ::loading="isSubmitting"
                                        loading-text="{{ __('platform.cleanup.clearing') }}"
                                        class="w-full md:w-auto hover:bg-destructive/10 hover:text-destructive hover:border-destructive/30"
                                    >
                                        <x-hugeicons-delete-02 class="h-4 w-4 text-muted-foreground group-hover:text-destructive transition-colors mr-2" />
                                        <span>{{ __('platform.cleanup.clear_btn') }}</span>
                                    </x-ui.button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card-content>
        </x-ui.card>

        {{-- Clear All Confirmation Modal --}}
        <template x-teleport="body">
            <div
                x-show="showClearAllModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div
                    x-show="showClearAllModal"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="showClearAllModal = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="showClearAllModal"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.stop
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                                <x-hugeicons-delete-02 class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-base font-semibold text-foreground">
                                    {{ __('platform.cleanup.dialog_title') }}
                                </h4>
                                <p class="text-xs text-muted-foreground leading-relaxed">
                                    {{ __('platform.cleanup.dialog_description') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                        <x-ui.button variant="outline" @click="showClearAllModal = false">
                            {{ __('platform.cleanup.dialog_cancel') }}
                        </x-ui.button>
                        <form method="POST" action="{{ route('cleanup.clear-all') }}" x-data="{ isSubmitting: false }" @submit="isSubmitting = true">
                            @csrf
                            <x-ui.button
                                variant="destructive"
                                type="submit"
                                ::loading="isSubmitting"
                                loading-text="{{ __('platform.cleanup.clearing') }}"
                            >
                                <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                                <span>{{ __('platform.cleanup.dialog_confirm') }}</span>
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
