<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;

class DeleteThemeCommand extends Command
{
    protected $signature = 'frnkln:theme:delete {name}';

    protected $aliases = ['theme:delete', 'cms:theme:delete', 'theme:remove'];

    protected $description = 'Uninstall and delete a theme and its assets';

    public function handle(ThemeManager $themeManager)
    {
        $name = strtolower($this->argument('name'));

        if (! $this->confirm("Are you sure you want to delete theme [{$name}] and its assets?")) {
            $this->info('Operation cancelled.');

            return 0;
        }

        if ($themeManager->delete($name)) {
            $this->info("Theme [{$name}] deleted successfully.");

            return 0;
        }

        $this->error("Failed to delete theme [{$name}]: ".$themeManager->getLastError());

        return 1;
    }
}
