<?php

namespace Frnkln\Themes\Blocks;

use Illuminate\Support\Str;

/**
 * Validates and normalizes the `block.json` of one theme block (resources/themes/{theme}/blocks/{name}/block.json).
 * Pure data validation, no I/O: the manifest is data only, so a theme cannot point the builder at an arbitrary
 * view, claim another namespace's block type or inject PHP through it.
 *
 *   {
 *     "icon": "Image01Icon",
 *     "section": true,
 *     "defaultProps": { "title": "…", "image": "{theme_assets}/img/hero.jpg" },
 *     "fields": [
 *       { "key": "title", "type": "text" },
 *       { "key": "icon", "type": "select", "options": "icons" },
 *       { "key": "items", "type": "repeater", "itemLabel": "title", "fields": [ { "key": "title" } ] }
 *     ]
 *   }
 *
 * `name`, `description` and field `label`s default to the theme translation keys
 * `{theme}::blocks.{block}.name|description` and `{theme}::blocks.fields.{snake_key}`.
 */
class ThemeBlockSchema
{
    /** Keys a block.json may declare; anything else (e.g. `type`, `view`, `category`) is rejected. */
    public const BLOCK_KEYS = ['name', 'description', 'icon', 'section', 'defaultProps', 'fields', 'variants', 'thumbnail'];

    /**
     * Prop holding the chosen variant of blocks that declare `variants` (Amerce-style visual styles).
     */
    public const VARIANT_PROP = 'variant';

    public const FIELD_KEYS = ['key', 'type', 'label', 'help', 'options', 'fields', 'itemLabel'];

    /** Field types the generic builder inspector can edit. */
    public const FIELD_TYPES = ['text', 'textarea', 'url', 'number', 'select', 'toggle', 'image', 'slider', 'category', 'repeater'];

    /** Field types allowed inside a repeater item (no nested repeaters). */
    public const REPEATER_FIELD_TYPES = ['text', 'textarea', 'url', 'number', 'select', 'toggle', 'image'];

    /** Placeholder replaced in default string props by the theme's published assets URL path. */
    public const ASSETS_PLACEHOLDER = '{theme_assets}';

    public const NAME_PATTERN = '/^[a-z0-9][a-z0-9-]{0,62}$/';

    public const PROP_KEY_PATTERN = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

    public const OPTION_SET_PATTERN = '/^[a-z][a-z0-9_-]{0,62}$/';

    private const ICON_PATTERN = '/^[A-Z][A-Za-z0-9]{0,80}Icon$/';

    private const TRANSLATION_KEY_PATTERN = '/^[a-z0-9_-]+::[A-Za-z0-9_.\-]+$/';

    private const MAX_FIELDS = 60;

    private const MAX_OPTIONS = 500;

    private const MAX_PROPS_DEPTH = 8;

    private const MAX_STRING_LENGTH = 65535;

