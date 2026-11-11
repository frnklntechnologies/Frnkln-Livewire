@props([
    'adminDir' => null,
    'class' => null,
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $canView = $user && (
        $user->hasRole('Super Admin') ||
        $user->hasRole('Admin') ||
        $user->can('contacts.view')
    );
@endphp

@if($canView)
    <div
        class="relative"
        x-data="{
            open: false,
            loading: false,
            markingAll: false,
            unreadCount: 0,
            contacts: [],
            adminDir: @js($adminDir),
            csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '{{ csrf_token() }}',

            async fetchUnread() {
                try {
                    const data = await window.http.get(`/${this.adminDir}/contacts/unread`, { background: true });
                    this.unreadCount = data.unread_count ?? (data.recent ? data.recent.length : (data.contacts ? data.contacts.length : 0));
                    this.contacts = data.recent ?? data.contacts ?? [];
                } catch (e) {
                    console.error('Failed to load unread contacts', e);
                }
            },

            async markAllAsRead() {
                if (this.unreadCount === 0 || this.markingAll) return;
                this.markingAll = true;
                try {
                    await window.http.post(`/${this.adminDir}/contacts/mark-all-read`);
                    this.unreadCount = 0;
                    this.contacts.forEach(c => c.is_read = true);
                } catch (e) {
                    console.error('Failed to mark all as read', e);
                } finally {
                    this.markingAll = false;
                }
            },

            async markAsRead(c) {
                if (!c.is_read) {
                    c.is_read = true;
                    this.unreadCount = Math.max(0, this.unreadCount - 1);
                    window.http.patch(`/${this.adminDir}/contacts/${c.uuid || c.id}/read`).catch(() => {});
                }
                this.open = false;
                window.location.href = `/${this.adminDir}/contacts/${c.uuid || c.id}/view`;
            },

            getInitials(name) {
                if (!name) return 'C';
                const parts = name.trim().split(/\s+/);
                if (parts.length >= 2) {
                    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
                }
                return name.slice(0, 2).toUpperCase();
            },

            timeAgo(dateStr) {
                try {
                    const diff = Math.floor((new Date() - new Date(dateStr)) / 1000);
                    const format = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto' });
                    if (diff < 60) return format.format(0, 'second');
                    if (diff < 3600) return format.format(-Math.floor(diff / 60), 'minute');
                    if (diff < 86400) return format.format(-Math.floor(diff / 3600), 'hour');
                    return format.format(-Math.floor(diff / 86400), 'day');
                } catch {
                    return dateStr;
                }
            },

            init() {
                this.fetchUnread();
                this.pollInterval = setInterval(() => {
                    if (!document.hidden) this.fetchUnread();
                }, 60000);
            },

            destroy() {
                clearInterval(this.pollInterval);
            }
        }"
        @click.outside="open = false"
    >
        {{-- Trigger Button --}}
        <button
            type="button"
            @click="open = !open; if (open) fetchUnread();"
            class="group relative h-9 w-9 rounded-md flex items-center justify-center transition-colors cursor-pointer {{ $class ?: 'text-sidebar-foreground/75 hover:text-sidebar-foreground hover:bg-sidebar-accent' }}"
            :class="{ '{{ str_contains($class ?? 'sidebar', 'sidebar') ? 'bg-sidebar-accent text-sidebar-foreground' : 'bg-accent text-accent-foreground' }}': open }"
            aria-label="{{ __('contacts::views.contacts_popover.contacts') }}"
            data-tooltip="{{ __('contacts::views.contacts_popover.contacts') }}"
        >
            <x-hugeicons-mail-01 class="h-4 w-4 shrink-0 opacity-80 group-hover:opacity-100" />
            <span
                x-show="unreadCount > 0"
                x-text="unreadCount > 99 ? '99+' : unreadCount" x-cloak
                class="absolute top-0 right-0 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white shadow-xs pointer-events-none"
            ></span>
        </button>

        {{-- Popover Dropdown --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 -translate-y-1" x-cloak
            class="absolute right-0 top-full mt-5 z-50 w-80 sm:w-96 rounded-2xl bg-popover text-popover-foreground shadow-2xl overflow-hidden"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between px-4 py-3 border-b border-border/60 bg-muted/30 shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-foreground">{{ __('contacts::views.contacts_popover.contacts') }}</span>
                    <template x-if="unreadCount > 0">
                        <x-ui.badge variant="primary" x-text="unreadCount + ' ' + (unreadCount === 1 ? 'novo' : 'novos')"></x-ui.badge>
                    </template>
                    <template x-if="unreadCount === 0">
                        <x-ui.badge variant="neutral">{{ __('contacts::views.contacts_popover.all_caught_up') }}</x-ui.badge>
                    </template>
                </div>
                <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground"
                    type="button"
                    x-show="unreadCount > 0"
                    @click="markAllAsRead()"
                    ::disabled="markingAll"
                   
                    data-tooltip="{{ __('contacts::views.contacts_popover.mark_all_as_read') }}" aria-label="{{ __('contacts::views.contacts_popover.mark_all_as_read') }}">
                    <x-hugeicons-tick-double-02 class="h-3.5 w-3.5 text-primary" />
                    <span>{{ __('contacts::views.contacts_popover.mark_as_read') }}</span>
                </x-ui.button>
            </div>

            {{-- List --}}
            <div class="max-h-[340px] overflow-y-auto divide-y divide-border/40">
                <template x-if="contacts.length === 0">
                    <div class="p-8 text-center text-xs text-muted-foreground">
                        <x-hugeicons-message-01 class="h-8 w-8 mx-auto mb-2 opacity-30" />
                        <p class="font-medium text-sm">{{ __('contacts::views.contacts_popover.no_contacts') }}</p>
                        <p class="text-xs text-muted-foreground/80 mt-1">{{ __('contacts::views.contacts_popover.no_recent_messages_or_contacts_received') }}</p>
                    </div>
                </template>

                <template x-for="c in contacts" :key="c.id || c.uuid">
                    <div
                        @click="markAsRead(c)"
                        class="group relative flex items-start gap-3 p-3.5 transition-colors cursor-pointer text-left hover:bg-accent/60"
                        :class="!c.is_read ? 'bg-primary/[0.04] dark:bg-primary/[0.07]' : 'bg-transparent opacity-85'"
                    >
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-primary/20 bg-primary/10 text-primary font-bold text-xs shadow-xs transition-transform group-hover:scale-105">
                            <span x-text="getInitials(c.name)"></span>
                        </div>
                        <div class="flex-1 min-w-0 space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <p
                                    class="text-xs truncate leading-tight"
                                    :class="!c.is_read ? 'text-foreground font-semibold' : 'text-foreground/80 font-medium'"
                                    x-text="c.name"
                                ></p>
                                <span x-show="!c.is_read" class="h-2 w-2 rounded-full bg-primary shrink-0"></span>
                            </div>

                            <template x-if="c.subject">
                                <p class="text-xs font-medium text-foreground/90 truncate" x-text="c.subject"></p>
                            </template>

                            <p class="text-xs text-muted-foreground line-clamp-2 leading-relaxed" x-text="c.content"></p>

                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[11px] text-muted-foreground/80" x-text="timeAgo(c.created_at)"></span>
                                <span class="inline-flex items-center gap-0.5 text-[11px] font-medium text-primary hover:underline">
                                    <span>{{ __('views.shared.open') }}</span>
                                    <x-hugeicons-link-square-01 class="h-3 w-3" />
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div class="border-t border-border/60 p-1.5 bg-muted/20 shrink-0 text-center">
                <a
                    :href="`/${adminDir}/contacts`"
                    wire:navigate
                    @click="open = false"
                    class="flex w-full items-center justify-center py-2 px-3 text-xs font-medium text-foreground hover:text-primary transition-colors rounded-lg hover:underline text-center"
                >
                    {{ __('contacts::views.contacts_popover.view_all_contacts') }}
                </a>
            </div>
        </div>
    </div>
@endif

