{{-- ==================== TAB 1: CONFIGURAÇÃO DE ENVIO ==================== --}}
<div x-show="activeTab === 'configuration'" class="space-y-6">
    <form method="POST" action="/{{ $adminDir }}/settings/mail/config" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="driver" x-model="driver" />

        {{-- Driver Selection Card --}}
        <x-ui.card>
            <x-ui.card-head
                icon="database-01"
                title="{{ __('settings.mail_driver') }}"
                description="{{ __('settings.mail_driver_desc') }}"
            >
                <x-slot:actions>
                    <x-ui.badge variant="success" x-show="isConfigured(driver)">
                        <x-hugeicons-checkmark-badge-01 />
                        <span>{{ __('settings.configured') }}</span>
                    </x-ui.badge>
                    <x-ui.badge variant="warning" x-show="!isConfigured(driver)">
                        <x-hugeicons-alert-02 />
                        <span>{{ __('settings.not_configured') }}</span>
                    </x-ui.badge>
                </x-slot:actions>
            </x-ui.card-head>
            <x-ui.card-content class="space-y-6">
                {{-- Driver Cards Grid --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                    {{-- SMTP --}}
                    <button
                        type="button"
                        @click="driver = 'smtp'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'smtp' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'smtp'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'smtp' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <x-hugeicons-database-01 class="h-5 w-5" />
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_smtp') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_smtp_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('smtp') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('smtp') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('smtp') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- Mailgun --}}
                    <button
                        type="button"
                        @click="driver = 'mailgun'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'mailgun' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'mailgun'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'mailgun' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <svg fill="#F06B66" role="img" viewBox="0 0 24 24" class="size-5">
                                <path d="M11.837 0c6.602 0 11.984 5.381 11.984 11.994-.017 2.99-3.264 4.84-5.844 3.331a3.805 3.805 0 0 1-.06-.035l-.055-.033-.022.055c-2.554 4.63-9.162 4.758-11.894.232-2.732-4.527.46-10.313 5.746-10.416a6.868 6.868 0 0 1 7.002 6.866 1.265 1.265 0 0 0 2.52 0c0-5.18-4.197-9.38-9.377-9.387C4.611 2.594.081 10.41 3.683 16.673c3.238 5.632 11.08 6.351 15.289 1.402l1.997 1.686A11.95 11.95 0 0 1 11.837 24C2.6 23.72-2.87 13.543 1.992 5.684A12.006 12.006 0 0 1 11.837 0Zm0 7.745c-3.276-.163-5.5 3.281-4.003 6.2a4.26 4.26 0 0 0 4.014 2.31c3.276-.171 5.137-3.824 3.35-6.575a4.26 4.26 0 0 0-3.36-1.935Zm0 2.53c1.324 0 2.152 1.433 1.49 2.58a1.72 1.72 0 0 1-1.49.86 1.72 1.72 0 1 1 0-3.44Z" />
                            </svg>
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_mailgun') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_mailgun_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('mailgun') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('mailgun') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('mailgun') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- Resend --}}
                    <button
                        type="button"
                        @click="driver = 'resend'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'resend' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'resend'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'resend' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <svg viewBox="0 0 1800 1800" fill="none" class="size-5">
                                <path d="M1000.46 450C1174.77 450 1278.43 553.669 1278.43 691.282C1278.43 828.896 1174.77 932.563 1000.46 932.563H912.382L1350 1350H1040.82L707.794 1033.48C683.944 1011.47 672.936 985.781 672.935 963.765C672.935 932.572 694.959 905.049 737.161 893.122L908.712 847.244C973.85 829.812 1018.81 779.353 1018.81 713.298C1018.8 632.567 952.745 585.78 871.095 585.78H450V450H1000.46Z" fill="currentColor" />
                            </svg>
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_resend') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_resend_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('resend') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('resend') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('resend') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- Brevo --}}
                    <button
                        type="button"
                        @click="driver = 'brevo'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'brevo' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'brevo'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'brevo' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <svg fill="#0B996E" role="img" viewBox="0 0 24 24" class="size-5">
                                <path d="M12 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0zM7.2 4.8h5.747c2.34 0 3.895 1.406 3.895 3.516 0 1.022-.348 1.862-1.09 2.588C17.189 11.812 18 13.22 18 14.785c0 2.86-2.64 5.016-6.164 5.016H7.199v-15zm2.085 1.952v5.537h.07c.233-.432.858-.796 2.249-1.226 2.039-.659 3.037-1.52 3.037-2.655 0-.998-.766-1.656-1.924-1.656H9.285zm4.87 5.266c-.766.385-1.67.748-2.76 1.11-1.229.387-2.11 1.386-2.11 2.407v2.315h2.365c2.387 0 4.149-1.34 4.149-3.155 0-1.067-.625-2.087-1.645-2.677z" />
                            </svg>
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_brevo') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_brevo_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('brevo') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('brevo') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('brevo') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- SendGrid --}}
                    <button
                        type="button"
                        @click="driver = 'sendgrid'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'sendgrid' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'sendgrid'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'sendgrid' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <svg viewBox="0 0 64 64" class="size-5">
                                <g transform="translate(0 .047) scale(.93704)" fill="#e31e26">
                                    <path d="M34.1 0C15.3 0 0 15.3 0 34.1s15.3 34.1 34.1 34.1C53 68.3 68.3 53 68.3 34.1S53 0 34.1 0zm0 59.3C20.3 59.3 9 48 9 34.1 9 20.3 20.3 9 34.1 9 48 9 59.3 20.3 59.3 34.1 59.3 48 48 59.3 34.1 59.3z" />
                                    <circle cx="42.6" cy="25.6" r="7.1" />
                                    <circle cx="42.6" cy="42.6" r="7.1" />
                                    <circle cx="25.6" cy="42.6" r="7.1" />
                                    <circle cx="25.6" cy="25.6" r="7.1" />
                                </g>
                            </svg>
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_sendgrid') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_sendgrid_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('sendgrid') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('sendgrid') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('sendgrid') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- Amazon SES --}}
                    <button
                        type="button"
                        @click="driver = 'ses'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'ses' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'ses'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'ses' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <svg viewBox="0 0 304 182" class="size-5">
                                <path fill="currentColor" d="m86 66 2 9c0 3 1 5 3 8v2l-1 3-7 4-2 1-3-1-4-5-3-6c-8 9-18 14-29 14-9 0-16-3-20-8-5-4-8-11-8-19s3-15 9-20c6-6 14-8 25-8a79 79 0 0 1 22 3v-7c0-8-2-13-5-16-3-4-8-5-16-5l-11 1a80 80 0 0 0-14 5h-2c-1 0-2-1-2-3v-5l1-3c0-1 1-2 3-2l12-5 16-2c12 0 20 3 26 8 5 6 8 14 8 25v32zM46 82l10-2c4-1 7-4 10-7l3-6 1-9v-4a84 84 0 0 0-19-2c-6 0-11 1-15 4-3 2-4 6-4 11s1 8 3 11c3 2 6 4 11 4zm80 10-4-1-2-3-23-78-1-4 2-2h10l4 1 2 4 17 66 15-66 2-4 4-1h8l4 1 2 4 16 67 17-67 2-4 4-1h9c2 0 3 1 3 2v2l-1 2-24 78-2 4-4 1h-9l-4-1-1-4-16-65-15 64-2 4-4 1h-9zm129 3a66 66 0 0 1-27-6l-3-3-1-2v-5c0-2 1-3 2-3h2l3 1a54 54 0 0 0 23 5c6 0 11-2 14-4 4-2 5-5 5-9l-2-7-10-5-15-5c-7-2-13-6-16-10a24 24 0 0 1 5-34l10-5a44 44 0 0 1 20-2 110 110 0 0 1 12 3l4 2 3 2 1 4v4c0 3-1 4-2 4l-4-2c-6-2-12-3-19-3-6 0-11 0-14 2s-4 5-4 9c0 3 1 5 3 7s5 4 11 6l14 4c7 3 12 6 15 10s5 9 5 14l-3 12-7 8c-3 3-7 5-11 6l-14 2z" />
                                <path d="M274 144A220 220 0 0 1 4 124c-4-3-1-6 2-4a300 300 0 0 0 263 16c5-2 10 4 5 8z" fill="#f90" />
                                <path d="M287 128c-4-5-28-3-38-1-4 0-4-3-1-5 19-13 50-9 53-5 4 5-1 36-18 51-3 2-6 1-5-2 5-10 13-33 9-38z" fill="#f90" />
                            </svg>
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_ses') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_ses_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('ses') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('ses') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('ses') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>

                    {{-- Sendmail --}}
                    <button
                        type="button"
                        @click="driver = 'sendmail'"
                        class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                        :class="driver === 'sendmail' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                    >
                        <div x-show="driver === 'sendmail'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                        </div>
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                            :class="driver === 'sendmail' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
                        >
                            <x-hugeicons-terminal class="h-5 w-5" />
                        </div>
                        <div class="font-semibold text-sm text-foreground mb-1">
                            {{ __('settings.driver_sendmail') }}
                        </div>
                        <p class="text-xs text-muted-foreground line-clamp-2">
                            {{ __('settings.driver_sendmail_desc') }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-1 text-[10px] font-medium" :class="isConfigured('sendmail') ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isConfigured('sendmail') ? 'bg-emerald-500' : 'bg-muted-foreground/50'"></span>
                            <span x-text="isConfigured('sendmail') ? @js(__('client.configured')) : @js(__('client.not_configured'))"></span>
                        </div>
                    </button>
                </div>

                {{-- ==================== CREDENCIAIS ESPECÍFICAS ==================== --}}
                <div class="pt-4 border-t space-y-4">
                    {{-- SMTP --}}
                    <div x-show="driver === 'smtp'" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-2 md:col-span-2">
                                <x-ui.label for="smtp_host">{{ __('settings.smtp_host') }}</x-ui.label>
                                <x-ui.input id="smtp_host" name="smtp_host" value="{{ $smtpHost }}" x-model="smtpHost" placeholder="smtp.mailgun.org" />
                            </div>
                            <div class="space-y-2">
                                <x-ui.label for="smtp_port">{{ __('settings.smtp_port') }}</x-ui.label>
                                <x-ui.input id="smtp_port" name="smtp_port" type="number" value="{{ $smtpPort }}" x-model="smtpPort" placeholder="587" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-2">
                                <x-ui.label for="smtp_encryption">{{ __('settings.smtp_encryption') }}</x-ui.label>
                                <x-ui.combobox
                                    id="smtp_encryption"
                                    name="smtp_encryption"
                                    value="{{ $smtpEncryption }}"
                                    :options="$encryptionOptions"
                                    :searchable="false" />
                            </div>
                            <div class="space-y-2">
                                <x-ui.label for="smtp_username">{{ __('settings.smtp_username') }}</x-ui.label>
                                <x-ui.input id="smtp_username" name="smtp_username" value="{{ $smtpUsername }}" placeholder="postmaster@dominio.com" />
                            </div>
                            <div class="space-y-2">
                                <x-ui.label for="smtp_password">{{ __('settings.smtp_password') }}</x-ui.label>
                                <div class="relative">
                                    <x-ui.input
                                        id="smtp_password"
                                        name="smtp_password"
                                        value="{{ $smtpPassword }}"
                                        x-bind:type="showSmtpPassword ? 'text' : 'password'"
                                        placeholder="{{ $hasSmtpPassword ? '••••••••' : 'Senha SMTP' }}"
                                        class="pr-10" />
                                    <button
                                        type="button"
                                        @click="showSmtpPassword = !showSmtpPassword"
                                        class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                    >
                                        <span x-show="showSmtpPassword" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showSmtpPassword"><x-hugeicons-view class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <x-ui.label for="smtp_local_domain">{{ __('settings.smtp_local_domain') }}</x-ui.label>
                            <x-ui.input id="smtp_local_domain" name="smtp_local_domain" value="{{ $smtpLocalDomain }}" placeholder="meusite.com.br" />
                        </div>
                    </div>

                    {{-- Mailgun --}}
                    <div x-show="driver === 'mailgun'" x-cloak class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <x-ui.label for="mailgun_domain">{{ __('settings.mailgun_domain') }}</x-ui.label>
                                <x-ui.input id="mailgun_domain" name="mailgun_domain" value="{{ $mailgunDomain }}" x-model="mailgunDomain" placeholder="mg.meusite.com" />
                            </div>
                            <div class="space-y-2">
                                <x-ui.label for="mailgun_secret">{{ __('settings.mailgun_secret') }}</x-ui.label>
                                <div class="relative">
                                    <x-ui.input
                                        id="mailgun_secret"
                                        name="mailgun_secret"
                                        value="{{ $mailgunSecret }}"
                                        x-bind:type="showMailgunSecret ? 'text' : 'password'"
                                        placeholder="{{ $hasMailgunSecret ? '••••••••' : 'key-xxxxxxxxxxxxxxxx' }}"
                                        class="pr-10" />
                                    <button
                                        type="button"
                                        @click="showMailgunSecret = !showMailgunSecret"
                                        class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                    >
                                        <span x-show="showMailgunSecret" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showMailgunSecret"><x-hugeicons-view class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <x-ui.label for="mailgun_endpoint">{{ __('settings.mailgun_endpoint') }}</x-ui.label>
                            <x-ui.input id="mailgun_endpoint" name="mailgun_endpoint" value="{{ $mailgunEndpoint }}" placeholder="api.mailgun.net" />
                        </div>
                    </div>

                    {{-- Resend --}}
                    <div x-show="driver === 'resend'" x-cloak class="space-y-4">
                        <div class="space-y-2">
                            <x-ui.label for="resend_api_key">{{ __('settings.resend_api_key') }}</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="resend_api_key"
                                    name="resend_api_key"
                                    value="{{ $resendApiKey }}"
                                    x-bind:type="showResendApiKey ? 'text' : 'password'"
                                    placeholder="{{ $hasResendApiKey ? '••••••••' : 're_xxxxxxxxxxxxxxxxx' }}"
                                    class="pr-10" />
                                <button
                                    type="button"
                                    @click="showResendApiKey = !showResendApiKey"
                                    class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                >
                                    <span x-show="showResendApiKey" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showResendApiKey"><x-hugeicons-view class="h-4 w-4" /></span>
                                </button>
                            </div>
                            <x-ui.alert variant="info">
                                <x-hugeicons-information-diamond class="h-4 w-4 shrink-0" />
                                <x-ui.alert-description class="text-xs flex items-center justify-between gap-2 flex-wrap">
                                    <span>{{ __('settings.resend_api_key_help') }}</span>
                                    <a href="https://resend.com/api-keys" target="_blank" rel="noreferrer" class="font-medium underline hover:text-foreground text-[11px]">
                                        resend.com/api-keys &rarr;
                                    </a>
                                </x-ui.alert-description>
                            </x-ui.alert>
                        </div>
                    </div>

                    {{-- Brevo --}}
                    <div x-show="driver === 'brevo'" x-cloak class="space-y-4">
                        <div class="space-y-2">
                            <x-ui.label for="brevo_key">{{ __('settings.brevo_key') }}</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="brevo_key"
                                    name="brevo_key"
                                    value="{{ $brevoKey }}"
                                    x-bind:type="showBrevoKey ? 'text' : 'password'"
                                    placeholder="{{ $hasBrevoKey ? '••••••••' : 'xkeysib-xxxxxxxxxxxx' }}"
                                    class="pr-10" />
                                <button
                                    type="button"
                                    @click="showBrevoKey = !showBrevoKey"
                                    class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                >
                                    <span x-show="showBrevoKey" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showBrevoKey"><x-hugeicons-view class="h-4 w-4" /></span>
                                </button>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <x-ui.label for="brevo_login">{{ __('settings.brevo_login') }}</x-ui.label>
                            <x-ui.input id="brevo_login" name="brevo_login" value="{{ $brevoLogin }}" placeholder="email@conta-brevo.com" />
                        </div>
                        <x-ui.alert variant="info">
                            <x-hugeicons-information-diamond class="h-4 w-4 shrink-0" />
                            <x-ui.alert-description class="text-xs flex items-center justify-between gap-2 flex-wrap">
                                <span>{{ __('settings.brevo_key_help') }}</span>
                                <a href="https://app.brevo.com/settings/keys/smtp" target="_blank" rel="noreferrer" class="font-medium underline hover:text-foreground text-[11px]">
                                    app.brevo.com/settings/keys/smtp &rarr;
                                </a>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </div>

                    {{-- SendGrid --}}
                    <div x-show="driver === 'sendgrid'" x-cloak class="space-y-4">
                        <div class="space-y-2">
                            <x-ui.label for="sendgrid_api_key">{{ __('settings.sendgrid_api_key') }}</x-ui.label>
                            <div class="relative">
                                <x-ui.input
                                    id="sendgrid_api_key"
                                    name="sendgrid_api_key"
                                    value="{{ $sendgridApiKey }}"
                                    x-bind:type="showSendgridApiKey ? 'text' : 'password'"
                                    placeholder="{{ $hasSendgridApiKey ? '••••••••' : 'SG.xxxxxxxxxxxx' }}"
                                    class="pr-10" />
                                <button
                                    type="button"
                                    @click="showSendgridApiKey = !showSendgridApiKey"
                                    class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                >
                                    <span x-show="showSendgridApiKey" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showSendgridApiKey"><x-hugeicons-view class="h-4 w-4" /></span>
                                </button>
                            </div>
                            <x-ui.alert variant="info">
                                <x-hugeicons-information-diamond class="h-4 w-4 shrink-0" />
                                <x-ui.alert-description class="text-xs flex items-center justify-between gap-2 flex-wrap">
                                    <span>{{ __('settings.sendgrid_api_key_help') }}</span>
                                    <a href="https://app.sendgrid.com/settings/api_keys" target="_blank" rel="noreferrer" class="font-medium underline hover:text-foreground text-[11px]">
                                        app.sendgrid.com/settings/api_keys &rarr;
                                    </a>
                                </x-ui.alert-description>
                            </x-ui.alert>
                        </div>
                    </div>

                    {{-- Sendmail --}}
                    <div x-show="driver === 'sendmail'" x-cloak class="space-y-4">
                        <div class="space-y-2">
                            <x-ui.label for="sendmail_path">{{ __('settings.sendmail_path') }}</x-ui.label>
                            <x-ui.input id="sendmail_path" name="sendmail_path" value="{{ $sendmailPath }}" x-model="sendmailPath" placeholder="/usr/sbin/sendmail -bs -i" />
                        </div>
                    </div>

                    {{-- Amazon SES --}}
                    <div x-show="driver === 'ses'" x-cloak class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <x-ui.label for="ses_key">{{ __('settings.ses_key') }}</x-ui.label>
                                <x-ui.input id="ses_key" name="ses_key" value="{{ $sesKey }}" placeholder="AKIAIOSFODNN7EXAMPLE" />
                            </div>
                            <div class="space-y-2">
                                <x-ui.label for="ses_secret">{{ __('settings.ses_secret') }}</x-ui.label>
                                <div class="relative">
                                    <x-ui.input
                                        id="ses_secret"
                                        name="ses_secret"
                                        value="{{ $sesSecret }}"
                                        x-bind:type="showSesSecret ? 'text' : 'password'"
                                        placeholder="{{ $hasSesSecret ? '••••••••' : 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY' }}"
                                        class="pr-10" />
                                    <button
                                        type="button"
                                        @click="showSesSecret = !showSesSecret"
                                        class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                    >
                                        <span x-show="showSesSecret" x-cloak><x-hugeicons-view-off class="h-4 w-4" /></span><span x-show="!showSesSecret"><x-hugeicons-view class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <x-ui.label for="ses_region">{{ __('settings.ses_region') }}</x-ui.label>
                            <x-ui.combobox
                                id="ses_region"
                                name="ses_region"
                                value="{{ $sesRegion }}"
                                :options="$awsRegions"
                                :searchable="true" />
                        </div>
                    </div>
                </div>
            </x-ui.card-content>
        </x-ui.card>

        {{-- Sender Details Card --}}
        <x-ui.card>
            <x-ui.card-head
                icon="mail-send-01"
                title="{{ __('settings.sender_details') }}"
                description="{{ __('settings.sender_details_desc') }}" />
            <x-ui.card-content class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <x-ui.label for="sender_name">{{ __('settings.sender_name') }}</x-ui.label>
                        <x-ui.input id="sender_name" name="sender_name" value="{{ $senderName }}" required :placeholder="__('views.settings_mail_partials_config_tab.my_store_platform')" />
                    </div>
                    <div class="space-y-2">
                        <x-ui.label for="sender_email">{{ __('settings.sender_email') }}</x-ui.label>
                        <x-ui.input id="sender_email" name="sender_email" type="email" value="{{ $senderEmail }}" required placeholder="contato@meudominio.com" />
                        <p class="text-[0.8rem] text-muted-foreground">
                            {{ __('settings.sender_email_help') }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2">
                    <x-ui.label for="reply_to_email">{{ __('settings.reply_to_email') }}</x-ui.label>
                    <x-ui.input id="reply_to_email" name="reply_to_email" type="email" value="{{ $replyToEmail }}" placeholder="suporte@meudominio.com" />
                </div>
            </x-ui.card-content>
        </x-ui.card>

        {{-- Save Changes Button (Always Left-Aligned) --}}
        <div class="flex justify-start">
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

    {{-- Test Connection Card --}}
    <x-ui.card>
        <x-ui.card-head
            icon="sent"
            title="{{ __('settings.test_connection') }}"
            description="{{ __('settings.test_connection_desc') }}" />
        <x-ui.card-content class="space-y-4">
            <div class="grid gap-4 md:grid-cols-[1fr_auto] items-end">
                <div class="grid gap-2">
                    <x-ui.label for="test_email">{{ __('settings.destination_email') }}</x-ui.label>
                    <x-ui.input
                        id="test_email"
                        type="email"
                        x-model="testEmail"
                        placeholder="admin@empresa.com" />
                </div>

                <x-ui.button
                    type="button"
                    class="w-full md:w-auto"
                    @click="sendTest()"
                    x-bind:disabled="isTesting"
                >
                    <span x-show="isTesting" class="flex items-center gap-1.5">
                        <x-hugeicons-refresh-03 class="h-4 w-4 animate-spin mr-1.5" />
                        <span>{{ __('settings.saving') }}</span>
                    </span>
                    <span x-show="!isTesting" class="flex items-center">
                        <x-hugeicons-sent class="mr-2 h-4 w-4" />
                        <span>{{ __('settings.send_test_email') }}</span>
                    </span>
                </x-ui.button>
            </div>
        </x-ui.card-content>
    </x-ui.card>
</div>

