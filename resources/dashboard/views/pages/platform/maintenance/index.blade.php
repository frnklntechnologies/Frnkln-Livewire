@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $flashBypass = session('bypassUrl') ?? ($bypassUrl ?? null);
@endphp

<x-layouts.app
    :title="__('platform.maintenance.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => '/' . $adminDir . '/platform'],
        ['title' => __('platform.maintenance.title'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            isSubmitting: false,
            isDeactivating: false,
            showBypassDialog: {{ ($showConfirmation || !empty($flashBypass)) ? 'true' : 'false' }},
            bypassUrl: '{{ addslashes($flashBypass ?? '') }}',
            copied: false,
            secret: true,
            retry: '',
            copyToClipboard() {
                if (!this.bypassUrl) return;
                navigator.clipboard.writeText(this.bypassUrl);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
                if (window.$toast) {
                    window.$toast.success('Link copiado!');
                }
            }
        }"
        class="container py-6 px-4 mx-auto space-y-6"
    >
        {{-- Header Section --}}
        <x-page-header
            :title="__('platform.maintenance.title')"
            :description="__('platform.maintenance.description')"
            :back-href="'/' . $adminDir . '/platform'" />

        <div class="grid gap-6 mt-6">
            {{-- Status Card --}}
            <x-ui.card>
                <x-ui.card-content class="p-6">
                    <div class="flex items-center gap-3">
                        @if($isMaintenanceMode)
                            <x-hugeicons-cloud-cog class="h-8 w-8 text-orange-500 shrink-0" />
                            <div>
                                <p class="font-medium text-orange-500">{{ __('platform.maintenance.status_active') }}</p>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('platform.maintenance.status_active_desc') }}
                                </p>
                            </div>
                        @else
                            <x-hugeicons-cloud-cog class="h-8 w-8 text-green-500 shrink-0" />
                            <div>
                                <p class="font-medium text-green-500">{{ __('platform.maintenance.status_inactive') }}</p>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('platform.maintenance.status_inactive_desc') }}
                                </p>
                            </div>
                        @endif
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Control Card --}}
            <x-ui.card>
                <x-ui.card-content class="space-y-6 p-6">
                    <x-heading
                        variant="xsmall"
                        :title="$isMaintenanceMode ? (__('platform.maintenance.config_title')) : (__('platform.maintenance.enable_title'))"
                        :description="$isMaintenanceMode ? (__('platform.maintenance.redirect_desc')) : (__('platform.maintenance.activate_desc'))" />

                    @if(!$isMaintenanceMode)
                        <form method="POST" action="{{ route('maintenance.generate-token') }}" @submit="isSubmitting = true" class="space-y-6">
                            @csrf
                            <div class="space-y-2">
                                <x-ui.label for="retry">
                                    {{ __('platform.maintenance.retry_label') }}
                                    <small class="text-xs text-muted-foreground mt-0.5">{{ __('platform.maintenance.retry_help') }}</small>
                                </x-ui.label>
                                <x-ui.input
                                    id="retry"
                                    name="retry"
                                    type="number"
                                    placeholder="{{ __('platform.maintenance.retry_placeholder') }}"
                                    x-model="retry"
                                    min="0" />
                                <x-ui.alert variant="info">
                                    <x-hugeicons-information-circle class="h-4 w-4" />
                                    <x-ui.alert-description>
                                        <div class="inline">{{ __('platform.maintenance.info_desc') }}</div>
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center space-x-2">
                                    <x-ui.checkbox
                                        id="secret"
                                        name="secret"
                                        value="1"
                                        :checked="true"
                                        x-model="secret" />
                                    <x-ui.label
                                        for="secret"
                                        class="text-sm font-medium leading-none cursor-pointer"
                                    >
                                        {{ __('platform.maintenance.secret_label') }}
                                        <small class="text-xs text-muted-foreground mt-0.5">{{ __('platform.maintenance.secret_help') }}</small>
                                    </x-ui.label>
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('platform.maintenance.secret_desc') }}
                                </p>
                                <x-ui.alert variant="destructive">
                                    <x-hugeicons-information-circle class="h-4 w-4" />
                                    <x-ui.alert-description>
                                        <div class="inline">{{ __('platform.maintenance.warning_desc') }}</div>
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </div>

                            <div class="flex justify-start">
                                <x-ui.button
                                    type="submit"
                                    variant="default"
                                   
                                    ::loading="isSubmitting"
                                    loading-text="{{ __('platform.maintenance.activating') }}"
                                >
                                    <x-hugeicons-checkmark-circle-01 class="h-4 w-4 mr-2" />
                                    <span>{{ __('platform.maintenance.activate_button') }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    @else
                        <x-ui.alert variant="warning">
                            <x-hugeicons-alert-02 class="h-4 w-4" />
                            <div>
                                <x-ui.alert-title>{{ __('platform.maintenance.redirect_info_title') }}</x-ui.alert-title>
                                <x-ui.alert-description>
                                    {{ __('platform.maintenance.redirect_info_desc') }}
                                </x-ui.alert-description>
                            </div>
                        </x-ui.alert>

                        <div class="flex justify-start">
                            <form method="POST" action="{{ route('maintenance.deactivate') }}" @submit="isDeactivating = true">
                                @csrf
                                <x-ui.button
                                    type="submit"
                                    variant="default"
                                   
                                    ::loading="isDeactivating"
                                    loading-text="{{ __('platform.maintenance.deactivating') }}"
                                >
                                    <x-hugeicons-cancel-circle class="h-4 w-4 mr-2" />
                                    <span>{{ __('platform.maintenance.deactivate_btn') }}</span>
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>
        </div>

        {{-- Bypass URL Dialog Modal --}}
        <template x-teleport="body">
            <div
                x-show="showBypassDialog"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div
                    x-show="showBypassDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="showBypassDialog = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="showBypassDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.stop
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-lg rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="space-y-1">
                            <h3 class="text-lg font-semibold leading-none tracking-tight text-foreground">
                                <span x-text="bypassUrl ? '{{ __('platform.maintenance.bypass_title') }}' : '{{ __('platform.maintenance.confirm_title') }}'"></span>
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                <span x-text="bypassUrl ? '{{ __('platform.maintenance.bypass_desc') }}' : '{{ __('platform.maintenance.confirm_desc') }}'"></span>
                            </p>
                        </div>

                        <div class="space-y-4">
                            <template x-if="bypassUrl">
                                <div class="bg-muted border p-4 rounded-lg">
                                    <p class="text-sm font-mono break-all text-foreground" x-text="bypassUrl"></p>
                                </div>
                            </template>

                            <template x-if="bypassUrl">
                                <x-ui.alert variant="warning">
                                    <x-hugeicons-alert-02 class="h-4 w-4" />
                                    <div>
                                        <x-ui.alert-title>{{ __('platform.maintenance.warning') }}</x-ui.alert-title>
                                        <x-ui.alert-description>
                                            {{ __('platform.maintenance.token_warning') }}
                                        </x-ui.alert-description>
                                    </div>
                                </x-ui.alert>
                            </template>

                            <template x-if="!bypassUrl">
                                <x-ui.alert variant="info">
                                    <x-hugeicons-information-circle class="h-4 w-4" />
                                    <div>
                                        <x-ui.alert-title>{{ __('platform.maintenance.confirmation') }}</x-ui.alert-title>
                                        <x-ui.alert-description>
                                            {{ __('platform.maintenance.no_token_warning') }}
                                        </x-ui.alert-description>
                                    </div>
                                </x-ui.alert>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                        <form method="POST" action="{{ route('maintenance.cancel') }}" class="inline">
                            @csrf
                            <x-ui.button variant="outline" type="submit" @click="showBypassDialog = false">
                                {{ __('platform.maintenance.cancel') }}
                            </x-ui.button>
                        </form>

                        <template x-if="bypassUrl">
                            <x-ui.button variant="outline" type="button" @click="copyToClipboard()">
                                <x-hugeicons-copy-01 class="mr-2 h-4 w-4" x-show="!copied" />
                                <x-hugeicons-tick-02 class="mr-2 h-4 w-4 text-emerald-500" x-show="copied" />
                                <span x-text="copied ? '{{ __('platform.maintenance.copied') }}' : '{{ __('platform.maintenance.copy_link') }}'"></span>
                            </x-ui.button>
                        </template>

                        <form method="POST" action="{{ route('maintenance.activate') }}" @submit="isSubmitting = true" class="inline">
                            @csrf
                            <x-ui.button
                                variant="default"
                                type="submit"
                                ::loading="isSubmitting"
                                loading-text="{{ __('platform.maintenance.activating') }}"
                            >
                                <x-hugeicons-checkmark-circle-01 class="mr-2 h-4 w-4" />
                                <span>{{ __('platform.maintenance.activate') }}</span>
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
