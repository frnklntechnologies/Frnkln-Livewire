<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\Forms\PluginSettingsForm;
use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ValidatePluginCommand extends Command
{
    protected $signature = 'frnkln:plugin:validate {plugin? : The specific plugin ID to validate}';

    protected $aliases = ['plugin:validate', 'cms:plugin:validate'];

    protected $description = 'Audit and validate plugin integrity, manifests, schemas, and dependencies';

    public function handle(PluginManager $pluginManager): int
    {
        $targetPlugin = $this->argument('plugin');
        $plugins = $targetPlugin ? [$targetPlugin => $pluginManager->get($targetPlugin)] : $pluginManager->all();

        if (empty($plugins) || ($targetPlugin && ! $pluginManager->has($targetPlugin))) {
            $this->error("Plugin [{$targetPlugin}] not found.");

            return 1;
        }

        $this->info('Starting Plugin System Audit & Validation...');
        $this->newLine();

        $rows = [];
        $hasErrors = false;

        foreach ($plugins as $id => $plugin) {
            $issues = [];
            $status = '<fg=green>PASS</>';

            $path = $plugin['path'] ?? resource_path('plugins/'.$id);
            $manifest = $plugin['manifest'] ?? [];

            // 1. Validate manifest
            if (empty($manifest['name'])) {
                $issues[] = 'Missing name in plugin.json';
            }
            if (empty($manifest['provider'])) {
                $issues[] = 'Missing provider in plugin.json';
            } elseif (! class_exists($manifest['provider'])) {
                $issues[] = "Provider class [{$manifest['provider']}] does not exist";
            }

            // 2. Validate dependencies
            $deps = $manifest['dependencies'] ?? [];
            foreach ($deps as $dep) {
                if (! $pluginManager->has($dep)) {
                    $issues[] = "Missing required dependency plugin [{$dep}]";
                } elseif (! $pluginManager->isEnabled($dep)) {
                    $issues[] = "Required dependency [{$dep}] is installed but disabled";
                }
            }

            // 3. Validate settings_schema if present
            $schemaFile = $path.'/config/settings_schema.json';
            if (File::exists($schemaFile)) {
                $content = File::get($schemaFile);
                $decoded = json_decode($content, true);
                if ($decoded === null) {
                    $issues[] = 'Invalid JSON in config/settings_schema.json';
                } elseif (empty($decoded['sections']) && empty($decoded['fields'])) {
                    $issues[] = 'settings_schema.json missing sections or fields';
                }
            }

            // 4. Validate routes file
            $routesFile = $path.'/routes/web.php';
            if (! File::exists($routesFile)) {
                $issues[] = 'Missing routes/web.php';
            }

            if (! empty($issues)) {
                $status = '<fg=red>FAIL</>';
                $hasErrors = true;
            }

            $rows[] = [
                $id,
                $manifest['name'] ?? $id,
                $manifest['version'] ?? '1.0.0',
                $plugin['enabled'] ? '<fg=green>Enabled</>' : '<fg=yellow>Disabled</>',
                PluginSettingsForm::hasSchema($id) ? '<fg=cyan>Yes</>' : 'No',
                $status,
                empty($issues) ? '<fg=green>All checks passed</>' : implode('; ', $issues),
            ];
        }

        $this->table(
            ['ID', 'Name', 'Version', 'Status', 'Schema', 'Result', 'Details'],
            $rows
        );

        $this->newLine();

        if ($hasErrors) {
            $this->error('Plugin validation finished with errors.');

            return 1;
        }

        $this->info('All plugins validated successfully!');

        return 0;
    }
}
