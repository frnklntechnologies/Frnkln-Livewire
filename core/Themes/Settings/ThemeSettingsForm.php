<?php

namespace Frnkln\Themes\Settings;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\SchemaSettingsForm;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\ThemeManager;

/**
 * The option tabs of a theme (see ThemeSettingsSchema), stored per theme by ThemeOptions
 * (`theme_options.{theme}.{field}`). Switching themes switches the tabs; values of other themes stay stored
 * and come back with them.
 */
class ThemeSettingsForm extends SchemaSettingsForm
{
    /**
     * Links accepted by url fields: site paths, anchors, http(s), mailto and tel.
     */
    public const SAFE_URL_PATTERN = '/^(\/|#|https?:\/\/|mailto:|tel:)/i';

    /**
     * @param  array<string, mixed>  $schemaData
     */
    public function __construct(protected string $themeId, array $schemaData)
    {
        parent::__construct($schemaData);
    }

    /**
     * Form of the active theme, or null when it declares no (valid) options schema.
     */
    public static function forActiveTheme(): ?self
    {
        $theme = app(ThemeManager::class)->activeManifest();
        if (! $theme) {
            return null;
        }

        return self::forTheme((string) $theme['id'], ThemeSettingsSchema::absolutePath((string) ($theme['path'] ?? '')));
    }

    public static function forTheme(string $themeId, string $themePath): ?self
    {
        $schema = ThemeSettingsSchema::load($themePath);

        // A child theme without options of its own edits its parent's schema (stored under the child id).
        if ($schema === null) {
            $parent = app(ThemeManager::class)->get($themeId)['manifest']['inherit'] ?? null;
            $parentTheme = is_string($parent) ? app(ThemeManager::class)->get($parent) : null;
            $schema = $parentTheme ? ThemeSettingsSchema::load(ThemeSettingsSchema::absolutePath((string) $parentTheme['path'])) : null;
        }

        if ($schema === null) {
            return null;
        }

        $errors = ThemeSettingsSchema::errors($schema);
        if ($errors !== []) {
            logger()->warning("Theme [{$themeId}] options schema ignored: ".implode(' ', $errors));

            return null;
        }

        return new self($themeId, $schema);
    }

    public function getThemeId(): string
    {
        return $this->themeId;
    }

    /**
     * One tab per schema section, ready for the Theme settings page.
     *
     * @return array<int, array{id: string, title: string, description: string|null, icon: string, section: array<string, mixed>}>
     */
    public function tabs(): array
    {
        return array_map(fn (array $section): array => [
            'id' => 'theme-'.$section['name'],
            'title' => (string) ($section['title'] ?? ''),
            'description' => $section['description'] ?? null,
            'icon' => (string) (($section['icon'] ?? null) ?: 'settings-02'),
            'section' => $section,
        ], $this->toArray()['schema']['sections']);
    }

    public function saveValidated(array $validated): array
    {
        $saved = parent::saveValidated($validated);
        app(ThemeOptions::class)->flush();

        return $saved;
    }

    protected function settingKey(string $fieldName): string
    {
        return ThemeOptions::key($this->themeId, $fieldName);
    }

    protected function makeField(array $rawField): Field
    {
        $field = parent::makeField($rawField);

        // Font pickers without options offer the bundled list of web-safe and popular Google fonts.
        if (($rawField['type'] ?? null) === 'font' && empty($rawField['options'])) {
            $field->options(array_map(fn (string $font): array => ['value' => $font, 'label' => $font], ThemeFonts::FAMILIES));
        }

        return $field;
    }

    protected function defaultRules(string $type, array $rawField): array
    {
        $required = ! empty($rawField['required']) ? 'required' : 'nullable';

        return match ($type) {
            Field::TYPE_TOGGLE, Field::TYPE_CHECKBOX => ['nullable', 'boolean'],
            Field::TYPE_NUMBER, Field::TYPE_RANGE, Field::TYPE_CURRENCY => [$required, 'numeric'],
            Field::TYPE_EMAIL => [$required, 'email', 'max:255'],
            Field::TYPE_URL => [$required, 'string', 'max:2048', 'regex:'.self::SAFE_URL_PATTERN],
            Field::TYPE_TEXTAREA => [$required, 'string', 'max:5000'],
            Field::TYPE_IMAGE, Field::TYPE_MEDIA => [$required, 'string', 'max:2048'],
            Field::TYPE_COLOR => [$required, 'string', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            Field::TYPE_DATE, Field::TYPE_DATETIME => [$required, 'date'],
            Field::TYPE_SELECT, Field::TYPE_RADIO, 'image_select' => [$required, 'in:'.implode(',', $this->optionValues($rawField))],
            'font' => [$required, 'string', 'max:100', 'regex:/^[A-Za-z0-9 \-]+$/'],
            Field::TYPE_MULTI_SELECT => [$required, 'array'],
            default => [$required, 'string', 'max:255'],
        };
    }

    /**
     * @param  array<string, mixed>  $rawField
     * @return array<int, string>
     */
    private function optionValues(array $rawField): array
    {
        return array_map(
            fn ($option): string => (string) (is_array($option) ? ($option['value'] ?? '') : $option),
            (array) ($rawField['options'] ?? []),
        );
    }
}
