<?php

namespace Frnkln\Themes\Settings;

use Illuminate\Support\Facades\File;

/**
 * Theme options: the settings tabs a theme adds to Settings → Theme, declared in
 * resources/themes/{theme}/config/options.json (settings_schema.json/.php are still read for older themes):
 *
 *   {
 *     "sections": [
 *       { "name": "contact", "title": "theme::settings.contact.title", "description": "…", "icon": "contact-01",
 *         "fields": [ { "name": "contact_phone", "label": "…", "type": "phone", "default": "…" },
 *                     { "name": "primary_color", "type": "color", "css_var": "--color-brand-primary" } ] }
 *     ]
 *   }
 *
 * Each section becomes one tab; each field is stored per theme (see ThemeOptions) and reaches the theme views
 * in `$theme[name]` and `theme_option('name')`, with the declared default when empty. `css_var` fields are
 * printed as `:root` custom properties by @themeHead. Theme options have a single value (no translations).
 */
class ThemeSettingsSchema
{
    /**
     * Fields owned by the core tabs of the Theme settings page; a theme cannot redeclare them.
     *
     * @var array<int, string>
     */
    public const RESERVED_FIELDS = [
        'site_title', 'site_description', 'seo_index', 'seo_og_image', 'copyright', 'date_format',
        'site_logo', 'favicon', 'social_links', 'homepage_id', 'active', 'tab', 'locale', 'show_admin_bar',
        // Stored per theme by Appearance → Custom CSS.
        'custom_css',
    ];

    /**
     * Field types the settings page can render.
     *
     * @var array<int, string>
     */
    public const FIELD_TYPES = [
        'text', 'textarea', 'email', 'number', 'select', 'multi_select', 'checkbox', 'toggle', 'date', 'datetime',
        'radio', 'range', 'color', 'url', 'currency', 'phone', 'image', 'media', 'font', 'image_select',
    ];

    /**
     * Schema files, in lookup order.
     *
     * @var array<int, string>
     */
    public const FILES = ['config/options.json', 'config/settings_schema.json', 'config/settings_schema.php'];

    /**
     * Schema of a theme directory, or null when the theme declares none or the file is not valid JSON/PHP.
     *
     * @return array<string, mixed>|null
     */
    public static function load(string $themePath): ?array
    {
        $file = self::file($themePath);
        if ($file === null) {
            return null;
        }

        if (str_ends_with($file, '.php')) {
            $data = require $file;

            return is_array($data) ? $data : null;
        }

        $decoded = json_decode(File::get($file), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Absolute path of the theme's schema file, or null when it declares none.
     */
    public static function file(string $themePath): ?string
    {
        foreach (self::FILES as $relative) {
            $candidate = rtrim($themePath, '/\\').'/'.$relative;
            if (File::exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Theme paths in the manifest are relative to the project root.
     */
    public static function absolutePath(string $path): string
    {
        if ($path === '' || preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path)) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * Structural problems of a schema, as human-readable messages (empty when valid).
     *
     * @param  array<string, mixed>  $schema
     * @return array<int, string>
     */
    public static function errors(array $schema): array
    {
        $errors = [];
        $sections = $schema['sections'] ?? null;

        if (! is_array($sections) || $sections === []) {
            return ['The settings schema must declare a non-empty "sections" list.'];
        }

        $sectionNames = [];
        $fieldNames = [];

        foreach (array_values($sections) as $index => $section) {
            $where = "sections.{$index}";

            if (! is_array($section)) {
                $errors[] = "{$where} must be an object.";

                continue;
            }

            $name = $section['name'] ?? null;
            if (! is_string($name) || ! preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
                $errors[] = "{$where}.name must be a lowercase identifier (letters, numbers, - and _).";
            } elseif (in_array($name, $sectionNames, true)) {
                $errors[] = "{$where}.name \"{$name}\" is declared more than once.";
            } else {
                $sectionNames[] = $name;
            }

            if (empty($section['title']) || ! is_string($section['title'])) {
                $errors[] = "{$where}.title is required.";
            }

            $fields = $section['fields'] ?? null;
            if (! is_array($fields) || $fields === []) {
                $errors[] = "{$where}.fields must be a non-empty list.";

                continue;
            }

            foreach (array_values($fields) as $fieldIndex => $field) {
                $fieldWhere = "{$where}.fields.{$fieldIndex}";
                $fieldName = is_array($field) ? ($field['name'] ?? null) : null;

                if (! is_string($fieldName) || ! preg_match('/^[a-z][a-z0-9_]*$/', $fieldName)) {
                    $errors[] = "{$fieldWhere}.name must be a snake_case identifier.";

                    continue;
                }
                if (in_array($fieldName, self::RESERVED_FIELDS, true)) {
                    $errors[] = "{$fieldWhere}.name \"{$fieldName}\" belongs to the core theme settings.";
                }
                if (in_array($fieldName, $fieldNames, true)) {
                    $errors[] = "{$fieldWhere}.name \"{$fieldName}\" is declared more than once.";
                }
                $fieldNames[] = $fieldName;

                $type = $field['type'] ?? 'text';
                if (! in_array($type, self::FIELD_TYPES, true)) {
                    $errors[] = "{$fieldWhere}.type \"{$type}\" is not supported (".implode(', ', self::FIELD_TYPES).').';
                }
                if (in_array($type, ['select', 'radio', 'multi_select', 'image_select'], true) && empty($field['options'])) {
                    $errors[] = "{$fieldWhere}.options is required for {$type} fields.";
                }
                foreach ((array) ($field['css_var'] ?? []) as $property) {
                    if (! is_string($property) || ! preg_match('/^--[a-z0-9-]+$/i', $property)) {
                        $errors[] = "{$fieldWhere}.css_var must be a CSS custom property name (e.g. --color-brand-primary) or a list of them.";
                        break;
                    }
                }
            }
        }

        return $errors;
    }
}