    /**
     * Normalized definition (labels as raw translation keys or literal text) or the validation errors.
     *
     * @param  array<mixed>  $data
     * @return array{block: array<string, mixed>|null, errors: array<int, string>}
     */
    public static function normalize(array $data, string $themeId, string $name): array
    {
        $errors = [];

        if (! preg_match(self::NAME_PATTERN, $name)) {
            return ['block' => null, 'errors' => ["Block directory \"{$name}\" must be a lowercase kebab-case name."]];
        }

        foreach (array_keys($data) as $key) {
            if (! in_array($key, self::BLOCK_KEYS, true)) {
                $errors[] = "Unknown key \"{$key}\" (allowed: ".implode(', ', self::BLOCK_KEYS).').';
            }
        }

        $translationKey = str_replace('-', '_', $name);
        $label = self::text($data, 'name', 200, $errors) ?? "{$themeId}::blocks.{$translationKey}.name";
        $description = self::text($data, 'description', 500, $errors) ?? "{$themeId}::blocks.{$translationKey}.description";

        $icon = $data['icon'] ?? 'SquareIcon';
        if (! is_string($icon) || ! preg_match(self::ICON_PATTERN, $icon)) {
            $errors[] = '"icon" must be a Hugeicons component name ending in "Icon" (e.g. "Image01Icon").';
        }

        $section = $data['section'] ?? false;
        if (! is_bool($section)) {
            $errors[] = '"section" must be a boolean.';
        }

        $defaultProps = $data['defaultProps'] ?? [];
        if (! is_array($defaultProps) || ($defaultProps !== [] && array_is_list($defaultProps))) {
            $errors[] = '"defaultProps" must be an object.';
            $defaultProps = [];
        }
        foreach (array_keys($defaultProps) as $propKey) {
            if (! is_string($propKey) || ! preg_match(self::PROP_KEY_PATTERN, $propKey)) {
                $errors[] = "defaultProps key \"{$propKey}\" must be a camelCase/snake_case identifier.";
            }
        }
        self::validateValue($defaultProps, 'defaultProps', 1, $errors);

        $fields = $data['fields'] ?? [];
        if (! is_array($fields) || ! array_is_list($fields)) {
            $errors[] = '"fields" must be a list.';
            $fields = [];
        }
        if (count($fields) > self::MAX_FIELDS) {
            $errors[] = '"fields" declares more than '.self::MAX_FIELDS.' fields.';
        }

        $normalizedFields = self::normalizeFields($fields, 'fields', $themeId, false, $errors);

        // Variants: visual styles of the block (`"variants": [{"value": "dark", "label": "…", "image": "{theme_assets}/…"}]`),
        // offered as the first field and received by the view in $props['variant'].
        if (array_key_exists('variants', $data)) {
            $variants = self::normalizeOptionList($data['variants'], 'variants', $errors) ?? [];
            $assetsUrl = '/vendor/themes/'.$themeId;

            foreach ($variants as $index => $variant) {
                $image = $data['variants'][$index]['image'] ?? null;
                if ($image !== null && (! is_string($image) || mb_strlen($image) > 500)) {
                    $errors[] = "variants.{$index}.image must be a path or URL.";
                } elseif (is_string($image)) {
                    $variants[$index]['image'] = str_replace(self::ASSETS_PLACEHOLDER, $assetsUrl, $image);
                }
            }

            if (in_array(self::VARIANT_PROP, array_column($normalizedFields, 'key'), true)) {
                $errors[] = 'A block with "variants" cannot declare its own "'.self::VARIANT_PROP.'" field.';
            }

            if ($variants !== []) {
                array_unshift($normalizedFields, [
                    'key' => self::VARIANT_PROP,
                    'type' => 'select',
                    'label' => "{$themeId}::blocks.fields.variant",
                    'options' => $variants,
                ]);
                $defaultProps[self::VARIANT_PROP] ??= $variants[0]['value'];
            }
        }

        $thumbnail = $data['thumbnail'] ?? null;
        if ($thumbnail !== null && (! is_string($thumbnail) || mb_strlen($thumbnail) > 500)) {
            $errors[] = '"thumbnail" must be a path or URL of the block preview image.';
            $thumbnail = null;
        }

        foreach ($normalizedFields as $field) {
            if (! array_key_exists($field['key'], $defaultProps)) {
                $errors[] = "Field \"{$field['key']}\" has no matching entry in defaultProps.";
            }
        }

        if ($errors !== []) {
            return ['block' => null, 'errors' => $errors];
        }

        return ['block' => [
            'name' => $name,
            'type' => "{$themeId}/{$name}",
            'label' => $label,
            'description' => $description,
            'icon' => $icon,
            'section' => $section,
            'defaultProps' => self::replaceAssetsPlaceholder($defaultProps, '/vendor/themes/'.$themeId),
            'fields' => $normalizedFields,
            'thumbnail' => is_string($thumbnail) ? str_replace(self::ASSETS_PLACEHOLDER, '/vendor/themes/'.$themeId, $thumbnail) : null,
        ], 'errors' => []];
    }

    /**
     * Validate a named option-set file (blocks/options.json): `{ "icons": [ { "value": "x", "label": "X" } ] }`.
     *
     * @param  array<mixed>  $data
     * @return array{options: array<string, array<int, array{value: string, label: string}>>, errors: array<int, string>}
     */
    public static function normalizeOptionSets(array $data): array
    {
        $errors = [];
        $sets = [];

        foreach ($data as $name => $options) {
            if (! is_string($name) || ! preg_match(self::OPTION_SET_PATTERN, $name)) {
                $errors[] = "Option set \"{$name}\" must be a lowercase identifier.";

                continue;
            }

            $normalized = self::normalizeOptionList($options, "options.{$name}", $errors);
            if ($normalized !== null) {
                $sets[$name] = $normalized;
            }
        }

        return ['options' => $errors === [] ? $sets : [], 'errors' => $errors];
    }

    /**
     * Whether a label/description string is a translation key (`namespace::group.key`) rather than literal text.
     */
    public static function isTranslationKey(string $value): bool
    {
        return (bool) preg_match(self::TRANSLATION_KEY_PATTERN, $value);
    }

