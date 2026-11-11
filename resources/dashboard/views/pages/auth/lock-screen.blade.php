@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $adminTitle = \Frnkln\Support\Helpers::adminTitle();
    $user = auth()->user();
    $initials = '';
    if ($user && !empty($user->name)) {
        $parts = preg_split('/\s+/', trim($user->name));
        $initials = count($parts) > 1
            ? mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1)
            : mb_substr($user->name, 0, 2);
    }
    $initials = mb_strtoupper($initials ?: 'AD');
    $currentAppearance = $appearance ?? request()->cookie('appearance', 'system');
    $isDarkServer = $currentAppearance === 'dark';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full{{ $isDarkServer ? ' dark' : '' }}" @if($isDarkServer) style="color-scheme: dark;" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @frnklnHead
    <x-client-i18n />
    <title>{{ __('settings.lock_screen_title') }} — {{ $adminTitle }}</title>

    {{-- Dark mode instant boot to avoid flash (runs synchronously before any styles/scripts) --}}
    <script>
        (function() {
            var mode = localStorage.getItem('appearance') || localStorage.getItem('theme');
            if (!mode) {
                var cookieMatch = document.cookie.match(/(?:^|;\s*)appearance=([^;]+)/);
                if (cookieMatch) mode = cookieMatch[1];
            }
            mode = mode || 'system';

            try {
                localStorage.setItem('appearance', mode);
                localStorage.setItem('theme', mode);
            } catch (e) {}

            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = mode === 'dark' || (mode === 'system' && prefersDark);

            if (isDark) {
                document.documentElement.classList.add('dark');
                document.documentElement.style.colorScheme = 'dark';
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>

    <x-critical-css page-background />

    <x-favicon />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Outfit:400,500,600,700&display=swap" rel="stylesheet" />

    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
</head>
<body class="font-sans antialiased text-foreground bg-background/95 min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 selection:bg-primary selection:text-primary-foreground relative overflow-hidden">

    {{-- Ambient subtle glow --}}
    <div class="fixed inset-0 pointer-events-none overflow-hidden flex items-center justify-center">
        <div class="w-[500px] h-[500px] bg-primary/5 rounded-full blur-3xl"></div>
    </div>

    <div
        class="relative w-full max-w-md rounded-2xl border bg-card p-6 space-y-6 sm:p-8 shadow-2xl animate-in fade-in zoom-in-95 duration-200"
        x-data="{
            showPassword: false,
            isSubmitting: false,
            password: '',

            init() {
                if (typeof window.playLockSound === 'function') {
                    window.playLockSound();
                }
                this.$nextTick(() => {
                    document.getElementById('password')?.focus();
                });

                window.addEventListener('storage', (e) => {
                    if (e.key === 'dashboard_is_locked_{{ $user->id ?? 0 }}' && !e.newValue) {
                        window.location.href = '/{{ $adminDir }}';
                    }
                });
            },

            handleSubmit() {
                if (!this.password || this.isSubmitting) return;
                try {
                    localStorage.removeItem('dashboard_is_locked_{{ $user->id ?? 0 }}');
                    localStorage.setItem('dashboard_last_activity_{{ $user->id ?? 0 }}', String(Date.now()));
                } catch(e) {}
                this.isSubmitting = true;
            },

            handleLogout() {
                try {
                    localStorage.removeItem('dashboard_is_locked_{{ $user->id ?? 0 }}');
                    localStorage.removeItem('dashboard_last_activity_{{ $user->id ?? 0 }}');
                } catch(e) {}
            }
        }"
    >
        {{-- Header Icon & Title --}}
        <div class="flex flex-col items-center text-center space-y-2">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 text-primary ring-8 ring-primary/5 shadow-inner">
                <x-hugeicons-lock-key class="h-7 w-7" />
            </div>
            <div class="space-y-1 pt-1">
                <h1 class="text-xl font-bold tracking-tight text-foreground">
                    {{ __('settings.lock_screen_title') }}
                </h1>
                <p class="text-xs text-muted-foreground max-w-xs mx-auto">
                    {{ __('settings.lock_screen_description') }}
                </p>
            </div>
        </div>

        {{-- User Info Card --}}
        @if($user)
            <div class="flex items-center gap-3 rounded-xl border bg-muted/40 p-3">
                @if($user->avatar)
                    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="h-10 w-10 rounded-full border object-cover" />
                @else
                    <div class="h-10 w-10 rounded-full bg-primary/20 text-primary flex items-center justify-center font-bold text-sm">
                        {{ strtoupper($initials) }}
                    </div>
                @endif
                <div class="flex-1 min-w-0 text-left">
                    <p class="truncate text-sm font-semibold text-foreground">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                </div>
            </div>
        @endif

        {{-- Unlock Form --}}
        <form
            method="POST"
            action="{{ route('user.unlock') }}"
            class="space-y-4 text-left"
            @submit="handleSubmit()"
            noValidate
        >
            @csrf

            <div class="space-y-1.5">
                <label for="password" class="text-xs font-medium">
                    {{ __('auth.password_label') }}
                </label>
                <div class="relative">
                    <x-ui.input
                        id="password"
                        name="password"
                        ::type="showPassword ? 'text' : 'password'"
                        x-model="password"
                        required
                        autofocus
                        placeholder="{{ __('settings.lock_screen_password_placeholder') }}"
                        class="pr-10 h-10 text-sm" />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                        tabindex="-1"
                    >
                        <template x-if="showPassword">
                            <x-hugeicons-view-off class="size-4" />
                        </template>
                        <template x-if="!showPassword">
                            <x-hugeicons-view class="size-4" />
                        </template>
                    </button>
                </div>
                @if(isset($errors) && $errors->has('password'))
                    <p class="text-xs text-destructive font-medium mt-1.5 flex items-center gap-1.5">
                        <x-hugeicons-alert-02 class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ $errors->first('password') }}</span>
                    </p>
                @endif
            </div>

            <x-ui.button
                type="submit"
                class="w-full cursor-pointer"
                ::disabled="isSubmitting || !password"
            >
                <template x-if="isSubmitting">
                    <span class="flex items-center justify-center gap-2">
                        <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ __('settings.unlocking') }}</span>
                    </span>
                </template>
                <template x-if="!isSubmitting">
                    <span class="flex items-center justify-center gap-2">
                        <x-hugeicons-square-unlock-02 class="h-4 w-4" />
                        <span>{{ __('settings.unlock') }}</span>
                    </span>
                </template>
            </x-ui.button>
        </form>

        {{-- Switch Account or Logout --}}
        <div class="pt-4 text-center border-t">
            <form method="POST" action="{{ route('logout') }}" @submit="handleLogout()">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-destructive transition-colors cursor-pointer"
                >
                    <x-hugeicons-logout-01 class="h-3.5 w-3.5" />
                    <span>{{ __('settings.switch_account_or_logout') }}</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
