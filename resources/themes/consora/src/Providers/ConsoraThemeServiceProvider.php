<?php

namespace Themes\Consora\Providers;

use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Illuminate\Support\ServiceProvider;
use Themes\Consora\Console\SeedDemoCommand;
use Themes\Consora\Support\Consora;

/**
 * Registered by the ThemeManager while Consora is the active theme: loads the theme translations and provides
 * the `icons` option set used by the blocks in blocks/ (which the core discovers on its own).
 */
class ConsoraThemeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(dirname(__DIR__, 2).'/resources/lang', 'consora');

        if ($this->app->bound(ThemeBlockCatalog::class)) {
            $this->app->make(ThemeBlockCatalog::class)->registerOptionSet('consora', 'icons', fn (): array => Consora::iconOptions());
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SeedDemoCommand::class]);
        }
    }
}
