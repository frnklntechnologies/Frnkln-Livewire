<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;

class EnablePluginCommand extends Command
{
    protected $signature = 'frnkln:plugin:enable {name}';

    protected $aliases = ['plugin:enable', 'cms:plugin:enable'];

    protected $description = 'Enable a CMS plugin';

    public function handle(PluginManager $pluginManager)
    {
        $name = strtolower($this->argument('name'));

        if ($pluginManager->enable($name)) {
            $this->info("Plugin {$name} enabled successfully.");

            return 0;
        }

        $this->error("Failed to enable plugin [{$name}]: ".$pluginManager->getLastError());

        return 1;
    }
}
