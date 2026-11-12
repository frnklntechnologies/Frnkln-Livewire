<?php

namespace Frnkln\Themes\Options;

use App\Models\Setting;
use Frnkln\Themes\Settings\ThemeSettingsSchema;
use Frnkln\Themes\ThemeManager;
use Illuminate\Support\Facades\Cache;

/**
 * Storage of the options a theme declares in config/options.json. Unlike the site-wide settings of the
 * core tabs (`theme.site_title`, `theme.site_logo`…, shared by every theme), theme options are scoped
 * per theme (`theme_options.{theme}.{field}`), so switching themes never mixes their values.
 * Theme options have a single value (no per-locale translations).
 */
class ThemeOptions
{
    public const PREFIX = 'theme_options';

    /**
     * @var array<string, array<string, mixed>> Resolved options per theme id.
     */
    protected array $memo = [];

    public function __construct(protected ThemeManager $themes) {}

    public static function key(string $themeId, string $field): string
    {
        return self::PREFIX.'.'.$themeId.'.'.$field;
    }

    /**
     * Locales visitors can switch the public site to (POST /locale).
     *
     * @return array<string, string> locale => label
     */
    public static function locales(): array
    {
        return (array) config('frnkln.locales', ['pt_BR' => 'Português (Brasil)', 'en' => 'English']);
    }

    /**
     * Options of a theme (the active one by default), with the declared defaults filling the gaps.
     *
     * @return array<string, mixed>
     */
    public function all(?string $themeId = null): array
    {
        $themeId ??= (string) $this->themes->active();

        if (isset($this->memo[$themeId])) {
            return $this->memo[$themeId];
        }

        $stored = Setting::getAllSettingsMap();
        $values = [];

        foreach ($this->fields($themeId) as $name => $field) {
            $value = $stored[self::key($themeId, $name)] ?? null;

            if ($value === null || $value === '') {
                $value = $this->resolveDefault($field['default'] ?? null);
            }

            $values[$name] = $value;
        }

        return $this->memo[$themeId] = $values;
    }

    public function get(string $field, mixed $default = null, ?string $themeId = null): mixed
    {
        $value = $this->all($themeId)[$field] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * Raw stored value (no default).
     */
    public function stored(string $themeId, string $field): mixed
    {
        return Setting::getAllSettingsMap()[self::key($themeId, $field)] ?? null;
    }

    public function set(string $themeId, string $field, mixed $value): void
    {
        Setting::setValue(self::key($themeId, $field), $value);
        $this->flush();
    }

    /**
     * Declared fields of a theme (its own schema, or its parent's when a child theme declares none).
     *
     * @return array<string, array<string, mixed>> field name => raw field definition
     */
    public function fields(string $themeId): array
    {
        $theme = $this->themes->get($themeId);
        if (! $theme) {
            return [];
        }

        $schema = ThemeSettingsSchema::load(ThemeSettingsSchema::absolutePath((string) $theme['path']));
        $parent = $theme['manifest']['inherit'] ?? null;

        if ($schema === null && is_string($parent) && $parent !== $themeId) {
            return $this->fields($parent);
        }

        $fields = [];
        foreach ((array) ($schema['sections'] ?? []) as $section) {
            foreach ((array) ($section['fields'] ?? []) as $field) {
                if (is_array($field) && is_string($field['name'] ?? null)) {
                    $fields[$field['name']] = $field;
                }
            }
        }

        return $fields;
    }

    /**
     * Copy the values of the fields both themes declare from one theme to another, without overwriting
     * anything the target theme already stores (Amerce/Botble "copy theme options" on activation).
     *
     * @return array<int, string> Copied field names.
     */
    public function copy(string $fromThemeId, string $toThemeId): array
    {
        if ($fromThemeId === $toThemeId) {
            return [];
        }

        $copied = [];
        $stored = Setting::getAllSettingsMap();
        $sourceFields = $this->fields($fromThemeId);

        foreach (array_keys($this->fields($toThemeId)) as $name) {
            $value = $stored[self::key($fromThemeId, $name)] ?? null;
            $targetKey = self::key($toThemeId, $name);

            if (! isset($sourceFields[$name]) || $value === null || $value === '' || array_key_exists($targetKey, $stored)) {
                continue;
            }

            Setting::setValue($targetKey, $value);
            $copied[] = $name;
        }

        $this->flush();

        return $copied;
    }

    /**
     * `:root` declarations for the fields that declare a `css_var` (one property or a list), only for values
     * an editor changed: the declared defaults already live in the theme's own stylesheet.
     *
     * @return array<string, string> custom property => value
     */
    public function cssVariables(?string $themeId = null): array
    {
        $themeId ??= (string) $this->themes->active();
        $values = $this->all($themeId);
        $variables = [];

        foreach ($this->fields($themeId) as $name => $field) {
            $properties = array_filter((array) ($field['css_var'] ?? []), fn ($property): bool => is_string($property) && (bool) preg_match('/^--[a-z0-9-]+$/i', $property));
            $value = $values[$name] ?? null;

            if ($properties === [] || $value === null || $value === '' || (string) $value === (string) $this->resolveDefault($field['default'] ?? null)) {
                continue;
            }

            $value = $this->cssValue($field, (string) $value);
            if ($value === null) {
                continue;
            }

            foreach ($properties as $property) {
                $variables[$property] = $value;
            }
        }

        return $variables;
    }

    /**
     * Font families picked in `font` fields that differ from their defaults (to load from Google Fonts).
     *
     * @return array<int, string>
     */
    public function changedFonts(?string $themeId = null): array
    {
        $themeId ??= (string) $this->themes->active();
        $values = $this->all($themeId);
        $fonts = [];

        foreach ($this->fields($themeId) as $name => $field) {
            $value = (string) ($values[$name] ?? '');
            if (($field['type'] ?? null) === 'font' && $value !== '' && $value !== (string) ($field['default'] ?? '')) {
                $fonts[] = $value;
            }
        }

        return $fonts;
    }

    public function flush(): void
    {
        $this->memo = [];
        Cache::forget('theme_settings_map');
    }

    /**
     * A value safe to print inside a CSS declaration, or null when it does not match the field kind.
     *
     * @param  array<string, mixed>  $field
     */
    protected function cssValue(array $field, string $value): ?string
    {
        $value = trim($value);
        $type = $field['type'] ?? 'text';

        if ($type === 'color') {
            return preg_match('/^#[0-9a-f]{3,8}$/i', $value) ? $value : null;
        }

        if ($type === 'font') {
            $family = preg_replace('/[^a-z0-9 \-]/i', '', $value) ?? '';
            $fallback = (string) ($field['fallback'] ?? 'sans-serif');

            return $family === '' ? null : "'{$family}', ".preg_replace('/[^a-z0-9 ,\-]/i', '', $fallback);
        }

        if (in_array($type, ['number', 'range'], true)) {
            return is_numeric($value) ? $value.($field['unit'] ?? '') : null;
        }

        return preg_match('/^[a-z0-9 #%.,()\-]+$/i', $value) ? $value : null;
    }

    protected function resolveDefault(mixed $default): mixed
    {
        return is_string($default) && str_contains($default, '::') ? __($default) : $default;
    }
}
