@props([
    'settings' => [],
    'timezones' => [],
    'locales' => [],
    'isMediaManagerEnabled' => true,
    'initialTab' => 'general',
])

@php
    $adminTitle = old('admin_title', $settings['admin_title'] ?? '');
    $adminEmails = old('admin_email', $settings['admin_email'] ?? ['']);
    if (!is_array($adminEmails) || empty($adminEmails)) {
        $adminEmails = [''];
    }
    $currentTimezone = old('timezone', $settings['timezone'] ?? config('app.timezone', 'UTC'));
    $currentLocale = old('default_locale', $settings['default_locale'] ?? config('app.locale', 'pt_BR'));
    $enableLocaleSelector = old('enable_locale_selector', $settings['enable_locale_selector'] ?? true);
    $allowRegistration = (bool) old('allow_registration', $settings['allow_registration'] ?? false);
    $showAdminBar = (bool) old('show_admin_bar', $settings['show_admin_bar'] ?? true);
    $enableVisualBuilder = old('enable_visual_builder', $settings['enable_visual_builder'] ?? true);
    $defaultVisualBuilder = old('default_visual_builder', $settings['default_visual_builder'] ?? false);
    $layoutStyle = old('layout_style', $settings['layout_style'] ?? 'sidebar');
    $authLayout = old('auth_layout', $settings['auth_layout'] ?? 'split');
    $loginBackgrounds = old('login_backgrounds', $settings['login_backgrounds'] ?? []);
    if (!is_array($loginBackgrounds)) {
        $loginBackgrounds = [];
    }
    $errorReporting = old('error_reporting', $settings['error_reporting'] ?? false);
    $enableIdleTimeout = old('enable_idle_timeout', $settings['enable_idle_timeout'] ?? false);
    $idleTimeoutMinutes = old('idle_timeout_minutes', $settings['idle_timeout_minutes'] ?? 15);

    $localesOptions = [];
    foreach ($locales as $loc) {
        $localesOptions[] = [
            'value' => is_array($loc) ? $loc['code'] : $loc->code,
            'label' => is_array($loc) ? $loc['label'] : $loc->label,
        ];
    }
@endphp

