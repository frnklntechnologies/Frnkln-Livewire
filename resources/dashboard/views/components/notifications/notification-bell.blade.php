@props([
    'adminDir' => null,
    'user' => null,
    'class' => '',
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $user = $user ?? auth()->user();
    $prefs = $user?->notification_preferences ?? [];
    $isNotificationsEnabled = ($prefs['enabled'] ?? true) !== false && ($prefs['channels']['in_app'] ?? true) !== false;
    $isSoundEnabled = ($prefs['channels']['sound'] ?? true) !== false;
    $initialUnread = $user ? app(\App\Services\NotificationService::class)->getUnreadCount($user) : 0;
@endphp

@if($isNotificationsEnabled)
<div
    x-data="{
        open: false,
        unreadCount: @js($initialUnread),
        recent: [],
        loading: false,
        markingAll: false,
        adminDir: @js($adminDir),
        soundEnabled: @js($isSoundEnabled),
        prevCount: @js($initialUnread),
        csrfToken: '{{ csrf_token() }}',
        pollInterval: null,

        get unreadBadge() {
            return this.unreadCount > 99 ? '99+' : this.unreadCount;
        },

        formatTime(dateString) {
            try {
                const date = new Date(dateString);
                const now = new Date();
                const diff = Math.floor((now.getTime() - date.getTime()) / 1000);
                if (diff < 60) return 'Agora mesmo';
                if (diff < 3600) return @js(__('client.minutes_ago')).replace(':count', Math.floor(diff / 60));
                if (diff < 86400) return @js(__('client.hours_ago')).replace(':count', Math.floor(diff / 3600));
                return @js(__('client.days_ago')).replace(':count', Math.floor(diff / 86400));
            } catch (e) {
                return '';
            }
        },

        async fetchUnread() {
            try {
                const data = await window.http.get('/' + this.adminDir + '/notifications/unread', { background: true });
                const newCount = data.unread_count ?? 0;
                if (newCount > this.prevCount && this.soundEnabled && typeof window.playNotificationSound === 'function') {
                    window.playNotificationSound();
                }
                this.prevCount = newCount;
                this.unreadCount = newCount;
                this.recent = data.recent ?? [];
            } catch (e) {}
        },

        async markAllAsRead() {
            if (this.markingAll) return;
            this.markingAll = true;
            try {
                await window.http.post('/' + this.adminDir + '/notifications/mark-all-read');
                this.unreadCount = 0;
                this.prevCount = 0;
                this.recent.forEach(n => n.read_at = new Date().toISOString());
            } catch (e) {}
            this.markingAll = false;
        },

        async markAsRead(item) {
            if (item.read_at) return;
            item.read_at = new Date().toISOString();
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            this.prevCount = this.unreadCount;
            try {
                await window.http.patch('/' + this.adminDir + '/notifications/' + item.id + '/read');
            } catch (e) {}
        },

        init() {
            // Initial count is rendered server-side; poll only while the tab is visible.
            this.pollInterval = setInterval(() => {
                if (!document.hidden) this.fetchUnread();
            }, 30000);
            this.onVisible = () => { if (!document.hidden) this.fetchUnread(); };
            document.addEventListener('visibilitychange', this.onVisible);
        },

        destroy() {
            clearInterval(this.pollInterval);
            document.removeEventListener('visibilitychange', this.onVisible);
        }
    }"
    class="relative"
>
    {{-- Bell Trigger Button --}}
    <button
        type="button"
        @click="open = !open; if (open) fetchUnread();"
        class="group relative flex h-9 w-9 items-center justify-center rounded-md cursor-pointer transition-colors {{ $class ?: 'text-muted-foreground hover:text-foreground hover:bg-accent' }}"
        data-tooltip="{{ __('views.notifications_notification_bell.notifications') }}" aria-label="{{ __('views.notifications_notification_bell.notifications') }}"
    >
        <x-hugeicons-notification-01 class="h-4 w-4 shrink-0 opacity-80 group-hover:opacity-100" />
        <span
            x-show="unreadCount > 0"
            x-text="unreadBadge" x-cloak
            class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white shadow-xs"
        ></span>
    </button>

    {{-- Dropdown Popover --}}
    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95" x-cloak
        class="absolute right-0 mt-5 w-80 sm:w-96 rounded-2xl bg-popover text-popover-foreground shadow-2xl z-50 overflow-hidden"
    >
        {{-- Popover Header --}}
        <div class="flex items-center justify-between border-b border-border/60 px-4 py-3 bg-muted/30">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold">{{ __('views.notifications_notification_bell.notifications') }}</span>
                <span
                    x-show="unreadCount > 0"
                    x-text="unreadCount + ' nova' + (unreadCount > 1 ? 's' : '')"
                    class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary"
                ></span>
            </div>
            <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground"
                type="button"
                x-show="unreadCount > 0"
                @click="markAllAsRead()"
                ::disabled="markingAll">
                {{ __('views.notifications_notification_bell.mark_all_as_read') }}
            </x-ui.button>
        </div>

        {{-- Notifications List --}}
        <div class="max-h-80 overflow-y-auto custom-scrollbar divide-y divide-border/40">
            <template x-if="recent.length === 0">
                <div class="flex flex-col items-center justify-center p-8 text-center text-muted-foreground">
                    <x-hugeicons-notification-03 class="h-8 w-8 stroke-1 text-muted-foreground/50 mb-2" />
                    <p class="text-xs font-medium">{{ __('views.notifications_notification_bell.no_recent_notifications') }}</p>
                </div>
            </template>

            <template x-for="item in recent" :key="item.id">
                <div
                    @click="markAsRead(item); if (item.action_url) window.location.href = item.action_url;"
                    :class="!item.read_at ? 'bg-primary/[0.04]' : 'opacity-80'"
                    class="flex items-start gap-3 p-3.5 pl-3.5 hover:bg-accent/50 cursor-pointer transition-colors relative"
                >
                    {{-- Unread Dot Indicator --}}
                    <div class="flex items-center justify-center shrink-0 w-2 mt-2">
                        <span
                            x-show="!item.read_at"
                            class="h-2 w-2 rounded-full bg-primary ring-2 ring-primary/20"
                        ></span>
                    </div>

                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border"
                        :class="{
                            'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20': item.level === 'danger' || item.level === 'error',
                            'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20': item.level === 'warning',
                            'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': item.level === 'success',
                            'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20': item.level !== 'danger' && item.level !== 'error' && item.level !== 'warning' && item.level !== 'success'
                        }"
                    >
                        <template x-if="item.icon_svg">
                            <span class="inline-flex items-center justify-center" x-html="item.icon_svg"></span>
                        </template>
                        <template x-if="!item.icon_svg">
                            <span>
                                <template x-if="item.level === 'danger' || item.level === 'error'">
                                    <x-hugeicons-alert-circle class="h-4 w-4" />
                                </template>
                                <template x-if="item.level === 'warning'">
                                    <x-hugeicons-alert-02 class="h-4 w-4" />
                                </template>
                                <template x-if="item.level === 'success'">
                                    <x-hugeicons-tick-02 class="h-4 w-4" />
                                </template>
                                <template x-if="item.level !== 'danger' && item.level !== 'error' && item.level !== 'warning' && item.level !== 'success'">
                                    <x-hugeicons-information-circle class="h-4 w-4" />
                                </template>
                            </span>
                        </template>
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-foreground truncate" x-text="item.title"></p>
                        <p class="text-xs text-muted-foreground line-clamp-2 mt-0.5" x-text="item.message"></p>
                        <span class="text-[10px] text-muted-foreground/70 mt-1 block" x-text="formatTime(item.created_at)"></span>
                    </div>
                </div>
            </template>
        </div>

        {{-- Popover Footer --}}
        <div class="border-t border-border/60 p-2 bg-muted/20 text-center">
            <a
                :href="'/' + adminDir + '/notifications'"
                class="block w-full py-1 text-xs font-medium text-primary hover:underline"
            >
                {{ __('views.notifications_notification_bell.view_all_notifications') }}
            </a>
        </div>
    </div>
</div>
@endif

