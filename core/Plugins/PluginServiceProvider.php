<?php

namespace Frnkln\Plugins;

use Frnkln\Plugins\Hooks\HookManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

class PluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PluginValidator::class, fn () => new PluginValidator);

        $this->app->singleton(HookManager::class, fn () => new HookManager);

        $this->app->singleton(PluginManifest::class, function ($app) {
            return new PluginManifest(
                $app->make(Filesystem::class),
                $app->make(PluginValidator::class),
                (string) config('frnkln.plugins.path', resource_path('plugins')),
                (string) config('frnkln.plugins.manifest', base_path('bootstrap/cache/plugins.php')),
            );
        });

        $this->app->singleton(PluginManager::class, function ($app) {
            return new PluginManager(
                $app->make(PluginManifest::class),
                $app->make(PluginValidator::class),
            );
        });
    }

    public function boot(): void
    {
        $pluginManager = $this->app->make(PluginManager::class);

        // Order matters: discover reads the cached manifest, then we wire up
        // PSR-4 autoload for every plugin's src/ directory before any plugin
        // service provider is resolved (fixes C3 from the Phase 0 audit).
        $pluginManager->discover();
        $pluginManager->registerAutoload();
        $pluginManager->registerProviders();
        $pluginManager->bootPlugins();
    }
}
