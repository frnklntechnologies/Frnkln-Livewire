@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $canManage = $user && method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->hasPermissionTo('themes.manage'));
@endphp

<x-layouts.app
    :title="__('themes.title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.appearance'), 'href' => '#'],
        ['title' => __('themes.title'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            viewMode: localStorage.getItem('themes_view_mode') || 'grid',
            search: '',
            statusFilter: 'all',
            previewModalOpen: false,
            previewTheme: null,
            themeToActivate: null,
            themeToDelete: null,
            isActivating: false,
            isDeleting: false,
            impact: null,
            impactLoading: false,
            impactFailed: false,
            impactUrl: @js(route('themes.impact', ['id' => '__ID__'])),

            async openActivate(theme) {
                this.themeToActivate = theme;
                this.impact = null;
                this.impactFailed = false;
                this.impactLoading = true;

                try {
                    const result = await window.http.get(this.impactUrl.replace('__ID__', encodeURIComponent(theme.id)));
                    if (this.themeToActivate?.id === theme.id) {
                        this.impact = result;
                    }
                } catch (error) {
                    this.impactFailed = true;
                } finally {
                    this.impactLoading = false;
                }
            },

            setViewMode(mode) {
                this.viewMode = mode;
                localStorage.setItem('themes_view_mode', mode);
            },

            allThemes: @js(collect($themes)->values()),

            get visibleCount() {
                return this.allThemes.filter((theme) => this.matchesFilter(theme)).length;
            },

            matchesFilter(theme) {
                if (this.statusFilter === 'active' && !theme.active) return false;
                if (this.statusFilter === 'inactive' && theme.active) return false;
                if (!this.search.trim()) return true;
                const q = this.search.toLowerCase();
                return theme.name.toLowerCase().includes(q) ||
                       theme.id.toLowerCase().includes(q) ||
                       theme.description.toLowerCase().includes(q) ||
                       theme.author.toLowerCase().includes(q);
            }
        }"
        class="container py-6 px-4 mx-auto flex flex-col min-h-[calc(100vh-8rem)]"
    >
        {{-- Page Header --}}
        <x-page-header :title="__('themes.title')" :description="__('themes.description')" />

        @php
            $themeCollection = collect($themes);
            $themeCounts = [
                'all' => $themeCollection->count(),
                'active' => $themeCollection->filter(fn ($t) => ! empty($t['active']))->count(),
                'inactive' => $themeCollection->filter(fn ($t) => empty($t['active']))->count(),
            ];
        @endphp
        <x-catalog-toolbar
            :placeholder="__('themes.search_placeholder')"
            :tabs="[
                ['key' => 'all', 'label' => __('client.filter_all'), 'count' => $themeCounts['all']],
                ['key' => 'active', 'label' => __('client.filter_active'), 'count' => $themeCounts['active']],
                ['key' => 'inactive', 'label' => __('client.filter_inactive'), 'count' => $themeCounts['inactive']],
            ]"
        />
        {{-- Themes Grid / List --}}
        <div class="mb-6 flex-1">
            {{-- Grid View --}}
            <div x-show="viewMode === 'grid'" class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @foreach($themes as $theme)
                    @php
                        $isActive = !empty($theme['active']);
                        $hasScreenshot = !empty($theme['has_screenshot']);
                        $screenshotUrl = $theme['screenshot_url'] ?? null;
                    @endphp
                    <div x-show="matchesFilter({{ json_encode($theme) }})">
                        <x-ui.card @class([
                            'shadow-2xs overflow-hidden transition-all',
                            'ring-2 ring-primary ring-offset-2 dark:ring-offset-background' => $isActive,
                        ])>
                            {{-- Theme Screenshot / Banner --}}
                            <div class="aspect-video w-full bg-muted relative overflow-hidden group rounded-xl">
                                @if($hasScreenshot && $screenshotUrl)
                                    <img src="{{ $screenshotUrl }}" alt="{{ $theme['name'] }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105 rounded-xl" />
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-tr from-muted/80 to-muted text-muted-foreground p-4 text-center">
                                        <x-hugeicons-paint-brush-01 class="h-10 w-10 opacity-30 mb-2" />
                                        <span class="font-semibold text-foreground">{{ $theme['name'] }}</span>
                                    </div>
                                @endif

                                @if($isActive)
                                    <div class="absolute top-3 right-3">
                                        <x-ui.badge variant="primary">
                                            <x-hugeicons-tick-02 class="h-3 w-3" />
                                            <span>{{ __('themes.status.active') }}</span>
                                        </x-ui.badge>
                                    </div>
                                @endif
                            </div>

                            {{-- Theme Info Header --}}
                            <x-ui.card-header class="p-4 sm:p-4 pb-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-bold text-base text-foreground tracking-tight truncate">{{ $theme['name'] }}</h3>
                                    <span class="text-xs text-muted-foreground whitespace-nowrap">v{{ $theme['version'] }}</span>
                                </div>
                                <p class="text-xs text-muted-foreground">{{ $theme['author'] }}</p>
                            </x-ui.card-header>

                            <x-ui.card-content class="px-4 pb-4 pt-0 text-xs text-muted-foreground flex-1">
                                <p class="line-clamp-2">{{ $theme['description'] ?: __('themes.no_description') }}</p>
                            </x-ui.card-content>

                            <x-ui.card-footer class="p-3 border-t border-border/40 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1">
                                    @if($theme['has_screenshot'])
                                        <x-ui.button variant="outline" size="sm"
                                            type="button"
                                            @click="previewTheme = {{ json_encode($theme) }}; previewModalOpen = true"
                                           
                                            data-tooltip="{{ __('themes.actions.preview') }}" aria-label="{{ __('themes.actions.preview') }}">
                                            <x-hugeicons-view class="h-3.5 w-3.5" />
                                            <span>{{ __('themes.actions.preview') }}</span>
                                        </x-ui.button>
                                    @endif

                                    @if($isActive)
                                        <x-ui.button variant="outline" size="sm"
                                            href="/{{ $adminDir }}/settings/theme">
                                            <x-hugeicons-settings-01 class="h-3.5 w-3.5" />
                                            <span>{{ __('themes.actions.customize') }}</span>
                                        </x-ui.button>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1">
                                    @if($canManage && !$isActive)
                                        {{-- Delete Theme Button --}}
                                        <x-ui.button variant="outline" size="icon-sm" class="text-destructive"
                                            type="button"
                                            @click="themeToDelete = {{ json_encode($theme) }}"
                                           
                                            data-tooltip="{{ __('views.themes_index.delete_theme') }}" aria-label="{{ __('views.themes_index.delete_theme') }}">
                                            <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                        </x-ui.button>

                                        {{-- Activate Button --}}
                                        <x-ui.button
                                            size="sm"
                                            type="button"
                                            @click="openActivate({{ json_encode($theme) }})"
                                           
                                        >
                                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                                            <span>{{ __('themes.actions.activate') }}</span>
                                        </x-ui.button>
                                    @endif
                                </div>
                            </x-ui.card-footer>
                        </x-ui.card>
                    </div>
                @endforeach
            </div>

            {{-- List View --}}
            <div x-show="viewMode === 'list'" x-cloak>
                <x-ui.card>
                    <x-ui.card-content class="p-0 sm:p-0 overflow-hidden">
                        <table class="w-full caption-bottom text-sm border-collapse">
                            <thead class="[&_tr]:border-b">
                                <tr class="border-b transition-colors hover:bg-muted/50">
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('themes.table.theme') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('themes.table.version') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('themes.table.author') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('themes.table.status') }}</th>
                                    <th class="h-10 px-4 text-right align-middle font-medium text-foreground whitespace-nowrap">{{ __('common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="[&_tr:last-child]:border-0">
                                @foreach($themes as $theme)
                                    @php $isActive = !empty($theme['active']); @endphp
                                    <tr x-show="matchesFilter({{ json_encode($theme) }})" class="border-b transition-colors hover:bg-muted/50">
                                        <td class="p-4 align-middle">
                                            <div class="font-medium text-foreground">{{ $theme['name'] }}</div>
                                            <div class="text-xs text-muted-foreground line-clamp-1">{{ $theme['description'] }}</div>
                                        </td>
                                        <td class="p-4 align-middle text-muted-foreground text-xs whitespace-nowrap">v{{ $theme['version'] }}</td>
                                        <td class="p-4 align-middle text-muted-foreground text-xs whitespace-nowrap">{{ $theme['author'] }}</td>
                                        <td class="p-4 align-middle whitespace-nowrap">
                                            <x-ui.badge :variant="$isActive ? 'success' : 'neutral'">
                                                {{ $isActive ? __('themes.status.active') : __('themes.status.inactive') }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="p-4 align-middle text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($isActive)
                                                    <x-ui.button variant="outline" size="sm" href="/{{ $adminDir }}/settings/theme">
                                                        <x-hugeicons-settings-01 class="h-3.5 w-3.5" />
                                                        <span>{{ __('themes.actions.customize') }}</span>
                                                    </x-ui.button>
                                                @elseif($canManage)
                                                    <x-ui.button variant="outline" size="icon-sm" class="text-destructive"
                                                        type="button"
                                                        @click="themeToDelete = {{ json_encode($theme) }}"
                                                       
                                                        data-tooltip="{{ __('views.themes_index.delete_theme') }}" aria-label="{{ __('views.themes_index.delete_theme') }}">
                                                        <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                                    </x-ui.button>
                                                    <x-ui.button
                                                        size="sm"
                                                        type="button"
                                                        @click="openActivate({{ json_encode($theme) }})"
                                                       
                                                    >
                                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                                                        <span>{{ __('themes.actions.activate') }}</span>
                                                    </x-ui.button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        </div>

        <div x-show="visibleCount === 0" x-cloak class="py-12 text-center text-muted-foreground">
            <x-hugeicons-paint-brush-01 class="mx-auto mb-2 h-12 w-12 opacity-30" />
            <p class="text-base font-medium">{{ __('client.no_themes_found') }}</p>
        </div>

        {{-- Demo content of the active theme (presets of its theme.json) --}}
        @if(! empty($presets))
            <x-ui.card class="mt-6">
                <x-card-head icon="package" :title="__('themes.presets.title')" />
                <x-ui.card-content class="space-y-4">
                    @foreach($presets as $preset)
                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">{{ $preset['name'] }}</p>
                                @if($preset['description'])
                                    <p class="text-xs text-muted-foreground">{{ $preset['description'] }}</p>
                                @endif
                            </div>
                            @if($canImportPresets)
                                <x-ui.alert-dialog
                                    :title="__('themes.presets.confirm_title', ['name' => $preset['name']])"
                                    :description="__('themes.presets.confirm_description')"
                                    :confirm-text="__('themes.presets.import')"
                                    :cancel-text="__('common.cancel')"
                                    confirm-variant="default"
                                    :action="route('themes.presets.import', ['id' => $activeTheme, 'preset' => $preset['id']])"
                                >
                                    <x-slot:trigger>
                                        <x-ui.button type="button" variant="outline" size="sm">
                                            <x-hugeicons-download-04 class="mr-2 h-4 w-4" />
                                            {{ __('themes.presets.import') }}
                                        </x-ui.button>
                                    </x-slot:trigger>
                                </x-ui.alert-dialog>
                            @endif
                        </div>
                    @endforeach
                </x-ui.card-content>
            </x-ui.card>
        @endif

        {{-- Preview Modal Dialog --}}
        <div x-show="previewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
            <div @click.outside="previewModalOpen = false" class="w-full max-w-lg rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                <template x-if="previewTheme">
                    <div class="space-y-4">
                        <div class="space-y-1">
                            <h3 class="text-lg font-semibold leading-none tracking-tight text-foreground" x-text="previewTheme.name"></h3>
                            <p class="text-xs text-muted-foreground" x-text="`v${previewTheme.version} • ${previewTheme.author}`"></p>
                        </div>
                        <div class="aspect-video w-full rounded-lg overflow-hidden border bg-muted">
                            <img :src="previewTheme.screenshot_url" :alt="previewTheme.name" class="w-full h-full object-cover" />
                        </div>
                        <p class="text-sm text-muted-foreground" x-text="previewTheme.description"></p>
                    </div>
                </template>
                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button variant="outline" @click="previewModalOpen = false">
                        {{ __('common.close') }}
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Ativar Tema --}}
        <div x-show="themeToActivate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div
                x-show="themeToActivate"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="themeToActivate = null"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="themeToActivate"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="themeToActivate = null"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <x-hugeicons-tick-02 class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">{{ __('views.themes_index.activate_theme') }}</h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('views.themes_index.confirm_activate') }} <strong x-text="themeToActivate ? themeToActivate.name : ''"></strong>? {{ __('views.themes_index.becomes_default') }}
                            </p>
                        </div>
                    </div>

                    {{-- Theme blocks the selected theme does not ship (they stay saved but stop rendering) --}}
                    <template x-if="impactLoading">
                        <p class="flex items-center gap-2 text-xs text-muted-foreground">
                            <x-hugeicons-loading-03 class="h-3.5 w-3.5 animate-spin" />
                            <span>{{ __('themes.impact.checking') }}</span>
                        </p>
                    </template>

                    <template x-if="impactFailed">
                        <x-ui.alert variant="muted">
                            <x-hugeicons-alert-circle class="h-4 w-4" />
                            <x-ui.alert-description>{{ __('themes.impact.failed') }}</x-ui.alert-description>
                        </x-ui.alert>
                    </template>

                    <template x-if="impact && impact.blocks > 0">
                        <x-ui.alert variant="warning">
                            <x-hugeicons-alert-02 class="h-4 w-4" />
                            <x-ui.alert-title class="line-clamp-none">
                                <span x-text="@js(__('themes.impact.title')).replace(':blocks', impact.blocks).replace(':pages', impact.pages_count)"></span>
                            </x-ui.alert-title>
                            <x-ui.alert-description class="space-y-2 text-xs">
                                <p>{{ __('themes.impact.description') }}</p>
                                <ul class="max-h-40 space-y-1 overflow-y-auto">
                                    <template x-for="page in impact.pages" :key="page.url">
                                        <li class="flex items-center justify-between gap-3">
                                            <a :href="page.url" class="truncate font-medium text-foreground underline-offset-2 hover:underline" x-text="page.title"></a>
                                            <span class="shrink-0" x-text="@js(__('themes.impact.blocks_count')).replace(':count', page.blocks)"></span>
                                        </li>
                                    </template>
                                </ul>
                                <template x-if="impact.pages_count > impact.pages.length">
                                    <p x-text="@js(__('themes.impact.more_pages')).replace(':count', impact.pages_count - impact.pages.length)"></p>
                                </template>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </template>

                    {{-- Plugins the theme requires (theme.json required_plugins) --}}
                    <template x-if="impact && (impact.plugins_missing || []).length">
                        <x-ui.alert variant="destructive">
                            <x-hugeicons-plug-01 class="h-4 w-4" />
                            <x-ui.alert-title>{{ __('themes.required_plugins') }}</x-ui.alert-title>
                            <x-ui.alert-description class="text-xs">
                                <p x-text="@js(__('themes.required_plugins_missing')).replace(':plugins', impact.plugins_missing.join(', '))"></p>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </template>
                    <template x-if="impact && (impact.plugins_to_enable || []).length">
                        <x-ui.alert variant="info">
                            <x-hugeicons-plug-01 class="h-4 w-4" />
                            <x-ui.alert-title>{{ __('themes.required_plugins') }}</x-ui.alert-title>
                            <x-ui.alert-description class="text-xs">
                                <p x-text="@js(__('themes.required_plugins_enable')).replace(':plugins', impact.plugins_to_enable.join(', '))"></p>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button variant="outline" type="button" @click="themeToActivate = null">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="'/{{ $adminDir }}/themes/' + (themeToActivate ? themeToActivate.id : '') + '/activate'" @submit="isActivating = true">
                        @csrf
                        <x-ui.button
                            type="submit"
                            ::loading="isActivating"
                            loading-text="{{ __('themes.activating') }}"
                        >
                            <x-hugeicons-tick-02 class="h-4 w-4 mr-2" />
                            <span>{{ __('views.themes_index.confirm_activation') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Excluir Tema --}}
        <div x-show="themeToDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div
                x-show="themeToDelete"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="themeToDelete = null"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="themeToDelete"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="themeToDelete = null"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                            <x-hugeicons-delete-02 class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">{{ __('views.themes_index.delete_theme_title') }}</h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('views.themes_index.confirm_delete') }} <strong x-text="themeToDelete ? themeToDelete.name : ''"></strong>? {{ __('views.themes_index.cannot_undo') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button variant="outline" type="button" @click="themeToDelete = null">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="'/{{ $adminDir }}/themes/' + (themeToDelete ? themeToDelete.id : '')" @submit="isDeleting = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button
                            variant="destructive"
                            type="submit"
                            ::loading="isDeleting"
                            loading-text="{{ __('themes.deleting') }}"
                        >
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span>{{ __('themes.dialogs.delete.confirm') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>