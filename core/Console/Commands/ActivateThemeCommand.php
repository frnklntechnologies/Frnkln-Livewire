<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;

class ActivateThemeCommand extends Command
{
    protected $signature = 'frnkln:theme:activate {name : The theme ID to activate}';

    protected $aliases = ['theme:activate', 'cms:theme:activate'];

    protected $description = 'Activate a specific CMS theme';

    public function handle(ThemeManager $themeManager): int
    {
        $name = $this->argument('name');

        if (! $themeManager->has($name)) {
            $this->error("Theme [{$name}] not found. Use 'theme:list' to see installed themes.");

            return 1;
        }

        $success = $themeManager->activate($name);

        if (! $success) {
            $this->error($themeManager->getLastError() ?: "Failed to activate theme [{$name}].");

            return 1;
        }

        // Auto-publish assets
        $themeManager->publishAssets($name);

        $theme = $themeManager->get($name);
        $themeName = $theme['manifest']['name'] ?? $name;

        $this->info("Theme [{$themeName}] activated successfully!");

        return 0;
    }
}