<x-layouts.system-settings>
    <div
        class="space-y-6"
        x-data="{
            activeTab: (new URLSearchParams(window.location.search).get('tab') || '{{ $initialTab }}'),
            adminEmails: @js($adminEmails),
            layoutStyle: '{{ $layoutStyle }}',
            authLayout: '{{ $authLayout }}',
            enableVisualBuilder: {{ $enableVisualBuilder ? 'true' : 'false' }},
            enableIdleTimeout: {{ $enableIdleTimeout ? 'true' : 'false' }},
            isSubmitting: false,

            addEmail() {
                if (this.adminEmails.length < 4) {
                    this.adminEmails.push('');
                }
            },
            removeEmail(index) {
                if (this.adminEmails.length > 1) {
                    this.adminEmails.splice(index, 1);
                } else {
                    this.adminEmails = [''];
                }
            },
            setTab(tab) {
                this.activeTab = tab;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            }
        }"
    >
        {{-- Tabs Navigation --}}
        <div class="flex items-center justify-between mb-4 overflow-x-auto pb-1">
            <div class="inline-flex h-auto p-1 bg-muted/80 rounded-lg shrink-0 gap-1">
                <button
                    type="button"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                    :class="activeTab === 'general' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="setTab('general')"
                >
                    <x-hugeicons-settings-01 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.tab_general') }}</span>
                </button>
                <button
                    type="button"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                    :class="activeTab === 'appearance' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    @click="setTab('appearance')"
                >
                    <x-hugeicons-paint-board class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.tab_admin_appearance') }}</span>
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('settings.general.update') }}" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Hidden inputs for visual choice groups --}}
            <input type="hidden" name="layout_style" :value="layoutStyle" />
            <input type="hidden" name="auth_layout" :value="authLayout" />

            {{-- TAB 1: General --}}
            <div x-show="activeTab === 'general'" class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="settings"
                        :title="__('settings.general_settings_title')"
                        :description="__('settings.general_settings_description')" />
                    <x-ui.card-content class="space-y-6">
                        {{-- Admin Emails --}}
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-medium text-foreground">
                                    {{ __('settings.admin_email') }}
                                </label>
                                <template x-if="adminEmails.length < 4">
                                    <x-ui.button variant="ghost" size="sm" class="text-primary"
                                        type="button"
                                        @click="addEmail()">
                                        {{ __('settings.add_more') }}
                                    </x-ui.button>
                                </template>
                            </div>

                            <div class="space-y-2">
                                <template x-for="(email, idx) in adminEmails" :key="idx">
                                    <div class="flex items-center gap-2">
                                        <x-ui.input
                                            type="email"
                                            x-bind:name="'admin_email[' + idx + ']'"
                                            x-model="adminEmails[idx]"
                                            placeholder="{{ __('settings.admin_email_placeholder') }}"
                                            class="w-full" />
                                        <template x-if="adminEmails.length > 1">
                                            <x-ui.button variant="ghost-destructive" size="icon" class="shrink-0"
                                                type="button"
                                                @click="removeEmail(idx)">
                                                <x-hugeicons-delete-02 class="h-4 w-4" />
                                            </x-ui.button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.admin_email_help') }}
                            </p>
                        </div>

                        {{-- Default Locale (Combobox / Command) --}}
                        <div class="space-y-2">
                            <label for="default_locale" class="text-sm font-medium text-foreground">
                                {{ __('settings.default_locale') }}
                            </label>
                            <x-ui.combobox
                                name="default_locale"
                                id="default_locale"
                                :value="$currentLocale"
                                :options="$localesOptions"
                                :searchable="false" />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.default_locale_help') }}
                            </p>
                        </div>

                        {{-- Timezone (Combobox / Command with Search) --}}
                        <div class="space-y-2">
                            <label for="timezone" class="text-sm font-medium text-foreground">
                                {{ __('settings.timezone') }}
                            </label>
                            <x-ui.combobox
                                name="timezone"
                                id="timezone"
                                :value="$currentTimezone"
                                :options="$timezones"
                                placeholder="{{ __('settings.timezone_placeholder') }}"
                                search-placeholder="{{ __('settings.timezone_search') }}"
                                empty-text="{{ __('settings.timezone_empty') }}"
                                :searchable="true" />
                        </div>

                        {{-- Enable Locale Selector --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <label for="enable_locale_selector" class="text-sm font-medium cursor-pointer">
                                        {{ __('settings.enable_locale_selector') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.enable_locale_selector_description') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="enable_locale_selector"
                                    id="enable_locale_selector"
                                    :checked="$enableLocaleSelector" />
                            </div>
                        </div>

                        {{-- Public Registration --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <label for="allow_registration" class="text-sm font-medium cursor-pointer">
                                        {{ __('settings.allow_registration') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.allow_registration_description') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="allow_registration"
                                    id="allow_registration"
                                    :checked="$allowRegistration" />
                            </div>
                        </div>

                        {{-- Admin bar on the public site (signed-in staff only) --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors" data-setting="show_admin_bar">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <label for="show_admin_bar" class="text-sm font-medium cursor-pointer">
                                        {{ __('settings.show_admin_bar') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.show_admin_bar_help') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="show_admin_bar"
                                    id="show_admin_bar"
                                    :checked="$showAdminBar" />
                            </div>
                        </div>

                        {{-- Enable Visual Builder --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <label for="enable_visual_builder" class="text-sm font-medium cursor-pointer">
                                            {{ __('settings.enable_visual_builder') }}
                                        </label>
                                        <x-ui.badge variant="success">
                                            Beta
                                        </x-ui.badge>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.enable_visual_builder_description') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="enable_visual_builder"
                                    id="enable_visual_builder"
                                    :checked="$enableVisualBuilder"
                                    x-model="enableVisualBuilder" />
                            </div>

                            <div x-show="enableVisualBuilder" x-cloak class="mt-4 pt-4 border-t border-border/60">
                                <div class="p-3 border border-border/60 rounded-lg flex items-center justify-between bg-card">
                                    <div class="space-y-0.5">
                                        <label for="default_visual_builder" class="text-sm font-medium cursor-pointer">
                                            {{ __('settings.default_visual_builder') }}
                                        </label>
                                        <p class="text-xs text-muted-foreground">
                                            {{ __('settings.default_visual_builder_description') }}
                                        </p>
                                    </div>
                                    <x-ui.switch
                                        name="default_visual_builder"
                                        id="default_visual_builder"
                                        :checked="$defaultVisualBuilder" />
                                </div>
                            </div>
                        </div>

                        {{-- Error Reporting --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <label for="error_reporting" class="text-sm font-medium cursor-pointer">
                                        {{ __('settings.error_reporting') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.error_reporting_description') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="error_reporting"
                                    id="error_reporting"
                                    :checked="$errorReporting" />
                            </div>
                        </div>

                        {{-- Idle Timeout --}}
                        <div class="rounded-xl border border-border/80 bg-card/60 p-4 transition-colors">
                            <div class="flex items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <label for="enable_idle_timeout" class="text-sm font-medium cursor-pointer">
                                        {{ __('settings.enable_idle_timeout') }}
                                    </label>
                                    <p class="text-xs text-muted-foreground">
                                        {{ __('settings.enable_idle_timeout_description') }}
                                    </p>
                                </div>
                                <x-ui.switch
                                    name="enable_idle_timeout"
                                    id="enable_idle_timeout"
                                    :checked="$enableIdleTimeout"
                                    x-model="enableIdleTimeout" />
                            </div>

                            <div x-show="enableIdleTimeout" x-cloak class="mt-4 pt-4 border-t border-border/60 flex flex-col gap-2">
                                <x-ui.label for="idle_timeout_minutes" class="block">
                                    {{ __('settings.idle_timeout_minutes') }}
                                </x-ui.label>
                                <x-ui.input
                                    id="idle_timeout_minutes"
                                    name="idle_timeout_minutes"
                                    type="number"
                                    min="1"
                                    max="1440"
                                    :value="$idleTimeoutMinutes"
                                    placeholder="{{ __('settings.idle_timeout_minutes_placeholder') }}"
                                    class="max-w-xs" />
                                <p class="text-xs text-muted-foreground">
                                    {{ __('settings.idle_timeout_minutes_help') }}
                                </p>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- TAB 2: Appearance --}}
            <div x-show="activeTab === 'appearance'" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="paint-board"
                        :title="__('settings.admin_appearance_title')"
                        :description="__('settings.admin_appearance_description')" />
                    <x-ui.card-content class="space-y-6">
                        {{-- Admin Title --}}
                        <div class="space-y-2">
                            <label for="admin_title" class="text-sm font-medium">
                                {{ __('settings.admin_title') }}
                            </label>
                            <x-ui.input
                                id="admin_title"
                                name="admin_title"
                                :value="$adminTitle"
                                placeholder="{{ __('settings.admin_title_placeholder') }}" />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.admin_title_help') }}
                            </p>
                        </div>

                        {{-- Layout Style --}}
                        <div class="space-y-3">
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">
                                    {{ __('settings.layout_style') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ __('settings.layout_style_help') }}
                                </p>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 max-w-2xl">
                                {{-- Sidebar Option --}}
                                <button
                                    type="button"
                                    @click="layoutStyle = 'sidebar'"
                                    class="relative flex flex-col items-center gap-2 rounded-lg border p-2.5 transition-all cursor-pointer w-full text-left hover:border-primary/50 hover:bg-accent/50"
                                    :class="layoutStyle === 'sidebar' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border bg-background'"
                                >
                                    <div class="w-full aspect-16/10 rounded-lg border border-border/80 bg-muted/20 dark:bg-muted/10 overflow-hidden flex shadow-xs">
                                        <div class="w-1/4 border-r border-border bg-muted p-1 flex flex-col gap-0.5">
                                            <div class="h-1.5 w-full rounded-xs bg-primary/60"></div>
                                            <div class="h-1 w-3/4 rounded-xs bg-muted-foreground/40 mt-1"></div>
                                            <div class="h-1 w-full rounded-xs bg-muted-foreground/40"></div>
                                            <div class="h-1 w-2/3 rounded-xs bg-muted-foreground/40"></div>
                                        </div>
                                        <div class="flex-1 p-1.5 flex flex-col gap-1">
                                            <div class="h-1.5 w-2/3 rounded-xs bg-muted-foreground/30"></div>
                                            <div class="h-4 w-full rounded-xs bg-muted-foreground/10 mt-0.5"></div>
                                            <div class="flex-1 rounded-xs bg-muted-foreground/10"></div>
                                        </div>
                                    </div>
                                    <div class="text-center w-full">
                                        <span class="text-sm font-semibold text-foreground block">
                                            {{ __('settings.layout_sidebar') }}
                                        </span>
                                        <p class="text-xs text-foreground/70 font-medium leading-tight mt-0.5">
                                            {{ __('settings.layout_sidebar_desc') }}
                                        </p>
                                    </div>
                                    <template x-if="layoutStyle === 'sidebar'">
                                        <div class="absolute top-1.5 right-1.5 h-4 w-4 rounded-full bg-primary flex items-center justify-center">
                                            <x-hugeicons-tick-02 class="h-2.5 w-2.5 text-primary-foreground" />
                                        </div>
                                    </template>
                                </button>

                                {{-- Header Option --}}
                                <button
                                    type="button"
                                    @click="layoutStyle = 'header'"
                                    class="relative flex flex-col items-center gap-2 rounded-lg border p-2.5 transition-all cursor-pointer w-full text-left hover:border-primary/50 hover:bg-accent/50"
                                    :class="layoutStyle === 'header' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border bg-background'"
                                >
                                    <div class="w-full aspect-16/10 rounded-lg border border-border/80 bg-muted/20 dark:bg-muted/10 overflow-hidden flex flex-col shadow-xs">
                                        <div class="h-1/5 w-full border-b border-border bg-muted flex items-center px-1.5 gap-1">
                                            <div class="h-1.5 w-1.5 rounded-xs bg-primary/60"></div>
                                            <div class="h-1 w-4 rounded-xs bg-muted-foreground/40"></div>
                                            <div class="h-1 w-4 rounded-xs bg-muted-foreground/40"></div>
                                            <div class="h-1 w-4 rounded-xs bg-muted-foreground/40"></div>
                                            <div class="ml-auto h-1.5 w-1.5 rounded-full bg-muted-foreground/40"></div>
                                        </div>
                                        <div class="flex-1 p-1.5 flex flex-col gap-1">
                                            <div class="h-1.5 w-2/3 rounded-xs bg-muted-foreground/30"></div>
                                            <div class="h-4 w-full rounded-xs bg-muted-foreground/10 mt-0.5"></div>
                                            <div class="flex-1 rounded-xs bg-muted-foreground/10"></div>
                                        </div>
                                    </div>
                                    <div class="text-center w-full">
                                        <span class="text-sm font-semibold text-foreground block">
                                            {{ __('settings.layout_header') }}
                                        </span>
                                        <p class="text-xs text-foreground/70 font-medium leading-tight mt-0.5">
                                            {{ __('settings.layout_header_desc') }}
                                        </p>
                                    </div>
                                    <template x-if="layoutStyle === 'header'">
                                        <div class="absolute top-1.5 right-1.5 h-4 w-4 rounded-full bg-primary flex items-center justify-center">
                                            <x-hugeicons-tick-02 class="h-2.5 w-2.5 text-primary-foreground" />
                                        </div>
                                    </template>
                                </button>
                            </div>
                        </div>

                        {{-- Login Screen Layout (Auth Layout Cards) --}}
                        <div class="space-y-3">
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">
                                    {{ __('settings.auth_layout') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ __('settings.auth_layout_description') }}
                                </p>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 max-w-2xl">
                                {{-- Simple Layout --}}
                                <button
                                    type="button"
                                    @click="authLayout = 'simple'"
                                    class="relative flex flex-col items-center gap-2 rounded-lg border p-2.5 transition-all cursor-pointer w-full text-left hover:border-primary/50 hover:bg-accent/50"
                                    :class="authLayout === 'simple' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border bg-background'"
                                >
                                    <div class="w-full aspect-16/10 rounded-lg border border-border/80 bg-muted/20 dark:bg-muted/10 overflow-hidden flex items-center justify-center p-6 shadow-xs">
                                        <div class="w-3/4 flex flex-col items-center gap-1.5">
                                            <div class="h-2.5 w-2.5 rounded-full bg-primary/40 dark:bg-primary/30 mb-0.5"></div>
                                            <div class="h-1.5 w-1/2 rounded-xs bg-muted-foreground/40"></div>
                                            <div class="h-2 w-full rounded-xs border border-border/60 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-2 w-full rounded-xs border border-border/60 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-2 w-full rounded-xs bg-primary/40 dark:bg-primary/30 mt-0.5"></div>
                                        </div>
                                    </div>
                                    <div class="text-center w-full">
                                        <span class="text-sm font-semibold text-foreground block">
                                            {{ trans_fb('settings.auth_layout_simple', 'Simples (Simple)') }}
                                        </span>
                                        <p class="text-xs text-foreground/70 font-medium leading-tight mt-0.5">
                                            {{ trans_fb('settings.auth_layout_simple_desc', 'Centralizado e minimalista') }}
                                        </p>
                                    </div>
                                    <template x-if="authLayout === 'simple'">
                                        <div class="absolute top-1.5 right-1.5 h-4 w-4 rounded-full bg-primary flex items-center justify-center">
                                            <x-hugeicons-tick-02 class="h-2.5 w-2.5 text-primary-foreground" />
                                        </div>
                                    </template>
                                </button>

                                {{-- Split Layout --}}
                                <button
                                    type="button"
                                    @click="authLayout = 'split'"
                                    class="relative flex flex-col items-center gap-2 rounded-lg border p-2.5 transition-all cursor-pointer w-full text-left hover:border-primary/50 hover:bg-accent/50"
                                    :class="authLayout === 'split' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border bg-background'"
                                >
                                    <div class="w-full aspect-16/10 rounded-lg border border-border/80 bg-muted/20 dark:bg-muted/10 overflow-hidden flex shadow-xs">
                                        <div class="w-1/2 bg-primary/20 dark:bg-muted border-r border-border/40 p-2 flex flex-col justify-between">
                                            <div class="h-1.5 w-3 rounded-xs bg-muted-foreground/30"></div>
                                        </div>
                                        <div class="w-1/2 p-3 flex flex-col justify-center gap-1.5">
                                            <div class="h-1.5 w-2/3 rounded-xs bg-muted-foreground/40 mx-auto mb-0.5"></div>
                                            <div class="h-2 w-full rounded-xs border border-border/60 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-2 w-full rounded-xs border border-border/60 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-2 w-full rounded-xs bg-primary/40 dark:bg-primary/30 mt-0.5"></div>
                                        </div>
                                    </div>
                                    <div class="text-center w-full">
                                        <span class="text-sm font-semibold text-foreground block">
                                            {{ trans_fb('settings.auth_layout_split', 'Dividido (Split)') }}
                                        </span>
                                        <p class="text-xs text-foreground/70 font-medium leading-tight mt-0.5">
                                            {{ trans_fb('settings.auth_layout_split_desc', 'Imagem lateral e formulário') }}
                                        </p>
                                    </div>
                                    <template x-if="authLayout === 'split'">
                                        <div class="absolute top-1.5 right-1.5 h-4 w-4 rounded-full bg-primary flex items-center justify-center">
                                            <x-hugeicons-tick-02 class="h-2.5 w-2.5 text-primary-foreground" />
                                        </div>
                                    </template>
                                </button>

                                {{-- Card Layout --}}
                                <button
                                    type="button"
                                    @click="authLayout = 'card'"
                                    class="relative flex flex-col items-center gap-2 rounded-lg border p-2.5 transition-all cursor-pointer w-full text-left hover:border-primary/50 hover:bg-accent/50"
                                    :class="authLayout === 'card' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-border bg-background'"
                                >
                                    <div class="w-full aspect-16/10 rounded-lg border border-border/80 bg-muted/20 dark:bg-muted/10 overflow-hidden flex items-center justify-center p-5 shadow-xs">
                                        <div class="w-4/5 bg-background dark:bg-muted/20 border border-border/60 rounded-md p-2.5 flex flex-col items-center gap-1 shadow-xs">
                                            <div class="h-2.5 w-2.5 rounded-full bg-primary/40 dark:bg-primary/30 mb-0.5"></div>
                                            <div class="h-1.5 w-1/2 rounded-xs bg-muted-foreground/40"></div>
                                            <div class="h-1.5 w-full rounded-xs border border-border/50 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-1.5 w-full rounded-xs border border-border/50 bg-muted/30 dark:bg-muted/20"></div>
                                            <div class="h-1.5 w-full rounded-xs bg-primary/40 dark:bg-primary/30 mt-0.5"></div>
                                        </div>
                                    </div>
                                    <div class="text-center w-full">
                                        <span class="text-sm font-semibold text-foreground block">
                                            {{ trans_fb('settings.auth_layout_card', 'Cartão (Card)') }}
                                        </span>
                                        <p class="text-xs text-foreground/70 font-medium leading-tight mt-0.5">
                                            {{ trans_fb('settings.auth_layout_card_desc', 'Formulário em cartão destacado') }}
                                        </p>
                                    </div>
                                    <template x-if="authLayout === 'card'">
                                        <div class="absolute top-1.5 right-1.5 h-4 w-4 rounded-full bg-primary flex items-center justify-center">
                                            <x-hugeicons-tick-02 class="h-2.5 w-2.5 text-primary-foreground" />
                                        </div>
                                    </template>
                                </button>
                            </div>
                        </div>

                        {{-- Login Backgrounds Gallery (When Split layout is active & Media Manager enabled) --}}
                        @if($isMediaManagerEnabled)
                            <div x-show="authLayout === 'split'" class="mt-6 space-y-3">
                                <x-ui.media-image-input
                                    name="login_backgrounds"
                                    :value="$loginBackgrounds"
                                    :multiple="true"
                                    label="{{ __('settings.login_backgrounds') }}"
                                    description="{{ __('settings.login_backgrounds_description') }}"
                                    triggerText="{{ __('settings.select_image') }}"
                                />

                                <x-ui.alert variant="info">
                                    <x-hugeicons-information-diamond class="size-4" />
                                    <x-ui.alert-description class="text-sm">
                                        {{ __('settings.login_backgrounds_help') }}
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </div>
                        @endif
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Submit Button with Loading Action --}}
            <div class="flex pt-2">
                <x-ui.button
                    type="submit"
                    ::loading="isSubmitting"
                    loading-text="{{ __('settings.saving') }}"
                >
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
