<?php

namespace Frnkln\Plugins\Forms;

use Frnkln\Forms\SchemaSettingsForm;
use Illuminate\Support\Facades\File;

/**
 * Settings page of a plugin, declared in resources/plugins/{plugin}/config/settings_schema.(json|php)
 * and stored as `{plugin}.{field}` settings.
 */
class PluginSettingsForm extends SchemaSettingsForm
{
    /**
     * @param  array<string, mixed>|null  $schemaData
     */
    public function __construct(protected string $pluginId, ?array $schemaData = null)
    {
        parent::__construct($schemaData ?? self::loadSchema($pluginId) ?? []);
    }

    public function getPluginId(): string
    {
        return $this->pluginId;
    }

    public function getSchemaTitle(): string
    {
        return __($this->schemaData['title'] ?? ucfirst($this->pluginId).' Settings');
    }

    protected function settingKey(string $fieldName): string
    {
        return "{$this->pluginId}.{$fieldName}";
    }

    /**
     * Load settings_schema from JSON or PHP file in plugin directory.
     *
     * @return array<string, mixed>|null
     */
    public static function loadSchema(string $pluginId): ?array
    {
        $pluginPath = resource_path('plugins/'.$pluginId);

        $jsonFile = $pluginPath.'/config/settings_schema.json';
        if (File::exists($jsonFile)) {
            $decoded = json_decode(File::get($jsonFile), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $phpFile = $pluginPath.'/config/settings_schema.php';
        if (File::exists($phpFile)) {
            $data = require $phpFile;
            if (is_array($data)) {
                return $data;
            }
        }

        return null;
    }

    public static function hasSchema(string $pluginId): bool
    {
        return self::loadSchema($pluginId) !== null;
    }
}
