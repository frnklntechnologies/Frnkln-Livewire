@props([
    'config' => [],
    'templates' => [],
    'isMediaManagerEnabled' => true,
    'initialTab' => 'configuration',
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $defaultMailLogo = 'https://cdn.jsdelivr.net/gh/glincker/thesvg@main/public/icons/frnkln-technologies/default.svg';

    $driver = old('driver', $config['driver'] ?? 'smtp');
    $senderName = old('sender_name', $config['sender_name'] ?? '');
    $senderEmail = old('sender_email', $config['sender_email'] ?? '');
    $replyToEmail = old('reply_to_email', $config['reply_to_email'] ?? '');
    $testEmail = old('test_email', $config['test_email'] ?? '');

    // SMTP
    $smtpHost = old('smtp_host', $config['smtp_host'] ?? '');
    $smtpPort = old('smtp_port', $config['smtp_port'] ?? '587');
    $smtpEncryption = old('smtp_encryption', $config['smtp_encryption'] ?? 'tls');
    $smtpUsername = old('smtp_username', $config['smtp_username'] ?? '');
    $smtpPassword = old('smtp_password', $config['smtp_password'] ?? '');
    $hasSmtpPassword = !empty($config['has_smtp_password']);
    $smtpLocalDomain = old('smtp_local_domain', $config['smtp_local_domain'] ?? '');

    // Mailgun
    $mailgunDomain = old('mailgun_domain', $config['mailgun_domain'] ?? '');
    $mailgunSecret = old('mailgun_secret', $config['mailgun_secret'] ?? '');
    $hasMailgunSecret = !empty($config['has_mailgun_secret']);
    $mailgunEndpoint = old('mailgun_endpoint', $config['mailgun_endpoint'] ?? 'api.mailgun.net');

    // Resend
    $resendApiKey = old('resend_api_key', $config['resend_api_key'] ?? '');
    $hasResendApiKey = !empty($config['has_resend_api_key']);

    // Brevo
    $brevoKey = old('brevo_key', $config['brevo_key'] ?? '');
    $hasBrevoKey = !empty($config['has_brevo_key']);
    $brevoLogin = old('brevo_login', $config['brevo_login'] ?? '');

    // SendGrid
    $sendgridApiKey = old('sendgrid_api_key', $config['sendgrid_api_key'] ?? '');
    $hasSendgridApiKey = !empty($config['has_sendgrid_api_key']);

    // Sendmail
    $sendmailPath = old('sendmail_path', $config['sendmail_path'] ?? '/usr/sbin/sendmail -bs -i');

    // SES
    $sesKey = old('ses_key', $config['ses_key'] ?? '');
    $sesSecret = old('ses_secret', $config['ses_secret'] ?? '');
    $hasSesSecret = !empty($config['has_ses_secret']);
    $sesRegion = old('ses_region', $config['ses_region'] ?? 'us-east-1');

    // Design
    $logo = old('logo', $config['logo'] ?? $defaultMailLogo);
    $logoHeight = old('logo_height', $config['logo_height'] ?? [30]);
    if (is_array($logoHeight)) {
        $logoHeight = $logoHeight[0] ?? 30;
    }
    $socialLinks = old('social_links', $config['social_links'] ?? []);

    $awsRegions = [
        ['value' => 'us-east-1', 'label' => 'US East (N. Virginia) - us-east-1'],
        ['value' => 'us-east-2', 'label' => 'US East (Ohio) - us-east-2'],
        ['value' => 'us-west-2', 'label' => 'US West (Oregon) - us-west-2'],
        ['value' => 'sa-east-1', 'label' => 'South America (São Paulo) - sa-east-1'],
        ['value' => 'eu-west-1', 'label' => 'Europe (Ireland) - eu-west-1'],
        ['value' => 'eu-central-1', 'label' => 'Europe (Frankfurt) - eu-central-1'],
        ['value' => 'ap-southeast-1', 'label' => 'Asia Pacific (Singapore) - ap-southeast-1'],
        ['value' => 'ap-southeast-2', 'label' => 'Asia Pacific (Sydney) - ap-southeast-2'],
        ['value' => 'ap-northeast-1', 'label' => 'Asia Pacific (Tokyo) - ap-northeast-1'],
    ];

    $encryptionOptions = [
        ['value' => 'tls', 'label' => __('settings.smtp_encryption_tls')],
        ['value' => 'ssl', 'label' => __('settings.smtp_encryption_ssl')],
        ['value' => 'null', 'label' => __('settings.smtp_encryption_none')],
    ];

    // Templates categories
    $rawTemplates = is_array($templates) ? $templates : (method_exists($templates, 'toArray') ? $templates->toArray() : []);
    $allCategories = [];
    foreach ($rawTemplates as $tmpl) {
        $cat = is_array($tmpl) ? ($tmpl['category'] ?? '') : ($tmpl->category ?? '');
        if ($cat && !in_array($cat, $allCategories, true)) {
            $allCategories[] = $cat;
        }
    }
    sort($allCategories);

    $categoryOptions = [
        ['value' => 'all', 'label' => __('settings.all_categories')],
    ];
    foreach ($allCategories as $cat) {
        $categoryOptions[] = [
            'value' => $cat,
            'label' => $cat,
        ];
    }
@endphp

<x-layouts.system-settings current="mail">
    <div
        class="space-y-6"
        x-data="{
            activeTab: (new URLSearchParams(window.location.search).get('tab') || '{{ $initialTab }}'),
            driver: '{{ $driver }}',
            logo: '{{ $logo }}',
            logoHeight: {{ $logoHeight }},
            defaultLogo: '{{ $defaultMailLogo }}',
            socialLinks: @js($socialLinks),
            searchQuery: '',
            selectedCategory: 'all',

            // Passwords & Secrets visibility toggles
            showSmtpPassword: false,
            showMailgunSecret: false,
            showResendApiKey: false,
            showBrevoKey: false,
            showSendgridApiKey: false,
            showSesSecret: false,

            // Config check indicators
            smtpHost: '{{ addslashes($smtpHost) }}',
            smtpPort: '{{ addslashes($smtpPort) }}',
            mailgunDomain: '{{ addslashes($mailgunDomain) }}',
            hasMailgunSecret: {{ ($mailgunSecret || $hasMailgunSecret) ? 'true' : 'false' }},
            hasResendKey: {{ ($resendApiKey || $hasResendApiKey) ? 'true' : 'false' }},
            hasBrevoKey: {{ ($brevoKey || $hasBrevoKey) ? 'true' : 'false' }},
            hasSendgridKey: {{ ($sendgridApiKey || $hasSendgridApiKey) ? 'true' : 'false' }},
            sendmailPath: '{{ addslashes($sendmailPath) }}',
            hasSesKey: {{ ($sesKey && ($sesSecret || $hasSesSecret)) ? 'true' : 'false' }},

            // Testing state
            testEmail: '{{ addslashes($testEmail) }}',
            isTesting: false,
            isSubmitting: false,
            previewModalOpen: false,
            previewTemplateId: null,
            previewTemplateName: '',
            previewViewMode: 'desktop',
            previewIframeUrl: '',

            setTab(t) {
                this.activeTab = t;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', t);
                window.history.replaceState({}, '', url.toString());
            },

            isConfigured(d) {
                switch(d) {
                    case 'smtp': return Boolean(this.smtpHost && this.smtpPort);
                    case 'mailgun': return Boolean(this.mailgunDomain && this.hasMailgunSecret);
                    case 'resend': return Boolean(this.hasResendKey);
                    case 'brevo': return Boolean(this.hasBrevoKey);
                    case 'sendgrid': return Boolean(this.hasSendgridKey);
                    case 'sendmail': return Boolean(this.sendmailPath);
                    case 'ses': return Boolean(this.hasSesKey);
                    default: return false;
                }
            },

            openPreview(id, name) {
                this.previewTemplateId = id;
                this.previewTemplateName = name;
                this.previewViewMode = 'desktop';
                this.previewIframeUrl = '/{{ $adminDir }}/settings/mail/templates/' + id + '/preview?t=' + Date.now();
                this.previewModalOpen = true;
            },

            reloadPreview() {
                if (this.previewTemplateId) {
                    this.previewIframeUrl = '/{{ $adminDir }}/settings/mail/templates/' + this.previewTemplateId + '/preview?t=' + Date.now();
                }
            },

            async sendTest() {
                if (!this.testEmail) {
                    if (window.$toast) window.$toast.error('Informe um e-mail de destino.');
                    return;
                }
                this.isTesting = true;
                try {
                    const res = await window.http.raw('/{{ $adminDir }}/settings/mail/test', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({ test_email: this.testEmail })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok) {
                        if (window.$toast) window.$toast.success(data.message || 'E-mail de teste enviado com sucesso!');
                    } else {
                        if (window.$toast) window.$toast.error(data.message || 'Falha ao enviar e-mail de teste.');
                    }
                } catch (e) {
                    if (window.$toast) window.$toast.error('Erro de rede ao disparar teste.');
                } finally {
                    this.isTesting = false;
                }
            }
        }"
    >
        {{-- Tabs Header --}}
        <div class="flex items-center justify-between mb-4 overflow-x-auto pb-1">
            <div class="inline-flex h-auto p-1 bg-muted/80 rounded-lg shrink-0 gap-1">
                <button
                    type="button"
                    @click="setTab('configuration')"
                    :class="activeTab === 'configuration' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-database-01 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.email_configuration') }}</span>
                </button>
                <button
                    type="button"
                    @click="setTab('design')"
                    :class="activeTab === 'design' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-paint-board class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.email_design') }}</span>
                </button>
                <button
                    type="button"
                    @click="setTab('templates')"
                    :class="activeTab === 'templates' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-mail-01 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.email_templates') }}</span>
                </button>
            </div>
        </div>

        @include('dashboard::pages.settings.mail.partials.config-tab')
        @include('dashboard::pages.settings.mail.partials.design-tab')
        @include('dashboard::pages.settings.mail.partials.templates-tab')
        @include('dashboard::pages.settings.mail.partials.preview-modal')
    </div>
</x-layouts.system-settings>
