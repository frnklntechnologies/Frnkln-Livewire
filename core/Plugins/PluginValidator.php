<?php

namespace Frnkln\Plugins;

use Illuminate\Support\Facades\Validator;

/**
 * Validates plugin.json manifests and enforces blacklist / core version
 * constraints. Pure validation logic — no I/O, no side effects.
 */
class PluginValidator
{
    /**
     * Validate a decoded plugin.json structure.
     *
     * @return array<string, array<string>> Errors keyed by field. Empty on success.
     */
    public function validate(array $manifest): array
    {
        $validator = Validator::make($manifest, [
            'id' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9\-]*$/'],
            'name' => ['required', 'string', 'max:150'],
            'provider' => ['required', 'string', 'max:250'],
            'class' => ['nullable', 'string', 'max:250'],
            'version' => ['nullable', 'string', 'regex:/^\d+\.\d+\.\d+/'],
            'description' => ['nullable', 'string', 'max:1000'],
            'author' => ['nullable', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:100'],
            'dependencies' => ['nullable', 'array', 'max:20'],
            'dependencies.*' => ['string', 'max:100'],
            'minimum_core_version' => ['nullable', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'permissions_namespace' => ['nullable', 'string', 'max:100'],
            'namespace' => ['nullable', 'string', 'max:200'],
        ]);

        return $validator->fails() ? $validator->errors()->toArray() : [];
    }

    /**
     * Is this plugin id blacklisted in config/frnkln.php?
     */
    public function isBlacklisted(string $pluginId): bool
    {
        return in_array(
            $pluginId,
            (array) config('frnkln.plugins.blacklist', []),
            true
        );
    }

    /**
     * Does the plugin's declared minimum_core_version match the running core?
     */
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
