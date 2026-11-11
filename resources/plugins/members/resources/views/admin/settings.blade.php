@props([
    'settings' => [],
])

@php
    $allowRegistration = (bool) ($settings['allow_registration'] ?? true);
    $requireEmailVerification = (bool) ($settings['require_email_verification'] ?? false);
    $defaultActive = (bool) ($settings['default_active'] ?? true);
    $enableCaptchaLogin = (bool) ($settings['enable_captcha_login'] ?? true);
    $enableCaptchaRegister = (bool) ($settings['enable_captcha_register'] ?? true);
    $enableCaptchaForgotPassword = (bool) ($settings['enable_captcha_forgot_password'] ?? true);
@endphp

<x-layouts.system-settings
    :breadcrumbs="[
        ['title' => __('common.sidebar.settings'), 'href' => route('settings.index')],
        ['title' => trans_fb('members.settings_title', 'Configurações de Membros'), 'href' => '#'],
    ]"
>
        <div class="space-y-6">
            <x-heading
                variant="xsmall"
                :title="trans_fb('members.settings_title', 'Configurações de Membros')"
                :description="trans_fb('members.settings_subtitle', 'Controle de cadastro, segurança e verificação de membros')" />

            <form
                method="POST"
                action="{{ route('settings.members.update') }}"
                class="space-y-6"
                x-data="{
                    allowRegistration: @js(old('allow_registration', $allowRegistration ? 1 : 0)),
                    requireEmailVerification: @js(old('require_email_verification', $requireEmailVerification ? 1 : 0)),
                    defaultActive: @js(old('default_active', $defaultActive ? 1 : 0)),
                    enableCaptchaLogin: @js(old('enable_captcha_login', $enableCaptchaLogin ? 1 : 0)),
                    enableCaptchaRegister: @js(old('enable_captcha_register', $enableCaptchaRegister ? 1 : 0)),
                    enableCaptchaForgotPassword: @js(old('enable_captcha_forgot_password', $enableCaptchaForgotPassword ? 1 : 0))
                }"
            >
                @csrf
                @method('PUT')

                {{-- Registration Policies --}}
                <x-ui.card>
                    <x-card-head
                        icon="user-check-01"
                        :title="trans_fb('members.policies_title', 'Políticas de Cadastro e Acesso')"
                        :description="trans_fb('members.policies_desc', 'Controle se novos usuários podem se registrar e como as novas contas são tratadas.')" />
                    <x-ui.card-content class="space-y-4">
                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="allow_registration" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.allow_registration', 'Permitir Novos Cadastros Públicos') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.allow_registration_desc', 'Quando desabilitado, a rota /register será bloqueada para visitantes.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="allow_registration"
                                name="allow_registration"
                                value="1"
                                :checked="$allowRegistration"
                                x-model="allowRegistration" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="default_active" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.default_active', 'Ativação Automática de Novos Membros') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.default_active_desc', 'Se desabilitado, novas contas serão criadas com status \"Inativo\" aguardando aprovação manual.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="default_active"
                                name="default_active"
                                value="1"
                                :checked="$defaultActive"
                                x-model="defaultActive" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="require_email_verification" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.require_email_verification', 'Exigir Verificação de E-mail') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.require_email_verification_desc', 'Obriga o membro a confirmar seu endereço de e-mail para desbloquear o portal.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="require_email_verification"
                                name="require_email_verification"
                                value="1"
                                :checked="$requireEmailVerification"
                                x-model="requireEmailVerification" />
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Security & Captcha --}}
                <x-ui.card>
                    <x-card-head
                        icon="shield-key"
                        :title="trans_fb('members.security_title', 'Segurança & Captcha')"
                        :description="trans_fb('members.security_desc', 'Habilite proteção contra bots nas telas de login, registro e recuperação de senha.')" />
                    <x-ui.card-content class="space-y-4">
                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="enable_captcha_login" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.enable_captcha_login', 'Captcha no Login de Membros') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.enable_captcha_login_desc', 'Exigir validação de captcha na rota /login.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="enable_captcha_login"
                                name="enable_captcha_login"
                                value="1"
                                :checked="$enableCaptchaLogin"
                                x-model="enableCaptchaLogin" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="enable_captcha_register" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.enable_captcha_register', 'Captcha no Cadastro de Membros') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.enable_captcha_register_desc', 'Exigir validação de captcha na rota /register.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="enable_captcha_register"
                                name="enable_captcha_register"
                                value="1"
                                :checked="$enableCaptchaRegister"
                                x-model="enableCaptchaRegister" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                            <div class="space-y-0.5">
                                <label for="enable_captcha_forgot_password" class="text-sm font-semibold cursor-pointer">
                                    {{ trans_fb('members.enable_captcha_forgot_password', 'Captcha na Recuperação de Senha') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ trans_fb('members.enable_captcha_forgot_password_desc', 'Exigir validação de captcha na rota /forgot-password.') }}
                                </p>
                            </div>
                            <x-ui.switch
                                id="enable_captcha_forgot_password"
                                name="enable_captcha_forgot_password"
                                value="1"
                                :checked="$enableCaptchaForgotPassword"
                                x-model="enableCaptchaForgotPassword" />
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Save Button --}}
                <div class="flex items-center gap-2">
                    <x-ui.button type="submit">
                        <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                        {{ trans_fb('settings.save_changes', 'Salvar Alterações') }}
                    </x-ui.button>
                </div>
            </form>
        </div>
</x-layouts.system-settings>
