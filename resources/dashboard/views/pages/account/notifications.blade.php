@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $preferences = $preferences ?? [];
    $modules = $modules ?? [];

    $initialModules = [];
    foreach ($modules as $mod) {
        $id = $mod['id'];
        $initialModules[$id] = [
            'in_app' => (bool) ($preferences['modules'][$id]['in_app'] ?? $mod['default_in_app'] ?? true),
            'email' => (bool) ($preferences['modules'][$id]['email'] ?? $mod['default_email'] ?? false),
        ];
    }
@endphp

<x-layouts.app
    :title="__('profile.notifications_title')"
    :breadcrumbs="[
        ['title' => __('profile.notifications_title'), 'href' => '/' . $adminDir . '/account/notifications'],
    ]"
>
    <x-layouts.account current="notifications">
        <form
            method="POST"
            action="/{{ $adminDir }}/account/notifications"
            class="space-y-6"
            @submit="submitting = true"
            x-data="{
                submitting: false,
                enabled: @js((bool) ($preferences['enabled'] ?? true)),
                channels: {
                    sound: @js((bool) ($preferences['channels']['sound'] ?? true)),
                    in_app: @js((bool) ($preferences['channels']['in_app'] ?? true)),
                    email: @js((bool) ($preferences['channels']['email'] ?? true)),
                },
                modules: @js($initialModules),

                get allInAppEnabled() {
                    const keys = Object.keys(this.modules);
                    if (!keys.length) return false;
                    return keys.every(k => this.modules[k]?.in_app);
                },

                get allEmailEnabled() {
                    const keys = Object.keys(this.modules);
                    if (!keys.length) return false;
                    return keys.every(k => this.modules[k]?.email);
                },

                toggleAllInApp() {
                    const target = !this.allInAppEnabled;
                    Object.keys(this.modules).forEach(k => {
                        this.modules[k].in_app = target;
                    });
                },

                toggleAllEmail() {
                    const target = !this.allEmailEnabled;
                    Object.keys(this.modules).forEach(k => {
                        this.modules[k].email = target;
                    });
                }
            }"
        >
            @csrf
            @method('PUT')

            {{-- Hidden fallback for switches so unchecked submits 0 --}}
            <input type="hidden" name="enabled" :value="enabled ? '1' : '0'">
            <input type="hidden" name="channels[sound]" :value="channels.sound ? '1' : '0'">
            <input type="hidden" name="channels[in_app]" :value="channels.in_app ? '1' : '0'">
            <input type="hidden" name="channels[email]" :value="channels.email ? '1' : '0'">

            <template x-for="(modVal, modId) in modules" :key="modId">
                <div>
                    <input type="hidden" :name="'modules[' + modId + '][in_app]'" :value="modVal.in_app ? '1' : '0'">
                    <input type="hidden" :name="'modules[' + modId + '][email]'" :value="modVal.email ? '1' : '0'">
                </div>
            </template>

            {{-- Card 1: Master Switch Card --}}
            <x-ui.card
                class="transition-all duration-200 border"
                ::class="!enabled ? 'border-amber-500/30 bg-amber-500/[0.02] dark:bg-amber-500/[0.03]' : ''"
            >
                <x-ui.card-head
                    class="px-4 py-3.5 sm:px-4 sm:py-3.5"
                    icon="notification-01"
                    title="{{ __('profile.notifications_master_title') }}"
                    description="{{ __('profile.notifications_master_desc') }}"
                >
                    <x-slot:action>
                        <div class="flex items-center gap-2">
                            <x-ui.switch
                                id="master-toggle"
                                x-model="enabled"
                                aria-label="{{ __('profile.notifications_master_title') }}" />
                        </div>
                    </x-slot:action>
                </x-ui.card-head>

                <div x-show="!enabled" x-cloak class="px-4 pb-4 pt-1">
                    <div class="flex items-start gap-2.5 rounded-lg border border-amber-500/20 bg-amber-500/10 p-3.5 text-xs text-amber-700 dark:text-amber-400">
                        <x-hugeicons-alert-02 class="h-4 w-4 shrink-0 mt-0.5" />
                        <span>{{ __('profile.notifications_master_hint') }}</span>
                    </div>
                </div>
            </x-ui.card>

            {{-- Card 2: Alert Sounds --}}
            <x-ui.card
                class="transition-opacity duration-200 border"
                ::class="!enabled ? 'opacity-50 pointer-events-none' : ''"
            >
                <x-ui.card-head
                    class="px-4 py-3.5 sm:px-4 sm:py-3.5"
                    icon="volume-high"
                    title="{{ __('profile.notifications_channel_sound') }}"
                    description="{{ __('profile.notifications_channel_sound_desc') }}"
                >
                    <x-slot:action>
                        <x-ui.switch
                            id="sound-toggle"
                            x-model="channels.sound"
                            ::disabled="!enabled"
                            aria-label="{{ __('profile.notifications_channel_sound') }}" />
                    </x-slot:action>
                </x-ui.card-head>
            </x-ui.card>

            {{-- Card 3: Notification Modules Matrix --}}
            <x-ui.card
                class="transition-opacity duration-200 border"
                ::class="!enabled ? 'opacity-50 pointer-events-none' : ''"
            >
                <x-ui.card-head
                    class="px-4 py-3.5 sm:px-4 sm:py-3.5"
                    icon="notification-01"
                    title="{{ __('profile.notifications_modules_title') }}"
                    description="{{ __('profile.notifications_modules_desc') }}"
                >
                    <x-slot:action>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="font-normal"
                                @click="toggleAllInApp()"
                                ::disabled="!enabled"
                            >
                                <x-hugeicons-notification-01 class="mr-1.5 h-3.5 w-3.5" />
                                <span x-text="allInAppEnabled ? @js(__('profile.notifications_disable_all_in_app')) : @js(__('profile.notifications_enable_all_in_app'))"></span>
                            </x-ui.button>

                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="font-normal"
                                @click="toggleAllEmail()"
                                ::disabled="!enabled"
                            >
                                <x-hugeicons-mail-01 class="mr-1.5 h-3.5 w-3.5" />
                                <span x-text="allEmailEnabled ? @js(__('profile.notifications_disable_all_email')) : @js(__('profile.notifications_enable_all_email'))"></span>
                            </x-ui.button>
                        </div>
                    </x-slot:action>
                </x-ui.card-head>

                <x-ui.card-content class="pt-0">
                    {{-- Column Header for Desktop --}}
                    <div class="hidden sm:grid sm:grid-cols-12 items-center gap-4 py-2.5 px-3 text-xs font-medium text-muted-foreground border-b border-border/60">
                        <div class="col-span-8">
                            {{ __('profile.notifications_col_module') }}
                        </div>
                        <div class="col-span-2 text-center flex items-center justify-center gap-1.5">
                            <x-hugeicons-notification-01 class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{{ __('profile.notifications_col_in_app') }}</span>
                        </div>
                        <div class="col-span-2 text-center flex items-center justify-center gap-1.5">
                            <x-hugeicons-mail-01 class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{{ __('profile.notifications_col_email') }}</span>
                        </div>
                    </div>

                    {{-- Module Rows --}}
                    <div class="divide-y divide-border/60">
                        @foreach($modules as $mod)
                            @php
                                $modId = $mod['id'];
                                $nameKey = $mod['name_key'] ?? null;
                                $descKey = $mod['description_key'] ?? null;
                                $title = $nameKey ? __($nameKey) : ($mod['name'] ?? $modId);
                                if ($title === $nameKey) $title = $mod['name'] ?? $modId;
                                $desc = $descKey ? __($descKey) : ($mod['description'] ?? '');
                                if ($desc === $descKey) $desc = $mod['description'] ?? '';
                                $iconName = $mod['icon'] ?? 'notification-01';
                            @endphp

                            <div class="flex flex-col sm:grid sm:grid-cols-12 items-start sm:items-center gap-3 sm:gap-4 py-3.5 px-3 hover:bg-muted/30 transition-colors rounded-lg">
                                <div class="sm:col-span-8 flex items-start gap-3 w-full">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground mt-0.5">
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($iconName)" class="h-4 w-4 text-foreground/80" />
                                    </div>
                                    <div class="space-y-0.5 pr-2">
                                        <p class="text-sm font-medium leading-tight text-foreground">
                                            {{ $title }}
                                        </p>
                                        <p class="text-xs text-muted-foreground line-clamp-2">
                                            {{ $desc }}
                                        </p>
                                    </div>
                                </div>

                                {{-- In-App Toggle --}}
                                <div class="sm:col-span-2 flex sm:justify-center items-center justify-between w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-0 border-border/40">
                                    <span class="sm:hidden text-xs font-medium text-muted-foreground flex items-center gap-1.5">
                                        <x-hugeicons-notification-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('profile.notifications_col_in_app') }}</span>
                                    </span>
                                    <x-ui.switch
                                        id="in_app_{{ $modId }}"
                                        x-model="modules['{{ $modId }}'].in_app"
                                        ::disabled="!enabled"
                                        aria-label="{{ $title }} - {{ __('profile.notifications_col_in_app') }}" />
                                </div>

                                {{-- Email Toggle --}}
                                <div class="sm:col-span-2 flex sm:justify-center items-center justify-between w-full sm:w-auto pt-2 sm:pt-0">
                                    <span class="sm:hidden text-xs font-medium text-muted-foreground flex items-center gap-1.5">
                                        <x-hugeicons-mail-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('profile.notifications_col_email') }}</span>
                                    </span>
                                    <x-ui.switch
                                        id="email_{{ $modId }}"
                                        x-model="modules['{{ $modId }}'].email"
                                        ::disabled="!enabled"
                                        aria-label="{{ $title }} - {{ __('profile.notifications_col_email') }}" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                <x-ui.button type="submit" x-bind:loading="submitting" loadingText="Salvando...">
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('profile.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </x-layouts.account>
</x-layouts.app>
