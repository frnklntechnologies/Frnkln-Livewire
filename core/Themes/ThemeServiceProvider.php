<?php

namespace Frnkln\Themes;

use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\Blocks\ThemeBlockLoader;
use Frnkln\Themes\Services\ThemeAssetManager;
use Frnkln\Themes\Services\ThemeLifecycleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeValidator::class, fn () => new ThemeValidator);

        $this->app->singleton(ThemeAssetManager::class, fn () => new ThemeAssetManager);

        $this->app->singleton(ThemeBlockLoader::class, fn () => new ThemeBlockLoader);

        $this->app->singleton(ThemeManifest::class, function ($app) {
            return new ThemeManifest(
                $app->make(Filesystem::class),
                $app->make(ThemeValidator::class),
                (string) config('frnkln.themes.path', resource_path('themes')),
                (string) config('frnkln.themes.manifest', base_path('bootstrap/cache/themes.php')),
                $app->make(ThemeBlockLoader::class),
            );
        });

        $this->app->singleton(ThemeLifecycleManager::class, function ($app) {
            return new ThemeLifecycleManager(
                $app->make(ThemeManifest::class),
                $app->make(ThemeValidator::class),
                $app->make(ThemeAssetManager::class),
            );
        });

        $this->app->singleton(ThemeManager::class, function ($app) {
            return new ThemeManager(
                $app->make(ThemeManifest::class),
                $app->make(ThemeValidator::class),
                $app->make(ThemeAssetManager::class),
                $app->make(ThemeLifecycleManager::class),
            );
        });

        $this->app->singleton(ThemeBlockCatalog::class, fn ($app) => new ThemeBlockCatalog($app->make(ThemeManager::class)));
    }

    public function boot(): void
    {
        $themeManager = $this->app->make(ThemeManager::class);
        $themeManager->discover();
        $themeManager->registerAutoload();
        $themeManager->registerActiveProvider();

        $this->app->make(ThemeBlockCatalog::class)->registerActive();
    }
}
