@props([
    'adminDir' => null,
    'user' => null,
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
    $user = $user ?? auth()->user();
    $name = $user?->name ?? __('client.user');
    $email = $user?->email ?? '';
    $avatar = $user?->avatar ?? null;
    $initials = collect(explode(' ', $name))->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
    $unreadCount = $user ? app(\App\Services\NotificationService::class)->getUnreadCount($user) : 0;
@endphp

<div class="flex flex-col gap-1.5 select-none">
    {{-- Main Dropdown Menu Box --}}
    <div class="rounded-xl bg-white dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 shadow-xs p-1 text-neutral-900 dark:text-neutral-100">
        {{-- User Info Header --}}
        <div class="flex items-center gap-2.5 px-2 py-2 text-left">
            <div class="size-8 aspect-square overflow-hidden rounded-full shrink-0 border border-border/60">
                @if($avatar)
                    <img src="{{ $avatar }}" alt="{{ $name }}" class="size-full object-cover">
                @else
                    <div class="size-full flex items-center justify-center bg-neutral-200 text-black dark:bg-neutral-800 dark:text-white font-medium text-xs">
                        {{ $initials }}
                    </div>
                @endif
            </div>
            <div class="flex flex-col min-w-0">
                <span class="text-sm font-semibold text-neutral-900 dark:text-white truncate leading-tight">{{ $name }}</span>
                <span class="text-xs text-neutral-500 dark:text-neutral-400 truncate leading-tight mt-0.5">{{ $email }}</span>
            </div>
        </div>

        <div class="h-px bg-border/60 dark:bg-white/10 my-1"></div>

        {{-- Navigation Actions --}}
        <div class="flex flex-col space-y-0.5">
            <a
                href="/{{ $adminDir }}/account/profile"
                wire:navigate
                class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-800 dark:hover:text-white transition-colors"
            >
                <x-hugeicons-user class="mr-2.5 h-4 w-4 shrink-0 text-neutral-400 dark:text-neutral-400 group-hover:text-neutral-900 dark:group-hover:text-white transition-colors" />
                <span>{{ __('common.account', ['default' => 'Minha Conta']) }}</span>
            </a>

            <a
                href="/{{ $adminDir }}/notifications"
                wire:navigate
                class="group flex w-full cursor-pointer items-center justify-between rounded-lg px-2.5 py-1.5 text-sm text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-800 dark:hover:text-white transition-colors"
            >
                <div class="flex items-center">
                    <x-hugeicons-notification-01 class="mr-2.5 h-4 w-4 shrink-0 text-neutral-400 dark:text-neutral-400 group-hover:text-neutral-900 dark:group-hover:text-white transition-colors" />
                    <span>{{ __('common.notifications', ['default' => 'Notificações']) }}</span>
                </div>
                @if($unreadCount > 0)
                    <x-ui.badge variant="notification" class="ml-auto">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </x-ui.badge>
                @endif
            </a>
        </div>

        <div class="h-px bg-border/60 dark:bg-white/10 my-1"></div>

        {{-- Logout Form --}}
        <form method="POST" action="/{{ $adminDir }}/logout" class="w-full" data-no-ajax>
            @csrf
            <button
                type="submit"
                class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-800 dark:hover:text-white transition-colors"
            >
                <x-hugeicons-logout-01 class="mr-2.5 h-4 w-4 shrink-0 text-neutral-400 dark:text-neutral-400 group-hover:text-neutral-900 dark:group-hover:text-white transition-colors" />
                <span>{{ __('common.logout', ['default' => 'Sair']) }}</span>
            </button>
        </form>
    </div>

    {{-- Theme Mode Selector Footer --}}
    <div class="px-0.5 pb-0.5">
        <div class="grid grid-cols-3 gap-1">
            <button
                type="button"
                @click.prevent.stop="$store.appearance.set('light')"
                :class="$store.appearance.current === 'light' ? 'bg-white text-neutral-900 shadow-sm ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg text-xs font-medium transition-all cursor-pointer select-none"
            >
                <x-hugeicons-sun-01 class="h-3.5 w-3.5 shrink-0" />
                <span>{{ __('common.light', ['default' => 'Claro']) }}</span>
            </button>

            <button
                type="button"
                @click.prevent.stop="$store.appearance.set('dark')"
                :class="$store.appearance.current === 'dark' ? 'bg-white text-neutral-900 shadow-sm ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg text-xs font-medium transition-all cursor-pointer select-none"
            >
                <x-hugeicons-moon-02 class="h-3.5 w-3.5 shrink-0" />
                <span>{{ __('common.dark', ['default' => 'Escuro']) }}</span>
            </button>

            <button
                type="button"
                @click.prevent.stop="$store.appearance.set('system')"
                :class="$store.appearance.current === 'system' ? 'bg-white text-neutral-900 shadow-sm ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg text-xs font-medium transition-all cursor-pointer select-none"
            >
                <x-icons.monitor class="h-3.5 w-3.5 shrink-0" />
                <span>{{ __('common.system', ['default' => 'Sistema']) }}</span>
            </button>
        </div>
    </div>
</div>