    /**
     * @param  array<int, mixed>  $fields
     * @param  array<int, string>  $errors
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeFields(array $fields, string $where, string $themeId, bool $nested, array &$errors): array
    {
        $normalized = [];
        $seen = [];
        $allowedTypes = $nested ? self::REPEATER_FIELD_TYPES : self::FIELD_TYPES;

        foreach ($fields as $index => $field) {
            $fieldWhere = "{$where}.{$index}";

            if (! is_array($field) || array_is_list($field)) {
                $errors[] = "{$fieldWhere} must be an object.";

                continue;
            }

            foreach (array_keys($field) as $key) {
                if (! in_array($key, self::FIELD_KEYS, true)) {
                    $errors[] = "{$fieldWhere}: unknown key \"{$key}\".";
                }
            }

            $key = $field['key'] ?? null;
            if (! is_string($key) || ! preg_match(self::PROP_KEY_PATTERN, $key)) {
                $errors[] = "{$fieldWhere}.key must be a camelCase/snake_case identifier.";

                continue;
            }
            if (in_array($key, $seen, true)) {
                $errors[] = "{$fieldWhere}.key \"{$key}\" is declared more than once.";
            }
            $seen[] = $key;

            $type = $field['type'] ?? 'text';
            if (! is_string($type) || ! in_array($type, $allowedTypes, true)) {
                $errors[] = "{$fieldWhere}.type must be one of: ".implode(', ', $allowedTypes).'.';

                continue;
            }

            $entry = [
                'key' => $key,
                'type' => $type,
                'label' => self::text($field, 'label', 200, $errors, $fieldWhere) ?? "{$themeId}::blocks.fields.".Str::snake($key),
            ];

            $help = self::text($field, 'help', 500, $errors, $fieldWhere);
            if ($help !== null) {
                $entry['help'] = $help;
            }

            if ($type === 'select') {
                $options = $field['options'] ?? null;
                if (is_string($options)) {
                    if (! preg_match(self::OPTION_SET_PATTERN, $options)) {
                        $errors[] = "{$fieldWhere}.options must name an option set or list the options.";
                    }
                    $entry['options'] = $options;
                } else {
                    $entry['options'] = self::normalizeOptionList($options, "{$fieldWhere}.options", $errors) ?? [];
                }
            } elseif (array_key_exists('options', $field)) {
                $errors[] = "{$fieldWhere}.options is only allowed on select fields.";
            }

            if ($type === 'repeater') {
                $subFields = $field['fields'] ?? null;
                if (! is_array($subFields) || $subFields === [] || ! array_is_list($subFields)) {
                    $errors[] = "{$fieldWhere}.fields must be a non-empty list for repeater fields.";
                    $subFields = [];
                }

                $entry['fields'] = self::normalizeFields($subFields, "{$fieldWhere}.fields", $themeId, true, $errors);

                $itemLabel = $field['itemLabel'] ?? null;
                if ($itemLabel !== null) {
                    if (! is_string($itemLabel) || ! in_array($itemLabel, array_column($entry['fields'], 'key'), true)) {
                        $errors[] = "{$fieldWhere}.itemLabel must be the key of one of the repeater fields.";
                    }
                    $entry['itemLabel'] = $itemLabel;
                }
            } elseif (array_key_exists('fields', $field) || array_key_exists('itemLabel', $field)) {
                $errors[] = "{$fieldWhere}: \"fields\" and \"itemLabel\" are only allowed on repeater fields.";
            }

            $normalized[] = $entry;
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $errors
     * @return array<int, array{value: string, label: string}>|null
     */
    private static function normalizeOptionList(mixed $options, string $where, array &$errors): ?array
    {
        if (! is_array($options) || $options === [] || ! array_is_list($options) || count($options) > self::MAX_OPTIONS) {
            $errors[] = "{$where} must be a non-empty list of up to ".self::MAX_OPTIONS.' { "value", "label" } objects.';

            return null;
        }

        $normalized = [];
        foreach ($options as $index => $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            $label = is_array($option) ? ($option['label'] ?? null) : null;

            if (! (is_string($value) || is_int($value)) || ! is_string($label) || mb_strlen($label) > 200 || mb_strlen((string) $value) > 200) {
                $errors[] = "{$where}.{$index} must be an object with string \"value\" and \"label\".";

                continue;
            }

            $normalized[] = ['value' => (string) $value, 'label' => $label];
        }

        return $normalized;
    }

    /**
     * @param  array<mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function text(array $data, string $key, int $max, array &$errors, string $where = ''): ?string
    {
        if (! array_key_exists($key, $data)) {
            return null;
        }

        $value = $data[$key];
        $label = ltrim("{$where}.{$key}", '.');

        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > $max) {
            $errors[] = "\"{$label}\" must be a non-empty string of up to {$max} characters.";

            return null;
        }

        return $value;
    }

    /**
     * Default props may only hold JSON data (strings, numbers, booleans, null and nested arrays).
     *
     * @param  array<int, string>  $errors
     */
    private static function validateValue(mixed $value, string $where, int $depth, array &$errors): void
    {
        if ($depth > self::MAX_PROPS_DEPTH) {
            $errors[] = "{$where} is nested deeper than ".self::MAX_PROPS_DEPTH.' levels.';

            return;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                self::validateValue($item, "{$where}.{$key}", $depth + 1, $errors);
            }

            return;
        }

        if (is_string($value) && mb_strlen($value) > self::MAX_STRING_LENGTH) {
            $errors[] = "{$where} is longer than ".self::MAX_STRING_LENGTH.' characters.';
        }

        if (! (is_string($value) || is_int($value) || is_float($value) || is_bool($value) || $value === null)) {
            $errors[] = "{$where} holds an unsupported value.";
        }
    }

    private static function replaceAssetsPlaceholder(mixed $value, string $assetsPath): mixed
    {
        if (is_string($value)) {
            return str_replace(self::ASSETS_PLACEHOLDER, $assetsPath, $value);
        }

        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => self::replaceAssetsPlaceholder($item, $assetsPath), $value);
        }

        return $value;
    }
}
