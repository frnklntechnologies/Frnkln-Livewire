@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $canManage = $user && method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->hasPermissionTo('plugins.manage'));
    $currentStatus = $filters['status'] ?? 'all';
    $search = $filters['search'] ?? '';

    $pluginItems = $plugins instanceof \Illuminate\Pagination\AbstractPaginator
        ? $plugins->items()
        : (is_array($plugins) && isset($plugins['data']) ? $plugins['data'] : (is_array($plugins) ? $plugins : []));
@endphp

<x-layouts.app
    :title="__('plugins.title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.plugins'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            viewMode: localStorage.getItem('plugins_view_mode') || 'grid',
            search: '{{ $search }}',
            statusFilter: '{{ $currentStatus }}',
            toggleModalOpen: false,
            toggleTarget: { id: '', enable: true, title: '', description: '' },
            isToggling: false,

            setViewMode(mode) {
                this.viewMode = mode;
                localStorage.setItem('plugins_view_mode', mode);
            },

            confirmToggle(target) {
                this.toggleTarget = target;
                this.isToggling = false;
                this.toggleModalOpen = true;
            }
        }"
        class="container py-6 px-4 mx-auto flex flex-col min-h-[calc(100vh-8rem)]"
    >
        {{-- Page Header --}}
        <x-page-header :title="__('plugins.title')" :description="__('plugins.description')" />

        <x-catalog-toolbar
            :active="$currentStatus"
            :placeholder="__('plugins.search_placeholder')"
            :search-value="$search"
            :search-action="url()->current()"
            :hidden-fields="['status' => $currentStatus]"
            :tabs="[
                ['key' => 'all', 'label' => __('client.filter_all'), 'count' => $counts['all'] ?? 0, 'href' => request()->fullUrlWithQuery(['status' => 'all', 'page' => 1])],
                ['key' => 'active', 'label' => __('client.filter_active'), 'count' => $counts['active'] ?? 0, 'href' => request()->fullUrlWithQuery(['status' => 'active', 'page' => 1])],
                ['key' => 'inactive', 'label' => __('client.filter_inactive'), 'count' => $counts['inactive'] ?? 0, 'href' => request()->fullUrlWithQuery(['status' => 'inactive', 'page' => 1])],
            ]"
        />
        {{-- Plugins List / Grid --}}
        <div class="mb-6 flex-1">
            {{-- Grid View --}}
            <div x-show="viewMode === 'grid'" class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @forelse($pluginItems as $plugin)
                    @php
                        if (!is_array($plugin)) { continue; }
                        $manifest = $plugin['manifest'] ?? [];
                        $pluginId = $manifest['id'] ?? ($plugin['id'] ?? '');
                        $name = $manifest['name'] ?? ucfirst($pluginId);
                        $enabled = !empty($plugin['enabled']);
                        $settingsUrl = $plugin['settings_url'] ?? null;
                        $iconName = $manifest['icon'] ?? 'block-game';
                    @endphp
                    <x-ui.card class="shadow-2xs">
                        <x-ui.card-header class="p-0 sm:p-0">
                            <div class="pt-2 sm:pt-2 px-3 sm:px-3">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base sm:text-lg font-bold text-foreground tracking-tight truncate flex-1" title="{{ $name }}">
                                        {{ $name }}
                                    </h3>
                                    <span
                                        class="inline-flex items-center justify-center p-1 rounded-md {{ $enabled ? 'bg-emerald-500/10 border border-emerald-500/20' : 'bg-destructive/10 border border-destructive/20' }}"
                                        title="{{ $enabled ? __('plugins.status.activated') : __('plugins.status.deactivated') }}"
                                    >
                                        <span class="relative flex size-2">
                                            @if($enabled)
                                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75 bg-emerald-400"></span>
                                            @endif
                                            <span class="relative inline-flex size-2 rounded-full {{ $enabled ? 'bg-emerald-500' : 'bg-destructive' }}"></span>
                                        </span>
                                    </span>
                                </div>
                                <p class="text-xs text-muted-foreground truncate">
                                    v{{ $manifest['version'] ?? '1.0.0' }} • {{ $manifest['author'] ?? __('plugins.author_unknown') }}
                                </p>
                            </div>
                        </x-ui.card-header>

                        <x-ui.card-content class="p-1 sm:p-1 text-xs sm:text-sm text-muted-foreground flex-1 flex flex-col">
                            <div class="aspect-video w-full rounded-xl overflow-hidden border border-border/60 bg-gradient-to-tr from-neutral-100 to-neutral-50 dark:from-neutral-900 dark:to-neutral-800 flex items-center justify-center relative shadow-2xs">
                                <div class="flex items-center justify-center gap-2.5 text-foreground font-semibold text-lg pointer-events-none select-none px-4 text-center">
                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="h-6 w-6 shrink-0 stroke-[1.75]" />
                                    <span class="truncate">{{ $name }}</span>
                                </div>
                            </div>
                            <p class="p-3 sm:p-3 text-xs line-clamp-3 flex-1">
                                {{ $manifest['description'] ?? __('plugins.no_description') }}
                            </p>
                        </x-ui.card-content>

                        <x-ui.card-footer class="p-2 sm:p-2 border-t border-border/40 flex items-center justify-between gap-1">
                            <div class="flex items-center gap-1">
                                @if($settingsUrl)
                                    <x-ui.button variant="outline" size="sm"
                                        href="{{ $settingsUrl }}"
                                       
                                        data-tooltip="{{ __('plugins.actions.settings') }}" aria-label="{{ __('plugins.actions.settings') }}">
                                        <x-hugeicons-settings-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('plugins.actions.settings') }}</span>
                                    </x-ui.button>
                                @endif
                            </div>

                            @if($canManage)
                                @php
                                    $toggleTarget = [
                                        'id' => $pluginId,
                                        'enable' => ! $enabled,
                                        'title' => __($enabled ? 'plugins.dialogs.deactivate.title' : 'plugins.dialogs.activate.title'),
                                        'description' => __($enabled ? 'plugins.dialogs.deactivate.description' : 'plugins.dialogs.activate.description', ['name' => $name]),
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    @click="confirmToggle({{ \Illuminate\Support\Js::from($toggleTarget) }})"
                                    @class([
                                        'inline-flex items-center justify-center h-8 px-2.5 text-xs font-medium rounded-md transition-colors cursor-pointer gap-1',
                                        'bg-destructive/10 text-destructive hover:bg-destructive/20 border border-destructive/30' => $enabled,
                                        'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20 border border-emerald-500/30' => !$enabled,
                                    ])
                                >
                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($enabled ? 'pause' : 'tick-02')" class="h-3.5 w-3.5" />
                                    <span>{{ $enabled ? __('plugins.actions.deactivate') : __('plugins.actions.activate') }}</span>
                                </button>
                            @endif
                        </x-ui.card-footer>
                    </x-ui.card>
                @empty
                    <div class="col-span-full py-12 text-center text-muted-foreground">
                        <x-hugeicons-puzzle class="mx-auto h-12 w-12 opacity-30 mb-2" />
                        <p class="text-base font-medium">{{ __('plugins.no_plugins_found') }}</p>
                    </div>
                @endforelse
            </div>

            {{-- List View --}}
            <div x-show="viewMode === 'list'" x-cloak>
                <x-ui.card>
                    <x-ui.card-content class="p-0 sm:p-0 overflow-hidden">
                        <table class="w-full caption-bottom text-sm border-collapse">
                            <thead class="[&_tr]:border-b">
                                <tr class="border-b transition-colors hover:bg-muted/50">
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('plugins.table.name') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('plugins.table.version') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('plugins.table.author') }}</th>
                                    <th class="h-10 px-4 text-left align-middle font-medium text-foreground whitespace-nowrap">{{ __('plugins.table.status') }}</th>
                                    <th class="h-10 px-4 text-right align-middle font-medium text-foreground whitespace-nowrap">{{ __('common.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="[&_tr:last-child]:border-0">
                                @forelse($pluginItems as $plugin)
                                    @php
                                        if (!is_array($plugin)) { continue; }
                                        $manifest = $plugin['manifest'] ?? [];
                                        $pluginId = $manifest['id'] ?? ($plugin['id'] ?? '');
                                        $name = $manifest['name'] ?? ucfirst($pluginId);
                                        $enabled = !empty($plugin['enabled']);
                                        $settingsUrl = $plugin['settings_url'] ?? null;
                                    @endphp
                                    <tr class="border-b transition-colors hover:bg-muted/50">
                                        <td class="p-4 align-middle">
                                            <div class="font-medium text-foreground">{{ $name }}</div>
                                            <div class="text-xs text-muted-foreground line-clamp-1">{{ $manifest['description'] ?? '' }}</div>
                                        </td>
                                        <td class="p-4 align-middle text-muted-foreground text-xs whitespace-nowrap">v{{ $manifest['version'] ?? '1.0.0' }}</td>
                                        <td class="p-4 align-middle text-muted-foreground text-xs whitespace-nowrap">{{ $manifest['author'] ?? '—' }}</td>
                                        <td class="p-4 align-middle whitespace-nowrap">
                                            <x-ui.badge :variant="$enabled ? 'success' : 'neutral'">
                                                {{ $enabled ? __('plugins.status.activated') : __('plugins.status.deactivated') }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="p-4 align-middle text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($settingsUrl)
                                                    <x-ui.button variant="outline" size="sm" href="{{ $settingsUrl }}">
                                                        <x-hugeicons-settings-01 class="h-3.5 w-3.5" />
                                                        <span>{{ __('plugins.actions.settings') }}</span>
                                                    </x-ui.button>
                                                @endif
                                                @if($canManage)
                                                    @php
                                                        $toggleTarget = [
                                                            'id' => $pluginId,
                                                            'enable' => ! $enabled,
                                                            'title' => __($enabled ? 'plugins.dialogs.deactivate.title' : 'plugins.dialogs.activate.title'),
                                                            'description' => __($enabled ? 'plugins.dialogs.deactivate.description' : 'plugins.dialogs.activate.description', ['name' => $name]),
                                                        ];
                                                    @endphp
                                                    <x-ui.button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        @click="confirmToggle({{ \Illuminate\Support\Js::from($toggleTarget) }})"
                                                    >
                                                        {{ $enabled ? __('plugins.actions.deactivate') : __('plugins.actions.activate') }}
                                                    </x-ui.button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="p-8 text-center text-muted-foreground">
                                            {{ __('plugins.no_plugins_found') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        </div>

        {{-- Pagination --}}
        @if($plugins instanceof \Illuminate\Pagination\AbstractPaginator && $plugins->hasPages())
            <div class="py-4">
                {{ $plugins->links() }}
            </div>
        @endif

        {{-- Activate / Deactivate confirmation --}}
        @if($canManage)
            <x-ui.alert-dialog x-model="toggleModalOpen">
                {{-- Same markup as the component's default header (title + description) --}}
                <div class="flex flex-col gap-1.5 text-left">
                    <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground" x-text="toggleTarget.title"></h3>
                    <p class="text-sm text-muted-foreground" x-text="toggleTarget.description"></p>
                </div>

                <x-slot:footer>
                    <x-ui.button type="button" variant="outline" @click="toggleModalOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <form method="POST" action="{{ route('plugins.toggle') }}" @submit="isToggling = true">
                        @csrf
                        <input type="hidden" name="id" :value="toggleTarget.id">
                        <input type="hidden" name="enable" :value="toggleTarget.enable ? '1' : '0'">
                        <x-ui.button type="submit" x-show="toggleTarget.enable" ::loading="isToggling">
                            {{ __('plugins.actions.activate') }}
                        </x-ui.button>
                        <x-ui.button type="submit" variant="destructive" x-show="!toggleTarget.enable" x-cloak ::loading="isToggling">
                            {{ __('plugins.actions.deactivate') }}
                        </x-ui.button>
                    </form>
                </x-slot:footer>
            </x-ui.alert-dialog>
        @endif
    </div>
</x-layouts.app>
