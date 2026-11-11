<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;

class DeletePluginCommand extends Command
{
    protected $signature = 'frnkln:plugin:delete {name}';

    protected $aliases = ['plugin:delete', 'cms:plugin:delete', 'plugin:remove'];

    protected $description = 'Uninstall and delete a CMS plugin and its database migrations';

    public function handle(PluginManager $pluginManager)
    {
        $name = strtolower($this->argument('name'));

        if (! $this->confirm("Are you sure you want to delete plugin [{$name}] and rollback its database migrations?")) {
            $this->info('Operation cancelled.');

            return 0;
        }

        if ($pluginManager->delete($name)) {
            $this->info("Plugin [{$name}] deleted successfully.");

            return 0;
        }

        $this->error("Failed to delete plugin [{$name}]: ".$pluginManager->getLastError());

        return 1;
    }
}
