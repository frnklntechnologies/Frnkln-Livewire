@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $twoFactorEnabled = $user?->hasEnabledTwoFactorAuthentication() ?? false;
    $requiresConfirmation = $requiresConfirmation ?? false;
    $hasSecret = !empty($user?->two_factor_secret);
    $setupInProgress = $hasSecret && !$twoFactorEnabled;
@endphp

<x-layouts.app
    :title="__('profile.two_factor_title')"
    :breadcrumbs="[
        ['title' => __('profile.two_factor_title'), 'href' => '/' . $adminDir . '/account/two-factor'],
    ]"
>
    <x-layouts.account current="two-factor">
        <div
            class="space-y-6"
            x-data="{
                showDisableConfirm: false,
                showSetupModal: @js($setupInProgress || $errors->has('code')),
                enabling: false,
                codesAreVisible: false,
                recoveryCodes: [],
                loadingCodes: false,
                qrCodeSvg: '',
                manualSetupKey: '',
                copied: false,
                code: '',

                async enable2fa() {
                    this.enabling = true;
                    try {
                        const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');
                        const res = await window.http.raw('/{{ $adminDir }}/user/two-factor-authentication', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (res.ok || res.status === 200 || res.status === 204) {
                            await this.loadSetupData();
                            this.showSetupModal = true;
                        } else if (res.status === 423) {
                            window.location.href = '/{{ $adminDir }}/user/confirm-password';
                        } else {
                            this.$refs.enableForm?.submit();
                        }
                    } catch (e) {
                        console.error('Failed to enable 2FA', e);
                        this.$refs.enableForm?.submit();
                    } finally {
                        this.enabling = false;
                    }
                },

                async fetchRecoveryCodes() {
                    this.loadingCodes = true;
                    try {
                        const res = await window.http.raw('/{{ $adminDir }}/user/two-factor-recovery-codes');
                        if (res.ok) {
                            this.recoveryCodes = await res.json();
                        }
                    } catch (e) {
                        console.error('Failed to load recovery codes', e);
                    } finally {
                        this.loadingCodes = false;
                    }
                },

                async toggleCodes() {
                    if (!this.codesAreVisible && this.recoveryCodes.length === 0) {
                        await this.fetchRecoveryCodes();
                    }
                    this.codesAreVisible = !this.codesAreVisible;
                },

                async loadSetupData() {
                    try {
                        const [qrRes, keyRes] = await Promise.all([
                            window.http.raw('/{{ $adminDir }}/user/two-factor-qr-code'),
                            window.http.raw('/{{ $adminDir }}/user/two-factor-secret-key')
                        ]);
                        if (qrRes.ok) {
                            const qrData = await qrRes.json();
                            this.qrCodeSvg = qrData.svg || '';
                        }
                        if (keyRes.ok) {
                            const keyData = await keyRes.json();
                            this.manualSetupKey = keyData.secretKey || '';
                        }
                    } catch (e) {
                        console.error('Failed to load 2FA setup data', e);
                    }
                },

                copyKey() {
                    if (this.manualSetupKey) {
                        navigator.clipboard.writeText(this.manualSetupKey);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    }
                },

                init() {
                    if (this.showSetupModal) {
                        this.loadSetupData();
                    }
                }
            }"
        >
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="finger-access"
                    title="{{ __('profile.two_factor_title') }}"
                    description="{{ __('profile.two_factor_description') }}" />
                <x-ui.card-content>
                    @if($twoFactorEnabled)
                        <div class="flex flex-col items-start justify-start space-y-4">
                            <x-ui.alert variant="success">
                                <x-hugeicons-checkmark-badge-01 class="h-4 w-4" />
                                <x-ui.alert-title>{{ __('profile.enabled_title') }}</x-ui.alert-title>
                                <x-ui.alert-description>
                                    {{ __('profile.enabled_description') }}
                                </x-ui.alert-description>
                            </x-ui.alert>

                            {{-- Recovery Codes Card --}}
                            <div class="w-full">
                                <x-ui.card class="mt-2">
                                    <x-ui.card-header>
                                        <x-ui.card-title class="flex items-center gap-2">
                                            <x-hugeicons-square-lock-02 class="size-4" />
                                            <span>{{ __('profile.recovery_codes_title') }}</span>
                                        </x-ui.card-title>
                                        <x-ui.card-description>
                                            {{ __('profile.recovery_codes_description') }}
                                        </x-ui.card-description>
                                    </x-ui.card-header>
                                    <x-ui.card-content class="space-y-4">
                                        <div class="flex flex-col gap-3 select-none sm:flex-row sm:items-center sm:justify-between">
                                            <x-ui.button
                                                type="button"
                                                @click="toggleCodes()"
                                                class="w-fit"
                                            >
                                                <x-hugeicons-view class="size-4 mr-2" />
                                                <span x-text="codesAreVisible ? @js(__('profile.hide_recovery_codes')) : @js(__('profile.view_recovery_codes'))"></span>
                                            </x-ui.button>

                                            <form
                                                action="/{{ $adminDir }}/user/two-factor-recovery-codes"
                                                method="POST"
                                                x-show="codesAreVisible && recoveryCodes.length > 0" x-cloak
                                                x-data="{ regenerating: false }"
                                                @submit="regenerating = true"
                                            >
                                                @csrf
                                                <x-ui.button variant="secondary" type="submit" x-bind:loading="regenerating" loadingText="Regenerando...">
                                                    <x-hugeicons-refresh class="size-4 mr-2" />
                                                    <span>{{ __('profile.regenerate_codes') }}</span>
                                                </x-ui.button>
                                            </form>
                                        </div>

                                        <div
                                            x-show="codesAreVisible"
                                            x-transition x-cloak
                                            class="mt-3 space-y-3"
                                        >
                                            <div class="grid grid-cols-3 gap-3 rounded-lg bg-muted p-4 font-mono text-sm">
                                                <template x-for="(code, i) in recoveryCodes" :key="i">
                                                    <div class="select-text p-1.5 bg-background/50 rounded text-center font-medium" x-text="code"></div>
                                                </template>
                                            </div>
                                            <p class="text-xs text-muted-foreground">
                                                {{ __('profile.regenerate_warning') }}
                                            </p>
                                        </div>
                                    </x-ui.card-content>
                                </x-ui.card>
                            </div>

                            {{-- Disable 2FA Action --}}
                            <div class="pt-2">
                                <x-ui.button
                                    variant="destructive"
                                    type="button"
                                    @click="showDisableConfirm = true"
                                   
                                >
                                    <x-hugeicons-finger-access class="h-4 w-4 mr-2" />
                                    <span>{{ __('profile.disable_2fa') }}</span>
                                </x-ui.button>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-col items-start justify-start space-y-4">
                            <x-ui.alert variant="warning" class="mb-6">
                                <x-hugeicons-information-diamond class="h-4 w-4" />
                                <x-ui.alert-title>{{ __('profile.disabled_title') }}</x-ui.alert-title>
                                <x-ui.alert-description>
                                    {{ __('profile.disabled_description') }}
                                </x-ui.alert-description>
                            </x-ui.alert>

                            @if($setupInProgress)
                                <x-ui.button
                                    type="button"
                                    @click="showSetupModal = true; loadSetupData()"
                                   
                                >
                                    <x-hugeicons-finger-access class="mr-2 h-4 w-4" />
                                    <span>{{ __('profile.continue') }}</span>
                                </x-ui.button>
                            @else
                                <form x-ref="enableForm" method="POST" action="/{{ $adminDir }}/user/two-factor-authentication" @submit.prevent="enable2fa()">
                                    @csrf
                                    <x-ui.button type="submit" x-bind:loading="enabling" loadingText="Iniciando...">
                                        <x-hugeicons-finger-access class="mr-2 h-4 w-4" />
                                        <span>{{ __('profile.enable_button') }}</span>
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>

            {{-- Disable 2FA Confirmation Modal Dialog --}}
            <x-ui.alert-dialog x-model="showDisableConfirm">
                <div class="space-y-3">
                    <h3 class="text-lg font-semibold leading-none tracking-tight">
                        {{ __('profile.disable_confirm_title') }}
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        {{ __('profile.disable_confirm_description') }}
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
                    <x-ui.button variant="outline" @click="showDisableConfirm = false">
                        {{ __('profile.cancel') }}
                    </x-ui.button>

                    <form action="/{{ $adminDir }}/user/two-factor-authentication" method="POST" class="inline" x-data="{ disabling: false }" @submit="disabling = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="destructive" type="submit" x-bind:loading="disabling" loadingText="Desativando...">
                            {{ __('profile.disconnect') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.alert-dialog>

            {{-- Setup / QR Code Modal Dialog --}}
            <x-ui.dialog x-model="showSetupModal">
                <div class="sm:max-w-xl space-y-4">
                    <div class="space-y-1">
                        <h3 class="text-lg font-semibold leading-none tracking-tight">
                            {{ __('profile.two_factor_setup_title') }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ __('profile.two_factor_setup_instruction') }}
                        </p>
                    </div>

                    <form method="POST" action="/{{ $adminDir }}/user/confirmed-two-factor-authentication" class="space-y-5" x-data="{ confirming: false }" @submit="confirming = true">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-start pt-5 mt-5 border-t">
                            {{-- Coluna 1: QR Code --}}
                            <div class="flex aspect-square w-full max-w-[200px] mx-auto items-center justify-center rounded-xl border border-border/80 bg-white p-3 shadow-2xs">
                                <template x-if="qrCodeSvg">
                                    <div x-html="qrCodeSvg" class="aspect-square w-full [&_svg]:size-full"></div>
                                </template>
                                <template x-if="!qrCodeSvg">
                                    <div class="flex h-full w-full items-center justify-center">
                                        <svg class="animate-spin size-6 text-primary" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </div>
                                </template>
                            </div>

                            {{-- Coluna 2: Setup Key & Verification Code --}}
                            <div class="flex flex-col space-y-4 w-full">
                                {{-- Setup Key --}}
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium text-foreground">
                                        {{ __('profile.two_factor_setup_key') }}
                                    </label>
                                    <div class="flex h-10 w-full items-center justify-between rounded-lg border border-dashed border-border bg-background px-3 py-2">
                                        <template x-if="!manualSetupKey">
                                            <div class="flex h-full w-full items-center justify-center">
                                                <svg class="animate-spin size-4 text-muted-foreground" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                </svg>
                                            </div>
                                        </template>
                                        <template x-if="manualSetupKey">
                                            <div class="flex items-center justify-between w-full">
                                                <span class="font-mono text-sm font-semibold tracking-wider text-foreground select-all truncate" x-text="manualSetupKey"></span>
                                                <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground -mr-1"
                                                    type="button"
                                                    @click="copyKey()"
                                                   
                                                    data-tooltip="{{ __('common.copy') }}" aria-label="{{ __('common.copy') }}">
                                                    <template x-if="copied">
                                                        <x-hugeicons-checkmark-badge-01 class="h-4 w-4 text-emerald-500" />
                                                    </template>
                                                    <template x-if="!copied">
                                                        <x-hugeicons-clipboard class="h-4 w-4" />
                                                    </template>
                                                </x-ui.button>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Verification Code --}}
                                <div class="space-y-1.5">
                                    <x-ui.label for="2fa_code" class="text-sm font-medium text-foreground">
                                        {{ __('profile.two_factor_verification_code') }}
                                    </x-ui.label>
                                    <x-ui.input
                                        id="2fa_code"
                                        name="code"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        maxlength="6"
                                        x-model="code"
                                        placeholder="123456"
                                        class="h-10 text-sm font-mono tracking-widest bg-background"
                                        required
                                        autofocus />
                                    @error('code') <p class="text-xs text-destructive">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-4 border-t">
                            <x-ui.button variant="ghost" type="button" @click="showSetupModal = false" class="text-muted-foreground hover:text-foreground">
                                {{ __('common.cancel') }}
                            </x-ui.button>
                            <x-ui.button
                                type="submit"
                                x-bind:loading="confirming"
                                loadingText="Ativando..."
                                x-bind:disabled="code.length < 6"
                            >
                                {{ __('profile.two_factor_confirm') }}
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </x-ui.dialog>
        </div>
    </x-layouts.account>
</x-layouts.app>
