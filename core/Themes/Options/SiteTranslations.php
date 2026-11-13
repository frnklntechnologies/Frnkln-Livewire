<?php

namespace Frnkln\Themes\Options;

use App\Models\Setting;

/**
 * Translations of the site-wide texts of Settings → Theme (site title, description, copyright). They belong to the
 * site, not to a theme: themes themselves have no translations (their options keep a single value).
 * The default locale keeps its value in `theme.{field}`; other locales are stored as `site_i18n.{locale}.{field}`
 * and fall back to the default value when empty.
 */
class SiteTranslations
{
    public const PREFIX = 'site_i18n';

    /**
     * Site texts that keep one value per locale.
     *
     * @var array<int, string>
     */
    public const FIELDS = ['site_title', 'site_description', 'copyright'];

    public static function key(string $field, string $locale): string
    {
        return self::PREFIX.'.'.$locale.'.'.$field;
    }

    /**
     * Locale whose texts are stored in `theme.{field}`.
     */
    public static function defaultLocale(): string
    {
        return (string) (Setting::getValue('general.default_locale') ?: config('app.locale', 'pt_BR'));
    }

    /**
     * Locales the site texts can be translated into.
     *
     * @return array<string, string> locale => label
     */
    public static function locales(): array
    {
        return (array) config('frnkln.locales', ['pt_BR' => 'Português (Brasil)', 'en' => 'English']);
    }

    /**
     * Stored translations of a locale (only the non-empty ones), keyed by field.
     *
     * @return array<string, string>
     */
    public static function for(string $locale): array
    {
        if ($locale === self::defaultLocale()) {
            return [];
        }

        $stored = Setting::getAllSettingsMap();
        $values = [];

        foreach (self::FIELDS as $field) {
            $value = $stored[self::key($field, $locale)] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    /**
     * Save the translations of a locale; empty values remove the translation (back to the default text).
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(string $locale, array $values): void
    {
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $values)) {
                continue;
            }

            $value = $values[$field];
            $key = self::key($field, $locale);

            if ($value === null || trim((string) $value) === '') {
                Setting::query()->where('key', $key)->delete();
            } else {
                Setting::setValue($key, (string) $value);
            }
        }

        Setting::clearRuntimeCache();
    }
}
