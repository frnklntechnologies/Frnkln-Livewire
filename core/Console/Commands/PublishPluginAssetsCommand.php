<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;

class PublishPluginAssetsCommand extends Command
{
    protected $signature = 'frnkln:plugin:publish {name? : The ID of the plugin to publish assets for}';

    protected $aliases = ['plugin:publish', 'cms:plugin:publish'];

    protected $description = 'Publish public assets of plugins to public/vendor/plugins/{id}';

    public function handle(PluginManager $pluginManager): int
    {
        $name = $this->argument('name') ? strtolower($this->argument('name')) : null;

        $this->info($name ? "Publishing assets for plugin [{$name}]..." : 'Publishing assets for all enabled plugins...');

        $published = $pluginManager->publishAssets($name);

        if (empty($published)) {
            $this->warn($name ? "No public assets found for plugin [{$name}]." : 'No plugin public assets found to publish.');

            return 0;
        }

        foreach ($published as $pluginId) {
            $this->info("Published assets for [{$pluginId}] to public/vendor/plugins/{$pluginId}");
        }

        return 0;
    }
}
