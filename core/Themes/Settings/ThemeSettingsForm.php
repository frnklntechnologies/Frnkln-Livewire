<?php

namespace Frnkln\Themes\Settings;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\SchemaSettingsForm;
use Frnkln\Themes\ThemeManager;

/**
 * The extra settings tabs of the active theme (see ThemeSettingsSchema), stored as `theme.{field}`.
 * Switching themes switches the tabs; values of other themes stay stored and come back with them.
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
     * Form of the active theme, or null when it declares no (valid) settings schema.
     */
    public static function forActiveTheme(): ?self
    {
        $theme = app(ThemeManager::class)->activeManifest();
        if (! $theme) {
            return null;
        }

        return self::forTheme((string) $theme['id'], self::absolutePath((string) ($theme['path'] ?? '')));
    }

    public static function forTheme(string $themeId, string $themePath): ?self
    {
        $schema = ThemeSettingsSchema::load($themePath);
        if ($schema === null) {
            return null;
        }

        $errors = ThemeSettingsSchema::errors($schema);
        if ($errors !== []) {
            logger()->warning("Theme [{$themeId}] settings schema ignored: ".implode(' ', $errors));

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

    protected function settingKey(string $fieldName): string
    {
        return "theme.{$fieldName}";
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
            Field::TYPE_SELECT, Field::TYPE_RADIO => [$required, 'in:'.implode(',', $this->optionValues($rawField))],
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

    private static function absolutePath(string $path): string
    {
        if ($path === '' || preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path)) {
            return $path;
        }

        return base_path($path);
    }
}
