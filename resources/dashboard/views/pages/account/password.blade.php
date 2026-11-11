@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $sessions = $sessions ?? [];
    $passkeys = $passkeys ?? [];
    $otherSessions = array_filter($sessions, fn($s) => empty($s['is_current_device']));
@endphp

<x-layouts.app
    :title="__('profile.password_title')"
    :breadcrumbs="[
        ['title' => __('profile.password_title'), 'href' => '/' . $adminDir . '/account/password'],
    ]"
>
    <x-layouts.account current="password">
        <div
            class="space-y-6"
            x-data="{
                terminateConfirmOpen: false,
                terminateSessionId: null,
                terminateUrl: '',
                isCurrentSession: false,
                isSubmittingTerminate: false,
                terminateOthersConfirmOpen: false,

                // Passkeys state
                passkeys: @js($passkeys),
                passkeyModalOpen: false,
                passkeyName: '',
                passkeyNameError: '',
                isRegisteringPasskey: false,
                deletePasskeyConfirmOpen: false,
                passkeyToDelete: null,
                isDeletingPasskey: false,
                isSupported: true,

                init() {
                    this.isSupported = typeof window.webauthn !== 'undefined' && typeof window.webauthn.supported === 'function' && window.webauthn.supported();
                },

                confirmTerminateSession(id, isCurrent) {
                    this.terminateSessionId = id;
                    this.isCurrentSession = Boolean(isCurrent);
                    this.terminateUrl = '/{{ $adminDir }}/account/sessions/' + id;
                    this.isSubmittingTerminate = false;
                    this.terminateConfirmOpen = true;
                },

                openAddPasskey() {
                    this.passkeyName = '';
                    this.passkeyNameError = '';
                    this.passkeyModalOpen = true;
                },

                async registerPasskey() {
                    const trimmed = (this.passkeyName || '').trim();
                    if (!trimmed) {
                        this.passkeyNameError = '{{ __('validation.required', ['attribute' => __('profile.passkeys_name')]) }}';
                        return;
                    }
                    this.isRegisteringPasskey = true;
                    this.passkeyNameError = '';
                    try {
                        const optionsRes = await window.http.raw('/{{ $adminDir }}/user/passkeys/options', {
                            headers: { 'Accept': 'application/json' }
                        });
                        const resJson = await optionsRes.json();
                        const options = resJson.options;
                        if (!options) throw new Error('Opções não retornadas pelo servidor.');

                        const credential = await window.webauthn.create({ publicKey: options });

                        const saveRes = await window.http.raw('/{{ $adminDir }}/user/passkeys', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                            },
                            body: JSON.stringify({
                                name: trimmed,
                                credential: credential
                            })
                        });

                        if (saveRes.ok) {
                            window.showToast('{{ __('profile.passkeys_register_success') }}', 'success');
                            this.passkeyModalOpen = false;
                            if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                                window.Livewire.navigate(window.location.href);
                            } else {
                                window.location.reload();
                            }
                        } else {
                            const errJson = await saveRes.json();
                            throw new Error(errJson.message || 'Erro ao salvar chave.');
                        }
                    } catch(err) {
                        console.error('[Passkey register error]', err);
                        if (err.name === 'NotAllowedError') {
                            window.showToast('{{ __('profile.passkeys_register_cancelled') }}', 'destructive');
                        } else {
                            window.showToast(err.message || '{{ __('profile.passkeys_register_error') }}', 'destructive');
                        }
                    } finally {
                        this.isRegisteringPasskey = false;
                    }
                },

                confirmDeletePasskey(passkey) {
                    this.passkeyToDelete = passkey;
                    this.deletePasskeyConfirmOpen = true;
                },

                async deletePasskey() {
                    if (!this.passkeyToDelete) return;
                    this.isDeletingPasskey = true;
                    try {
                        const res = await window.http.raw('/{{ $adminDir }}/user/passkeys/' + this.passkeyToDelete.id, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                            }
                        });
                        if (res.ok) {
                            window.showToast('{{ __('profile.passkeys_delete_success') }}', 'success');
                            this.deletePasskeyConfirmOpen = false;
                            this.passkeys = this.passkeys.filter(p => p.id !== this.passkeyToDelete.id);
                        } else {
                            window.showToast('{{ __('profile.passkeys_delete_error') }}', 'destructive');
                        }
                    } catch(err) {
                        window.showToast('{{ __('profile.passkeys_delete_error') }}', 'destructive');
                    } finally {
                        this.isDeletingPasskey = false;
                    }
                }
            }"
        >
            {{-- Card 1: Atualizar Senha --}}
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="square-lock-02"
                    title="{{ __('profile.update_password') }}"
                    description="{{ __('profile.update_password_description') }}" />

                <x-ui.card-content class="space-y-6 pt-6">
                    <x-ui.alert variant="info">
                        <x-hugeicons-information-diamond class="h-4 w-4" />
                        <x-ui.alert-title>{{ __('profile.password_alert_title') }}</x-ui.alert-title>
                        <x-ui.alert-description>
                            {{ __('profile.password_alert_description') }}
                        </x-ui.alert-description>
                    </x-ui.alert>

                    <form method="POST" action="/{{ $adminDir }}/account/password" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-2">
                            <x-ui.label for="current_password">
                                {{ __('profile.current_password') }}
                            </x-ui.label>
                            <x-ui.input
                                id="current_password"
                                name="current_password"
                                type="password"
                                class="mt-1 block w-full"
                                autocomplete="current-password"
                                placeholder="{{ __('profile.current_password') }}"
                                required />
                            @error('current_password') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-2">
                            <x-ui.label for="password">
                                {{ __('profile.new_password') }}
                            </x-ui.label>
                            <x-ui.input
                                id="password"
                                name="password"
                                type="password"
                                class="mt-1 block w-full"
                                autocomplete="new-password"
                                placeholder="{{ __('profile.new_password') }}"
                                required />
                            @error('password') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-2">
                            <x-ui.label for="password_confirmation">
                                {{ __('profile.confirm_password') }}
                            </x-ui.label>
                            <x-ui.input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                class="mt-1 block w-full"
                                autocomplete="new-password"
                                placeholder="{{ __('profile.confirm_password') }}"
                                required />
                            @error('password_confirmation') <p class="text-xs text-destructive mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center gap-4 pt-2">
                            <x-ui.button type="submit" data-test="update-password-button" x-bind:loading="submitting" loadingText="Salvando...">
                                <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                                <span>{{ __('profile.save_changes') }}</span>
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 2: Chaves de Acesso (Passkeys) --}}
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="key-01"
                    title="{{ __('profile.passkeys_title') }}"
                    description="{{ __('profile.passkeys_description') }}"
                >
                    <x-slot:action>
                        <template x-if="isSupported">
                            <x-ui.button
                                type="button"
                                size="sm"
                                @click="openAddPasskey()"
                                class="shrink-0"
                            >
                                <x-hugeicons-plus-sign class="h-4 w-4 mr-2" />
                                <span>{{ __('profile.passkeys_add') }}</span>
                            </x-ui.button>
                        </template>
                    </x-slot:action>
                </x-ui.card-head>

                <x-ui.card-content class="space-y-4 pt-6">
                    <template x-if="!isSupported">
                        <x-ui.alert variant="destructive">
                            <x-hugeicons-alert-circle class="h-4 w-4" />
                            <x-ui.alert-title>{{ __('profile.passkeys_not_supported_title') }}</x-ui.alert-title>
                            <x-ui.alert-description>
                                {{ __('profile.passkeys_not_supported') }}
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </template>

                    {{-- List of Registered Passkeys --}}
                    <template x-if="passkeys && passkeys.length > 0">
                        <div class="grid gap-3">
                            <template x-for="pk in passkeys" :key="pk.id">
                                <div class="p-4 flex items-center justify-between gap-4 rounded-xl border border-border/70 hover:border-border transition-colors bg-card">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="h-10 w-10 shrink-0 rounded-lg bg-primary/10 text-primary flex items-center justify-center border border-primary/20">
                                            <x-hugeicons-key-01 class="h-5 w-5" />
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-semibold text-sm text-foreground truncate" x-text="pk.name"></span>
                                                <x-ui.badge variant="outline">
                                                    WebAuthn
                                                </x-ui.badge>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground mt-0.5">
                                                <span>
                                                    {{ __('profile.passkeys_created') }}:
                                                    <span x-text="pk.created_at || pk.created_at_formatted"></span>
                                                </span>
                                                <span>•</span>
                                                <span>
                                                    {{ __('profile.passkeys_last_used') }}:
                                                    <span x-text="pk.last_used_at || '{{ __('profile.passkeys_never_used') }}'"></span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="text-muted-foreground hover:text-destructive hover:bg-destructive/10 shrink-0 w-8"
                                        data-tooltip="{{ __('profile.passkeys_delete') }}" aria-label="{{ __('profile.passkeys_delete') }}"
                                        @click="confirmDeletePasskey(pk)"
                                    >
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </x-ui.button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!passkeys || passkeys.length === 0">
                        <div class="rounded-xl border border-dashed border-border/80 p-8 text-center bg-muted/10">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground mb-3">
                                <x-hugeicons-key-01 class="h-6 w-6 stroke-1" />
                            </div>
                            <p class="text-sm font-medium text-foreground">
                                {{ __('profile.passkeys_empty') }}
                            </p>
                        </div>
                    </template>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 3: Dispositivos Conectados --}}
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="computer"
                    title="{{ __('profile.sessions_title') }}"
                    description="{{ __('profile.sessions_description') }}"
                >
                    <x-slot:action>
                        @if(count($otherSessions) > 0)
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="terminateOthersConfirmOpen = true"
                                class="shrink-0 text-muted-foreground hover:text-destructive hover:border-destructive/40"
                            >
                                <x-hugeicons-logout-01 class="h-4 w-4 mr-2" />
                                <span>{{ __('profile.sessions_terminate_others') }}</span>
                            </x-ui.button>
                        @endif
                    </x-slot:action>
                </x-ui.card-head>

                <x-ui.card-content class="space-y-3 pt-6">
                    @if(count($sessions) > 0)
                        <div class="grid gap-3">
                            @foreach($sessions as $session)
                                @php
                                    $isCurrent = !empty($session['is_current_device']);
                                    $deviceType = strtolower($session['device_type'] ?? 'desktop');
                                    $deviceIcon = match($deviceType) {
                                        'mobile' => 'smart-phone-01',
                                        'tablet' => 'tablet-01',
                                        'desktop' => 'computer',
                                        default => 'laptop',
                                    };
                                @endphp

                                <div
                                    @class([
                                        'flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl border transition-colors',
                                        'border-primary/30 bg-primary/5 dark:bg-primary/10' => $isCurrent,
                                        'border-border/70 hover:border-border bg-card dark:bg-neutral-900/40' => !$isCurrent,
                                    ])
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            @class([
                                                'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border',
                                                'bg-primary/10 text-primary border-primary/20' => $isCurrent,
                                                'bg-muted text-muted-foreground border-border/80' => !$isCurrent,
                                            ])
                                        >
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($deviceIcon)" class="h-5 w-5" />
                                        </div>

                                        <div class="flex flex-col min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-sm text-foreground truncate">
                                                    {{ $session['platform'] ?? 'Desconhecido' }} • {{ $session['browser'] ?? 'Navegador' }}
                                                </span>
                                                @if($isCurrent)
                                                    <x-ui.badge variant="success">
                                                        {{ __('profile.sessions_current_device') }}
                                                    </x-ui.badge>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground mt-1">
                                                <span class="flex items-center gap-1">
                                                    <x-hugeicons-globe-02 class="h-3.5 w-3.5 shrink-0" />
                                                    {{ $session['ip_address'] ?? '127.0.0.1' }}
                                                </span>
                                                <span>•</span>
                                                <span class="flex items-center gap-1">
                                                    <x-hugeicons-clock-01 class="h-3.5 w-3.5 shrink-0" />
                                                    {{ $isCurrent ? 'Agora mesmo' : ($session['last_active'] ?? 'Recente') }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="confirmTerminateSession('{{ $session['id'] }}', {{ $isCurrent ? 'true' : 'false' }})"
                                            class="hover:text-destructive/80 hover:border-destructive/40"
                                        >
                                            <x-hugeicons-logout-01 class="h-4 w-4 mr-2" />
                                            <span>{{ __('profile.sessions_terminate') }}</span>
                                        </x-ui.button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-border/80 p-8 text-center bg-muted/10">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground mb-3">
                                <x-hugeicons-computer class="h-6 w-6 stroke-1" />
                            </div>
                            <p class="text-sm font-medium text-foreground">
                                {{ __('profile.sessions_empty') }}
                            </p>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>

            {{-- Passkey Add Dialog --}}
            <x-ui.dialog x-model="passkeyModalOpen">
                <form @submit.prevent="registerPasskey()" class="space-y-4">
                    <div class="space-y-1">
                        <h3 class="text-lg font-semibold leading-none tracking-tight">
                            {{ __('profile.passkeys_add_dialog_title') }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ __('profile.passkeys_add_dialog_desc') }}
                        </p>
                    </div>

                    <div class="space-y-2 pt-2">
                        <x-ui.label for="passkey_name">
                            {{ __('profile.passkeys_name') }}
                        </x-ui.label>
                        <x-ui.input
                            id="passkey_name"
                            type="text"
                            x-model="passkeyName"
                            :placeholder="__('views.account_password.e_g_personal_laptop')"
                            required
                            autofocus />
                        <template x-if="passkeyNameError">
                            <p class="text-xs text-destructive font-medium" x-text="passkeyNameError"></p>
                        </template>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4">
                        <x-ui.button type="button" variant="outline" @click="passkeyModalOpen = false" x-bind:disabled="isRegisteringPasskey">
                            {{ __('common.cancel') }}
                        </x-ui.button>
                        <x-ui.button type="submit" x-bind:loading="isRegisteringPasskey" loadingText="Aguardando Biometria...">
                            <x-hugeicons-key-01 class="h-4 w-4 mr-2" />
                            <span>{{ __('profile.passkeys_register_btn') }}</span>
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.dialog>

            {{-- Passkey Delete Confirm Dialog --}}
            <x-ui.alert-dialog x-model="deletePasskeyConfirmOpen">
                <div class="space-y-3">
                    <h3 class="text-lg font-semibold leading-none tracking-tight">
                        {{ __('profile.passkeys_delete_confirm_title') }}
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        {{ __('profile.passkeys_delete_confirm_desc') }}
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
                    <x-ui.button type="button" variant="outline" @click="deletePasskeyConfirmOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <x-ui.button variant="destructive" type="button" @click="deletePasskey()" x-bind:loading="isDeletingPasskey" loadingText="Excluindo...">
                        {{ __('common.delete') }}
                    </x-ui.button>
                </div>
            </x-ui.alert-dialog>

            {{-- Disconnect Single Session Modal Dialog --}}
            <x-ui.alert-dialog x-model="terminateConfirmOpen">
                <div class="space-y-3">
                    <h3 class="text-lg font-semibold leading-none tracking-tight">
                        {{ __('profile.sessions_terminate_confirm_title') }}
                    </h3>
                    <template x-if="isCurrentSession">
                        <p class="text-sm text-muted-foreground">
                            {{ __('profile.sessions_terminate_current_warning') }}
                        </p>
                    </template>
                    <template x-if="!isCurrentSession">
                        <p class="text-sm text-muted-foreground">
                            {{ __('profile.sessions_terminate_confirm_description') }}
                        </p>
                    </template>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
                    <x-ui.button type="button" variant="outline" @click="terminateConfirmOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>

                    <form :action="terminateUrl" method="POST" class="inline" @submit="isSubmittingTerminate = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="destructive" type="submit" x-bind:loading="isSubmittingTerminate" loadingText="Desconectando...">
                            {{ __('profile.sessions_terminate') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.alert-dialog>

            {{-- Disconnect All Other Sessions Modal Dialog --}}
            <x-ui.alert-dialog x-model="terminateOthersConfirmOpen">
                <div class="space-y-3">
                    <h3 class="text-lg font-semibold leading-none tracking-tight">
                        {{ __('profile.sessions_terminate_others_confirm_title') }}
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        {{ __('profile.sessions_terminate_others_confirm_description') }}
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
                    <x-ui.button type="button" variant="outline" @click="terminateOthersConfirmOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>

                    <form action="/{{ $adminDir }}/account/sessions" method="POST" class="inline" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="destructive" type="submit" x-bind:loading="submitting" loadingText="Desconectando...">
                            {{ __('profile.sessions_terminate_others') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.alert-dialog>
        </div>
    </x-layouts.account>
</x-layouts.app>
