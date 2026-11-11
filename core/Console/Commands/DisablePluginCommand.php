<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;

class DisablePluginCommand extends Command
{
    protected $signature = 'frnkln:plugin:disable {name}';

    protected $aliases = ['plugin:disable', 'cms:plugin:disable'];

    protected $description = 'Disable a CMS plugin';

    public function handle(PluginManager $pluginManager)
    {
        $name = strtolower($this->argument('name'));

        if ($pluginManager->disable($name)) {
            $this->info("Plugin {$name} disabled successfully.");

            return 0;
        }

        $this->error("Failed to disable plugin [{$name}]: ".$pluginManager->getLastError());

        return 1;
    }
}
