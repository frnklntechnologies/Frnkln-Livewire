<?php

namespace App\Console\Commands;

use Frnkln\Plugins\PluginManager;
use Illuminate\Console\Command;

class SyncPluginPermissions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'plugins:sync-permissions {plugin? : The ID of the plugin to sync (optional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync permissions defined in plugin config files to the database';

    /**
     * Execute the console command.
     */
    public function handle(PluginManager $manager)
    {
        $pluginId = $this->argument('plugin');

        if ($pluginId) {
            $this->info("Syncing permissions for plugin: {$pluginId}");
        } else {
            $this->info('Syncing permissions for all enabled plugins...');
        }

        try {
            $manager->syncPermissions($pluginId);
            $this->info('Permissions synced successfully.');
        } catch (\Exception $e) {
            $this->error('Error syncing permissions: '.$e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
