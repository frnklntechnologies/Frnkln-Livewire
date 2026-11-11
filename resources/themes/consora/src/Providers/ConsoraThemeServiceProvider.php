<?php

namespace Themes\Consora\Providers;

use App\Services\UiBlocksRegistry;
use Illuminate\Support\ServiceProvider;
use Themes\Consora\Blocks\ConsoraBlocks;
use Themes\Consora\Console\SeedDemoCommand;

/**
 * Registered by the ThemeManager while Consora is the active theme: loads the theme translations
 * and contributes the Consora sections to the Visual Builder.
 */
class ConsoraThemeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(dirname(__DIR__, 2).'/resources/lang', 'consora');

        if ($this->app->bound(UiBlocksRegistry::class)) {
            $this->app->make(UiBlocksRegistry::class)->registerBlocks(fn (): array => ConsoraBlocks::definitions());
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SeedDemoCommand::class]);
        }
    }
}
