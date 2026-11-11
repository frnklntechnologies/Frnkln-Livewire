@props([
    'settings' => [],
    'stats' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $breadcrumbs = [
        ['title' => __('common.sidebar.settings'), 'href' => url("/{$adminDir}/settings")],
        ['title' => __('blueprints::blueprints.settings.title'), 'href' => '#'],
    ];

    $enableCaching = (bool) old('enable_caching', $settings['enable_caching'] ?? false);
    $cacheTtl = (int) old('cache_ttl', $settings['cache_ttl'] ?? 3600);
    $autoClearCache = (bool) old('auto_clear_cache', $settings['auto_clear_cache'] ?? true);
    $hideEmptyBlueprints = (bool) old('hide_empty_blueprints', $settings['hide_empty_blueprints'] ?? true);
    $showRequiredIndicators = (bool) old('show_required_indicators', $settings['show_required_indicators'] ?? true);
    $defaultPlacement = old('default_placement', $settings['default_placement'] ?? 'main');

    $totalBlueprints = (int) ($stats['total_blueprints'] ?? 0);
    $totalFields = (int) ($stats['total_fields'] ?? 0);
    $activeBlueprints = (int) ($stats['active_blueprints'] ?? 0);
    $draftBlueprints = (int) ($stats['draft_blueprints'] ?? 0);
    $isCached = (bool) ($stats['is_cached'] ?? false);
    $cacheDriver = (string) ($stats['cache_driver'] ?? 'file');
@endphp

<x-layouts.system-settings
    :breadcrumbs="$breadcrumbs"
    :title="__('blueprints::blueprints.settings.title')"
    :description="__('blueprints::blueprints.settings.description')"
>


    <div
        class="space-y-6"
        x-data="{
            enableCaching: {{ $enableCaching ? 'true' : 'false' }},
            cacheTtl: {{ $cacheTtl }},
            autoClearCache: {{ $autoClearCache ? 'true' : 'false' }},
            hideEmptyBlueprints: {{ $hideEmptyBlueprints ? 'true' : 'false' }},
            showRequiredIndicators: {{ $showRequiredIndicators ? 'true' : 'false' }},
            defaultPlacement: '{{ $defaultPlacement }}',
            setTtl(val) {
                this.cacheTtl = val;
            },
            formatTtl(seconds) {
                if (seconds < 60) return seconds + 's';
                if (seconds < 3600) return Math.round(seconds / 60) + ' min';
                if (seconds < 86400) {
                    let h = (seconds / 3600).toFixed(seconds % 3600 === 0 ? 0 : 1);
                    return h + 'h (' + seconds + 's)';
                }
                let d = (seconds / 86400).toFixed(seconds % 86400 === 0 ? 0 : 1);
                return d + ' dias (' + seconds + 's)';
            }
        }"
    >
        <form method="POST" action="{{ url("/{$adminDir}/settings/blueprints") }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Card 1: Cache & Performance --}}
            <x-ui.card>
                <x-card-head
                    icon="flash"
                    :title="__('blueprints::blueprints.settings.cache_section')"
                    :description="__('blueprints::blueprints.settings.cache_section_description')" />

                <x-ui.card-content class="space-y-4">
                    {{-- Enable Caching Switch --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <label for="enable_caching" class="text-sm font-semibold cursor-pointer text-foreground">
                                    {{ __('blueprints::blueprints.settings.enable_caching') }}
                                </label>
                                <x-ui.badge variant="neutral" x-bind:data-variant="enableCaching ? 'success' : 'neutral'" x-text="enableCaching ? '{{ __('blueprints::blueprints.settings.cache_active') }}' : '{{ __('blueprints::blueprints.settings.cache_disabled') }}'"></x-ui.badge>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.enable_caching_help') }}
                            </p>
                        </div>
                        <x-ui.switch id="enable_caching" name="enable_caching" x-model="enableCaching" />
                    </div>

                    {{-- Cache TTL & Presets --}}
                    <div
                        class="space-y-3.5 p-3.5 rounded-xl border bg-card/60 transition-opacity"
                        :class="!enableCaching && 'opacity-60 pointer-events-none'"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <x-hugeicons-clock-01 class="h-4 w-4 text-primary opacity-80" />
                                <label for="cache_ttl" class="text-sm font-medium text-foreground">
                                    {{ __('blueprints::blueprints.settings.cache_ttl') }}
                                </label>
                            </div>
                            <x-ui.badge variant="primary" class="font-mono" x-text="formatTtl(Number(cacheTtl))">
                                {{ $cacheTtl }}s
                            </x-ui.badge>
                        </div>

                        <div class="space-y-2">
                            <x-ui.input
                                id="cache_ttl"
                                name="cache_ttl"
                                type="number"
                                min="60"
                                max="604800"
                                step="60"
                                x-model="cacheTtl"
                                class="font-mono text-sm w-full" />
                            @error('cache_ttl')
                                <p class="text-xs text-destructive">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Quick TTL Presets --}}
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <span class="text-[11px] text-muted-foreground mr-1">
                                {{ __('blueprints::blueprints.settings.presets_label') }}
                            </span>
                            <button
                                type="button"
                                @click="setTtl(900)"
                                :class="Number(cacheTtl) === 900 ? 'bg-primary text-primary-foreground border-primary shadow-xs' : 'bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground'"
                                class="text-[11px] font-medium px-2.5 py-0.5 rounded-md border transition-all cursor-pointer"
                            >
                                15m
                            </button>
                            <button
                                type="button"
                                @click="setTtl(3600)"
                                :class="Number(cacheTtl) === 3600 ? 'bg-primary text-primary-foreground border-primary shadow-xs' : 'bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground'"
                                class="text-[11px] font-medium px-2.5 py-0.5 rounded-md border transition-all cursor-pointer"
                            >
                                1h
                            </button>
                            <button
                                type="button"
                                @click="setTtl(21600)"
                                :class="Number(cacheTtl) === 21600 ? 'bg-primary text-primary-foreground border-primary shadow-xs' : 'bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground'"
                                class="text-[11px] font-medium px-2.5 py-0.5 rounded-md border transition-all cursor-pointer"
                            >
                                6h
                            </button>
                            <button
                                type="button"
                                @click="setTtl(86400)"
                                :class="Number(cacheTtl) === 86400 ? 'bg-primary text-primary-foreground border-primary shadow-xs' : 'bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground'"
                                class="text-[11px] font-medium px-2.5 py-0.5 rounded-md border transition-all cursor-pointer"
                            >
                                24h
                            </button>
                        </div>
                    </div>

                    {{-- Auto Clear Cache Switch --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <label for="auto_clear_cache" class="text-sm font-medium cursor-pointer text-foreground">
                                    {{ __('blueprints::blueprints.settings.auto_clear_cache') }}
                                </label>
                                <x-ui.badge variant="neutral">
                                    {{ __('blueprints::blueprints.settings.recommended') }}
                                </x-ui.badge>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.auto_clear_cache_help') }}
                            </p>
                        </div>
                        <x-ui.switch id="auto_clear_cache" name="auto_clear_cache" x-model="autoClearCache" />
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 2: Form Behavior & Display --}}
            <x-ui.card>
                <x-card-head
                    icon="sliders-horizontal"
                    :title="__('blueprints::blueprints.settings.behavior_section')"
                    :description="__('blueprints::blueprints.settings.behavior_section_description')" />

                <x-ui.card-content class="space-y-4">
                    {{-- Hide Empty Blueprints --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="hide_empty_blueprints" class="text-sm font-medium cursor-pointer text-foreground">
                                {{ __('blueprints::blueprints.settings.hide_empty') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.hide_empty_help') }}
                            </p>
                        </div>
                        <x-ui.switch id="hide_empty_blueprints" name="hide_empty_blueprints" x-model="hideEmptyBlueprints" />
                    </div>

                    {{-- Show Required Indicators --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="show_required_indicators" class="text-sm font-medium cursor-pointer text-foreground">
                                {{ __('blueprints::blueprints.settings.show_required_indicators') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.show_required_indicators_help') }}
                            </p>
                        </div>
                        <x-ui.switch id="show_required_indicators" name="show_required_indicators" x-model="showRequiredIndicators" />
                    </div>

                    {{-- Default Placement Selection --}}
                    <div class="space-y-3">
                        <div>
                            <label class="text-sm font-medium text-foreground">
                                {{ __('blueprints::blueprints.settings.default_placement') }}
                            </label>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                {{ __('blueprints::blueprints.settings.default_placement_help') }}
                            </p>
                        </div>

                        <input type="hidden" name="default_placement" :value="defaultPlacement">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div
                                @click="defaultPlacement = 'main'"
                                class="relative flex flex-col p-4 rounded-xl border transition-all cursor-pointer hover:bg-accent/40"
                                :class="defaultPlacement === 'main' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 shadow-xs' : 'bg-card border-border/70 opacity-80 hover:opacity-100'"
                            >
                                <span x-show="defaultPlacement === 'main'" class="absolute top-3 right-3 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                    <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                </span>
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg mb-2.5 transition-transform"
                                    :class="defaultPlacement === 'main' ? 'bg-primary/10 text-primary scale-105' : 'bg-muted text-muted-foreground'"
                                >
                                    <x-hugeicons-align-left class="h-4.5 w-4.5" />
                                </div>
                                <span class="text-sm font-semibold text-foreground">
                                    {{ __('blueprints::blueprints.settings.placement_main') }}
                                </span>
                                <span class="text-xs text-muted-foreground mt-1 leading-snug">
                                    {{ __('blueprints::views.settings.main_area_description') }}
                                </span>
                            </div>

                            <div
                                @click="defaultPlacement = 'sidebar'"
                                class="relative flex flex-col p-4 rounded-xl border transition-all cursor-pointer hover:bg-accent/40"
                                :class="defaultPlacement === 'sidebar' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 shadow-xs' : 'bg-card border-border/70 opacity-80 hover:opacity-100'"
                            >
                                <span x-show="defaultPlacement === 'sidebar'" class="absolute top-3 right-3 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                    <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                </span>
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg mb-2.5 transition-transform"
                                    :class="defaultPlacement === 'sidebar' ? 'bg-primary/10 text-primary scale-105' : 'bg-muted text-muted-foreground'"
                                >
                                    <x-hugeicons-sidebar-left class="h-4.5 w-4.5" />
                                </div>
                                <span class="text-sm font-semibold text-foreground">
                                    {{ __('blueprints::blueprints.settings.placement_sidebar') }}
                                </span>
                                <span class="text-xs text-muted-foreground mt-1 leading-snug">
                                    {{ __('blueprints::views.settings.sidebar_area_description') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 3: Status, Overview & Cache Purge --}}
            <x-ui.card>
                <x-card-head
                    icon="layers-01"
                    :title="__('blueprints::blueprints.settings.stats_title')"
                    :description="__('blueprints::views.settings.stats_description')" />

                <x-ui.card-content class="space-y-4">
                    {{-- Metrics Grid --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="p-3 rounded-xl border bg-muted/20 space-y-1">
                            <span class="text-[11px] font-medium text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.total_blueprints') }}
                            </span>
                            <div class="text-xl font-bold text-foreground">{{ $totalBlueprints }}</div>
                        </div>

                        <div class="p-3 rounded-xl border bg-muted/20 space-y-1">
                            <span class="text-[11px] font-medium text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.total_fields') }}
                            </span>
                            <div class="text-xl font-bold text-foreground">{{ $totalFields }}</div>
                        </div>

                        <div class="p-3 rounded-xl border bg-muted/20 space-y-1">
                            <span class="text-[11px] font-medium text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.active_blueprints') }}
                            </span>
                            <div class="text-xl font-bold text-emerald-500">{{ $activeBlueprints }}</div>
                        </div>

                        <div class="p-3 rounded-xl border bg-muted/20 space-y-1">
                            <span class="text-[11px] font-medium text-muted-foreground">
                                {{ __('blueprints::blueprints.settings.draft_blueprints') }}
                            </span>
                            <div class="text-xl font-bold text-amber-500">{{ $draftBlueprints }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="rounded-xl bg-card border p-3.5 space-y-2 text-xs flex flex-col justify-center">
                            <div class="flex items-center justify-between text-muted-foreground">
                                <div class="flex items-center gap-1.5">
                                    <x-hugeicons-database-01 class="h-3.5 w-3.5" />
                                    <span>{{ __('blueprints::blueprints.settings.cache_driver_label') }}</span>
                                </div>
                                <x-ui.badge variant="neutral" class="font-mono">
                                    {{ $cacheDriver }}
                                </x-ui.badge>
                            </div>
                            <div class="flex items-center justify-between text-muted-foreground">
                                <span>{{ __('blueprints::views.settings.definition_status') }}</span>
                                <span class="font-semibold {{ $isCached ? 'text-emerald-500' : 'text-amber-500' }}">
                                    {{ $isCached ? 'Cache Armazenado' : 'Sem Cache em Memória' }}
                                </span>
                            </div>
                        </div>

                        <div class="rounded-xl bg-card border p-3.5 flex items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <span class="text-xs font-semibold text-foreground block">
                                    {{ __('blueprints::blueprints.settings.purge_cache_title') }}
                                </span>
                                <span class="text-[11px] text-muted-foreground block">
                                    {{ __('blueprints::views.settings.clear_cache_description') }}
                                </span>
                            </div>
                            <x-ui.button
                                type="submit"
                                form="form-clear-cache"
                                variant="outline"
                                size="sm"
                                class="shrink-0"
                            >
                                <x-hugeicons-delete-02 class="h-3.5 w-3.5 mr-1.5 text-muted-foreground" />
                                <span>{{ __('blueprints::blueprints.settings.clear_cache_button') }}</span>
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Submit Row --}}
            <div class="flex items-center justify-start">
                <x-ui.button type="submit">
                    <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                    <span>{{ __('blueprints::blueprints.settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>

        {{-- Hidden Form for Cache Clear --}}
        <form id="form-clear-cache" data-ajax-refresh method="POST" action="{{ url("/{$adminDir}/settings/blueprints/clear-cache") }}" class="hidden">
            @csrf
        </form>
    </div>
</x-layouts.system-settings>
