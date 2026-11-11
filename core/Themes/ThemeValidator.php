<?php

namespace Frnkln\Themes;

use Frnkln\Themes\Settings\ThemeSettingsSchema;
use Illuminate\Support\Facades\Validator;

/**
 * Validates theme.json manifests. Pure validation — no I/O.
 */
class ThemeValidator
{
    /**
     * @return array<string, array<string>> Errors keyed by field. Empty on success.
     */
    public function validate(array $manifest): array
    {
        $validator = Validator::make($manifest, [
            'id' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9\-]*$/'],
            'name' => ['required', 'string', 'max:150'],
            'version' => ['nullable', 'string', 'regex:/^\d+\.\d+\.\d+/'],
            'author' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'provider' => ['nullable', 'string', 'max:250'],
            'minimum_core_version' => ['nullable', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'supports' => ['nullable', 'array', 'list', 'max:50'],
            'supports.*' => ['string', 'max:64', 'regex:/^[a-z][a-z0-9\-]*$/'],
        ]);

        return $validator->fails() ? $validator->errors()->toArray() : [];
    }

    /**
     * Problems of the theme's optional config/settings_schema.(json|php) (empty when absent or valid).
     *
     * @return array<int, string>
     */
    public function validateSettingsSchema(string $themePath): array
    {
        $hasFile = file_exists($themePath.'/config/settings_schema.json') || file_exists($themePath.'/config/settings_schema.php');
        if (! $hasFile) {
            return [];
        }

        $schema = ThemeSettingsSchema::load($themePath);

        return $schema === null
            ? ['config/settings_schema is not valid JSON (or the PHP file does not return an array).']
            : ThemeSettingsSchema::errors($schema);
    }

    public function meetsCoreVersion(array $manifest): bool
    {
        $required = $manifest['minimum_core_version'] ?? null;
        if (! $required) {
            return true;
        }

        $current = (string) config('frnkln.version', '0.0.0');

        return version_compare($current, $required, '>=');
    }
}
