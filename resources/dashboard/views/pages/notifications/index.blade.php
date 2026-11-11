@props([
    'notifications' => ['data' => [], 'links' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0, 'from' => 0, 'to' => 0],
    'filters' => [],
    'unreadCount' => 0,
    'availablePlugins' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $isPaginator = $notifications instanceof \Illuminate\Contracts\Pagination\Paginator || (is_object($notifications) && method_exists($notifications, 'items'));
    $items = $isPaginator ? $notifications->items() : ($notifications['data'] ?? (is_array($notifications) ? $notifications : []));
    $total = $isPaginator ? $notifications->total() : ($notifications['total'] ?? count($items));
    $currentPage = $isPaginator ? $notifications->currentPage() : ($notifications['current_page'] ?? 1);
    $lastPage = $isPaginator ? $notifications->lastPage() : ($notifications['last_page'] ?? 1);
    $from = $isPaginator ? ($notifications->firstItem() ?? 0) : ($notifications['from'] ?? ($total > 0 ? 1 : 0));
    $to = $isPaginator ? ($notifications->lastItem() ?? 0) : ($notifications['to'] ?? count($items));

    $currentSearch = trim(request('search', $filters['search'] ?? ''));
    $currentStatus = request('status', $filters['status'] ?? 'all');
    if (empty($currentStatus)) {
        $currentStatus = 'all';
    }
    $currentPlugin = request('plugin', $filters['plugin'] ?? 'all');
    if (empty($currentPlugin)) {
        $currentPlugin = 'all';
    }
    $hasActiveFilters = ($currentStatus !== 'all') || ($currentPlugin !== 'all') || ($currentSearch !== '');
    $baseUrl = "/{$adminDir}/notifications";
@endphp

<x-layouts.app
    :title="__('notifications.title')"
    :breadcrumbs="[
        ['title' => __('common.dashboard'), 'href' => '/' . $adminDir],
        ['title' => __('notifications.title'), 'href' => $baseUrl],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto flex flex-1 flex-col gap-6 min-h-[calc(98vh-4rem)]"
        x-data="{
            search: '{{ addslashes($currentSearch) }}',
            status: '{{ $currentStatus }}',
            plugin: '{{ $currentPlugin }}',
            clearModalOpen: false,
            deleteModalOpen: false,
            markReadModalOpen: false,
            markAllReadModalOpen: false,
            notificationToDeleteId: null,
            notificationToReadId: null,
            isClearing: false,
            isDeleting: false,
            isMarkingRead: false,
            isMarkingAllRead: false,
            // Read by the smart-table pagination footer; this page has no row selection.
            selectedCount: 0,

            hasActiveFilters() {
                const s = (this.search || '').trim();
                const st = this.status;
                const pl = this.plugin;
                return (st && st !== 'all') || (pl && pl !== 'all' && pl !== '') || s.length > 0;
            },

            confirmDelete(id) {
                this.notificationToDeleteId = id;
                this.deleteModalOpen = true;
            },

            confirmMarkAsRead(id) {
                this.notificationToReadId = id;
                this.markReadModalOpen = true;
            },

            applyFilter() {
                const params = new URLSearchParams();
                if (this.search && this.search.trim()) params.set('search', this.search.trim());
                if (this.status && this.status !== 'all') params.set('status', this.status);
                if (this.plugin && this.plugin !== 'all' && this.plugin !== '') params.set('plugin', this.plugin);
                window.location.href = '{{ $baseUrl }}' + (params.toString() ? '?' + params.toString() : '');
            },

            clearFilters() {
                this.search = '';
                this.status = 'all';
                this.plugin = 'all';
                window.location.href = '{{ $baseUrl }}';
            }
        }"
    >
        {{-- Header Title & Global Actions --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <x-heading
                variant="small"
                :title="__('notifications.title')"
                :description="__('notifications.description')" />

            <div class="flex items-center gap-2 shrink-0">
                @if($unreadCount > 0)
                    <x-ui.button
                        variant="outline"
                        type="button"
                        @click="markAllReadModalOpen = true"
                       
                    >
                        <x-hugeicons-check-check class="h-4 w-4 mr-2 text-primary" />
                        <span>{{ __('notifications.actions.mark_all_as_read') }}</span>
                    </x-ui.button>
                @endif

                <x-ui.button
                    variant="outline"
                    type="button"
                    @click="clearModalOpen = true"
                    class="text-muted-foreground hover:text-destructive hover:bg-destructive/10 hover:border-destructive/30"
                >
                    <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                    <span>{{ __('notifications.actions.clear_read') }}</span>
                </x-ui.button>
            </div>
        </div>

        {{-- Toolbar: Search + Filters (same markup as <x-smart-table.toolbar>) --}}
        <x-ui.card class="min-w-0">
            <x-ui.card-header class="px-4 sm:px-6 pt-3 pb-3">
                <div class="flex flex-wrap items-center gap-3 w-full">
                    {{-- Search --}}
                    <form class="relative w-full max-w-sm" @submit.prevent="applyFilter()">
                        <x-hugeicons-search-01 class="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            type="search"
                            x-model="search"
                            placeholder="{{ __('notifications.filters.search_placeholder') }}"
                            class="pl-9 h-9" />
                    </form>

                    {{-- Filter: Status --}}
                    <x-ui.dropdown align="auto" width="w-56">
                        <x-slot:trigger>
                            <x-ui.button variant="outline" type="button" class="border-dashed">
                                <x-hugeicons-checkmark-circle-02 class="h-3.5 w-3.5 shrink-0" />
                                <span class="font-normal">{{ __('notifications.filters.status') }}</span>
                                <x-ui.badge variant="primary" class="ml-1" x-show="status !== 'all'" x-cloak>1</x-ui.badge>
                            </x-ui.button>
                        </x-slot:trigger>

                        <div class="space-y-1">
                            @foreach(['all' => __('notifications.filters.all'), 'unread' => __('notifications.filters.unread'), 'read' => __('notifications.filters.read')] as $statusValue => $statusLabel)
                                <button
                                    type="button"
                                    @click="status = @js($statusValue); applyFilter()"
                                    class="flex w-full items-center gap-2 px-2 py-1.5 rounded-sm hover:bg-accent text-sm cursor-pointer select-none"
                                >
                                    <span class="flex h-4 w-4 shrink-0 items-center justify-center" x-show="status === @js($statusValue)" x-cloak>
                                        <x-hugeicons-tick-02 class="h-4 w-4" />
                                    </span>
                                    <span class="h-4 w-4 shrink-0" x-show="status !== @js($statusValue)"></span>
                                    <span class="truncate">{{ $statusLabel }}</span>
                                </button>
                            @endforeach

                            <div x-show="status !== 'all'" x-cloak class="pt-1 border-t border-border mt-1">
                                <button
                                    type="button"
                                    @click="status = 'all'; applyFilter()"
                                    class="block w-full text-center text-xs text-muted-foreground hover:text-foreground py-1 cursor-pointer"
                                >
                                    {{ __('common.clear_filter') }}
                                </button>
                            </div>
                        </div>
                    </x-ui.dropdown>

                    {{-- Filter: Module / Plugin --}}
                    @if(!empty($availablePlugins))
                        <x-ui.dropdown align="auto" width="w-56">
                            <x-slot:trigger>
                                <x-ui.button variant="outline" type="button" class="border-dashed">
                                    <x-hugeicons-puzzle class="h-3.5 w-3.5 shrink-0" />
                                    <span class="font-normal">{{ __('notifications.filters.module') }}</span>
                                    <x-ui.badge variant="primary" class="ml-1" x-show="plugin && plugin !== 'all'" x-cloak>1</x-ui.badge>
                                </x-ui.button>
                            </x-slot:trigger>

                            <div class="space-y-1 max-h-60 overflow-y-auto">
                                @foreach(['all' => __('notifications.filters.all_modules')] + collect($availablePlugins)->mapWithKeys(fn ($p) => [(string) $p => (string) $p])->all() as $pluginValue => $pluginLabel)
                                    <button
                                        type="button"
                                        @click="plugin = @js((string) $pluginValue); applyFilter()"
                                        class="flex w-full items-center gap-2 px-2 py-1.5 rounded-sm hover:bg-accent text-sm cursor-pointer select-none"
                                    >
                                        <span class="flex h-4 w-4 shrink-0 items-center justify-center" x-show="plugin === @js((string) $pluginValue)" x-cloak>
                                            <x-hugeicons-tick-02 class="h-4 w-4" />
                                        </span>
                                        <span class="h-4 w-4 shrink-0" x-show="plugin !== @js((string) $pluginValue)"></span>
                                        <span class="truncate {{ $pluginValue === 'all' ? '' : 'capitalize' }}">{{ $pluginLabel }}</span>
                                    </button>
                                @endforeach

                                <div x-show="plugin && plugin !== 'all'" x-cloak class="pt-1 border-t border-border mt-1">
                                    <button
                                        type="button"
                                        @click="plugin = 'all'; applyFilter()"
                                        class="block w-full text-center text-xs text-muted-foreground hover:text-foreground py-1 cursor-pointer"
                                    >
                                        {{ __('common.clear_filter') }}
                                    </button>
                                </div>
                            </div>
                        </x-ui.dropdown>
                    @endif

                    {{-- Clear all filters (only when a filter is active) --}}
                    <x-ui.button
                        variant="ghost"
                        type="button"
                        x-show="hasActiveFilters()"
                        x-cloak
                        @click="clearFilters()"
                        class="text-muted-foreground hover:text-foreground"
                    >
                        <span>{{ __('notifications.filters.clear_filters') }}</span>
                        <x-hugeicons-cancel-01 class="ml-2 h-4 w-4" />
                    </x-ui.button>
                </div>
            </x-ui.card-header>

            <x-ui.card-content class="space-y-6">
                @if(count($items) > 0)
                    <div class="space-y-3 w-full">
                        @foreach($items as $notification)
                            @php
                                $isUnread = empty($notification['read_at']);
                                $level = $notification['level'] ?? 'info';
                                $badgeStyle = match($level) {
                                    'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                                    'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                                    'error' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                                    default => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                                };
                                $levelIcon = \App\Services\IconService::resolveNotificationIcon(
                                    $notification['type'] ?? null,
                                    $notification['icon'] ?? null,
                                    $level,
                                    $notification['plugin'] ?? null,
                                );
                                $timeAgo = rescue(fn() => \Carbon\Carbon::parse($notification['created_at'])->diffForHumans(), $notification['created_at'] ?? '');
                                $readTimeAgo = !empty($notification['read_at']) ? rescue(fn() => \Carbon\Carbon::parse($notification['read_at'])->diffForHumans(), $notification['read_at']) : null;
                                $actionUrl = $notification['action_url'] ?? null;
                            @endphp

                            <div class="group relative flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 rounded-xl border transition-all duration-150 {{ $isUnread ? 'bg-card border-primary/30 shadow-xs ring-1 ring-primary/10 dark:bg-card/90' : 'bg-muted/10 border-border/60 hover:bg-muted/20 opacity-90' }}">
                                <div class="flex items-start gap-3.5 flex-1 min-w-0">
                                    {{-- Level Icon --}}
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border shadow-xs {{ $badgeStyle }}">
                                        <x-dynamic-component :component="'hugeicons-' . $levelIcon" class="h-5 w-5 shrink-0" />
                                    </div>

                                    {{-- Texts --}}
                                    <div class="flex-1 min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-semibold tracking-tight text-foreground">
                                                {{ $notification['title'] ?? 'Notificação' }}
                                            </h3>

                                            @if(!empty($notification['plugin']))
                                                <x-ui.badge variant="neutral">
                                                    {{ $notification['plugin'] }}
                                                </x-ui.badge>
                                            @endif

                                            @if($isUnread)
                                                <span class="flex h-2 w-2 rounded-full bg-orange-500"></span>
                                            @endif
                                        </div>

                                        <p class="text-xs text-muted-foreground leading-relaxed">
                                            {{ $notification['message'] ?? ($notification['body'] ?? '') }}
                                        </p>

                                        <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] text-muted-foreground">
                                            <span>
                                                {{ __('notifications.time.received_at', ['time' => $timeAgo]) }}
                                            </span>
                                            @if($readTimeAgo)
                                                <span class="text-muted-foreground/40">•</span>
                                                <span>
                                                    {{ __('notifications.time.read_at', ['time' => $readTimeAgo]) }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Action buttons --}}
                                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                    @if($actionUrl)
                                        <x-ui.button variant="outline" size="sm" class="hover:text-primary"
                                            href="{{ $actionUrl }}"
                                            @click="if ({{ \Illuminate\Support\Js::from($isUnread) }}) window.http.raw('{{ $baseUrl }}/{{ $notification['id'] }}/read', { method: 'PATCH' })">
                                            <span>{{ __('notifications.actions.view_details') }}</span>
                                            <x-hugeicons-arrow-right-01 class="h-3.5 w-3.5" />
                                        </x-ui.button>
                                    @endif

                                    @if($isUnread)
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="icon-sm"
                                            @click="confirmMarkAsRead('{{ $notification['id'] }}')"
                                            class="text-emerald-600 hover:text-emerald-600"
                                            data-tooltip="{{ __('notifications.actions.mark_as_read') }}" aria-label="{{ __('notifications.actions.mark_as_read') }}"
                                        >
                                            <x-hugeicons-check-check class="h-4 w-4" />
                                        </x-ui.button>
                                    @endif

                                    <x-ui.button variant="outline" size="icon-sm" class="text-destructive hover:text-destructive"
                                        type="button"
                                        @click="confirmDelete('{{ $notification['id'] }}')"
                                       
                                        data-tooltip="{{ __('notifications.actions.delete') }}" aria-label="{{ __('notifications.actions.delete') }}">
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- Empty State --}}
                    <div class="flex flex-col items-center justify-center py-16 px-4 text-center rounded-2xl border border-dashed bg-card/40 w-full">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-muted/80 text-muted-foreground mb-4">
                            <x-hugeicons-notification-03 class="h-8 w-8 text-primary/70" />
                        </div>
                        <h3 class="text-base font-semibold text-foreground">
                            {{ __('notifications.empty.title') }}
                        </h3>
                        <p class="text-xs text-muted-foreground mt-1 max-w-sm">
                            @if($hasActiveFilters)
                                {{ __('notifications.empty.filter_description') }}
                            @elseif($currentStatus === 'unread')
                                {{ __('notifications.empty.unread_description') }}
                            @else
                                {{ __('notifications.bell.empty_description') }}
                            @endif
                        </p>
                        @if($hasActiveFilters)
                            <div x-show="hasActiveFilters()" x-cloak>
                                <x-ui.button
                                    variant="outline"
                                    size="sm"
                                    type="button"
                                    @click="clearFilters()"
                                    class="mt-4"
                                >
                                    {{ __('notifications.filters.clear_filters') }}
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                @endif
            </x-ui.card-content>
        </x-ui.card>

        {{-- Footer Pagination (outside the card, same component as <x-smart-table>) --}}
        @if($total > 0)
            @php
                $paginationMeta = ['current_page' => $currentPage, 'last_page' => $lastPage, 'total' => $total, 'from' => $from, 'to' => $to];
            @endphp
            <x-smart-table.pagination :meta="$paginationMeta" />
        @endif

        {{-- Modal de Confirmação: Limpar Notificações Lidas --}}
        <div
            x-show="clearModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                x-show="clearModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="if (!isClearing) clearModalOpen = false"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="clearModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="if (!isClearing) clearModalOpen = false"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                            <x-hugeicons-delete-02 class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">
                                {{ __('notifications.dialogs.clear_read_title') }}
                            </h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('notifications.dialogs.clear_read_description') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button
                        variant="outline"
                        type="button"
                        ::disabled="isClearing"
                        @click="clearModalOpen = false"
                    >
                        {{ __('notifications.dialogs.cancel') }}
                    </x-ui.button>
                    <form method="POST" action="{{ $baseUrl }}/clear-read" @submit="isClearing = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button
                            variant="destructive"
                            type="submit"
                            ::loading="isClearing"
                            loading-text="Apagando..."
                        >
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span>{{ __('notifications.dialogs.clear_read_confirm') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Excluir Notificação Individual --}}
        <div
            x-show="deleteModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                x-show="deleteModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="if (!isDeleting) deleteModalOpen = false"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="deleteModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="if (!isDeleting) deleteModalOpen = false"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                            <x-hugeicons-delete-02 class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">
                                {{ __('notifications.dialogs.delete_title') }}
                            </h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('notifications.dialogs.delete_description') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button
                        variant="outline"
                        type="button"
                        ::disabled="isDeleting"
                        @click="deleteModalOpen = false"
                    >
                        {{ __('notifications.dialogs.cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="'{{ $baseUrl }}/' + notificationToDeleteId" @submit="isDeleting = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button
                            variant="destructive"
                            type="submit"
                            ::loading="isDeleting"
                            loading-text="{{ __('notifications.dialogs.deleting') }}"
                        >
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span>{{ __('notifications.dialogs.delete_confirm') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Marcar Notificação Individual como Lida --}}
        <div
            x-show="markReadModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                x-show="markReadModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="if (!isMarkingRead) markReadModalOpen = false"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="markReadModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="if (!isMarkingRead) markReadModalOpen = false"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <x-hugeicons-check-check class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">
                                {{ __('notifications.dialogs.mark_read_title') }}
                            </h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('notifications.dialogs.mark_read_description') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button
                        variant="outline"
                        type="button"
                        ::disabled="isMarkingRead"
                        @click="markReadModalOpen = false"
                    >
                        {{ __('notifications.dialogs.cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="'{{ $baseUrl }}/' + notificationToReadId + '/read'" @submit="isMarkingRead = true">
                        @csrf
                        @method('PATCH')
                        <x-ui.button
                            variant="default"
                            type="submit"
                            ::loading="isMarkingRead"
                            loading-text="{{ __('notifications.dialogs.marking_read') }}"
                        >
                            <x-hugeicons-check-check class="h-4 w-4 mr-2" />
                            <span>{{ __('notifications.dialogs.mark_read_confirm') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Marcar Todas como Lidas --}}
        <div
            x-show="markAllReadModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                x-show="markAllReadModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="if (!isMarkingAllRead) markAllReadModalOpen = false"
                class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
            ></div>

            <div
                x-show="markAllReadModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="if (!isMarkingAllRead) markAllReadModalOpen = false"
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                            <x-hugeicons-check-check class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-base font-semibold text-foreground">
                                {{ __('notifications.dialogs.mark_all_read_title') }}
                            </h4>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('notifications.dialogs.mark_all_read_description') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button
                        variant="outline"
                        type="button"
                        ::disabled="isMarkingAllRead"
                        @click="markAllReadModalOpen = false"
                    >
                        {{ __('notifications.dialogs.cancel') }}
                    </x-ui.button>
                    <form method="POST" action="{{ $baseUrl }}/mark-all-read" @submit="isMarkingAllRead = true">
                        @csrf
                        <x-ui.button
                            variant="default"
                            type="submit"
                            ::loading="isMarkingAllRead"
                            loading-text="{{ __('notifications.dialogs.marking_read') }}"
                        >
                            <x-hugeicons-check-check class="h-4 w-4 mr-2" />
                            <span>{{ __('notifications.dialogs.mark_all_read_confirm') }}</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
