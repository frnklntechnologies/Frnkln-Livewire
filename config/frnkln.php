<?php

return [

    'security' => [
        /*
        |----------------------------------------------------------------------
        | Encrypted Settings
        |----------------------------------------------------------------------
        |
        | List of setting keys whose stored value MUST be encrypted at rest.
        | Supports exact keys and wildcard "*" segments (matches one path
        | segment). The Setting model transparently encrypts on write and
        | decrypts on read for any key matching this list. Reads remain
        | backwards-compatible with existing plaintext values — if
        | decryption fails, the raw value is returned and
        | `frnkln:settings:encrypt` should be run to migrate legacy rows.
        |
        */
        'encrypted_settings' => [
            'api_key',
            'mail.password',
            'mail.smtp_password',
            'mail.mailgun_secret',
            'mail.resend_api_key',
            'mail.brevo_key',
            'mail.sendgrid_api_key',
            'mail.ses_secret',
            'captcha.secret_key',
            'social_login.*.client_secret',
            'google_analytics.service_account_credentials',
            'media.s3_secret',
            'media.wasabi_secret',
            'media.r2_secret',
            'media.do_spaces_secret',
            'media.bunny_secret',
            'payment.*.secret',
            'payment.*.secret_key',
            'payment.*.api_key',
            'payment.*.private_key',
            'payment.*.webhook_secret',
            'stripe.secret_key',
            'stripe.webhook_secret',
            'paypal.client_secret',
            'paypal.webhook_id',
            'shippo.api_token',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Frnkln Core Version
    |--------------------------------------------------------------------------
    |
    | Used by plugins to declare `minimum_core_version` in their plugin.json.
    | Bump this when you introduce breaking changes to the plugin contract.
    |
    */
    'version' => env('CMS_VERSION', '1.0.0'),

    /*
    |--------------------------------------------------------------------------
    | CMS Fingerprints (Wappalyzer / Scanners Detection)
    |--------------------------------------------------------------------------
    |
    | Controls how the CMS identifies itself in HTML meta tags and JavaScript.
    | When disabled, all identifying generator tags and globals are omitted.
    |
    */
    'fingerprints' => [
        'enabled' => env('CMS_EXPOSE_FINGERPRINTS', true),
        'expose_version' => env('CMS_EXPOSE_VERSION', true),
    ],

    'admin_dir' => env('CMS_ADMIN_DIR', 'admin'),

    'plugins' => [
        /*
        |----------------------------------------------------------------------
        | Plugins Path
        |----------------------------------------------------------------------
        */
        'path' => resource_path('plugins'),

        /*
        |----------------------------------------------------------------------
        | Manifest Cache
        |----------------------------------------------------------------------
        |
        | Where the compiled plugin manifest lives. This file is regenerated
        | automatically on activate/deactivate/delete. Delete it manually to
        | force a rediscovery from disk.
        |
        */
        'manifest' => base_path('bootstrap/cache/plugins.php'),

        /*
        |----------------------------------------------------------------------
        | Plugin Blacklist
        |----------------------------------------------------------------------
        |
        | Plugin IDs listed here will be refused during activation, even if
        | their plugin.json is well-formed. Use for known-bad or deprecated
        | plugins that should never load.
        |
        */
        'blacklist' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    |
    | Languages of the dashboard switcher (POST /{admin}/locale) and of the
    | translatable site texts (title, description, copyright in Settings → Theme).
    | Themes have no translations. The default locale stores the base value.
    |
    */
    'locales' => [
        'pt_BR' => 'Português (Brasil)',
        'en' => 'English',
    ],

    'themes' => [
        /*
        |----------------------------------------------------------------------
        | Themes Path
        |----------------------------------------------------------------------
        */
        'path' => resource_path('themes'),

        /*
        |----------------------------------------------------------------------
        | Theme Manifest Cache
        |----------------------------------------------------------------------
        |
        | Compiled list of installed themes. Regenerated automatically on
        | activate. Delete it manually to force a rediscovery from disk.
        |
        */
        'manifest' => base_path('bootstrap/cache/themes.php'),

        /*
        |----------------------------------------------------------------------
        | Default Theme
        |----------------------------------------------------------------------
        |
        | Used when no theme is explicitly activated in the settings table,
        | or when the persisted theme id is missing from disk.
        |
        */
        'default' => 'landor',
    ],

    /*
    |--------------------------------------------------------------------------
    | UI & Toast Configuration
    |--------------------------------------------------------------------------
    |
    | Default position for toast notifications.
    | Supported values:
    | 'bottom right', 'bottom left', 'top right', 'top left', 'top center', 'bottom center'
    |
    */
    'toast' => [
        'position' => env('CMS_TOAST_POSITION', 'bottom right'),
    ],
];
