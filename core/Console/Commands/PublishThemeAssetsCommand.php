<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;

class PublishThemeAssetsCommand extends Command
{
    protected $signature = 'frnkln:theme:publish {name? : Optional theme ID to publish}';

    protected $aliases = ['theme:publish', 'cms:theme:publish'];

    protected $description = 'Publish public assets of installed themes';

    public function handle(ThemeManager $themeManager): int
    {
        $name = $this->argument('name');

        if ($name && ! $themeManager->has($name)) {
            $this->error("Theme [{$name}] not found.");

            return 1;
        }

        $success = $themeManager->publishAssets($name);

        if ($success) {
            $target = $name ? "theme [{$name}]" : 'all themes';
            $this->info("Assets for {$target} published successfully to public/vendor/themes/");

            return 0;
        }

        $this->error('Failed to publish theme assets.');

        return 1;
    }
}
