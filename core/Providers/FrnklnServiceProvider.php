<?php

namespace Frnkln\Providers;

use Frnkln\Console\Commands\ActivateThemeCommand;
use Frnkln\Console\Commands\CreatePluginCommand;
use Frnkln\Console\Commands\CreateThemeCommand;
use Frnkln\Console\Commands\DeletePluginCommand;
use Frnkln\Console\Commands\DeleteThemeCommand;
use Frnkln\Console\Commands\DisablePluginCommand;
use Frnkln\Console\Commands\EnablePluginCommand;
use Frnkln\Console\Commands\EncryptSettingsCommand;
use Frnkln\Console\Commands\ListThemesCommand;
use Frnkln\Console\Commands\MakeCrudCommand;
use Frnkln\Console\Commands\PublishPluginAssetsCommand;
use Frnkln\Console\Commands\PublishThemeAssetsCommand;
use Frnkln\Console\Commands\ThemeBlocksCommand;
use Frnkln\Console\Commands\ThemeDemoCommand;
use Frnkln\Console\Commands\ValidatePluginCommand;
use Frnkln\Core\Frnkln;
use Frnkln\Dashboard\DashboardWidgetManager;
use Frnkln\Plugins\Hooks\HookManager;
use Frnkln\Plugins\PluginManager;
use Frnkln\Plugins\PluginManifest;
use Frnkln\Support\PanelSections\PanelSectionManager;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\ThemeManifest;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class FrnklnServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->bound(HookManager::class)) {
            $this->app->singleton(HookManager::class, fn () => new HookManager);
        }

        // Note: PluginManager and ThemeManager singletons are registered by their
        // own service providers (Frnkln\Plugins\PluginServiceProvider and
        // Frnkln\Themes\ThemeServiceProvider). We only reference them here.

        $this->app->singleton(PanelSectionManager::class, function () {
            return new PanelSectionManager;
        });

        $this->app->singleton(DashboardWidgetManager::class, function () {
            return new DashboardWidgetManager;
        });

        $this->app->singleton('frnkln', function ($app) {
            return new Frnkln(
                $app->make(PluginManager::class),
                $app->make(ThemeManager::class),
                $app->make(HookManager::class)
            );
        });
    }

    public function boot(): void
    {
        $this->registerBlueprintMacros();
        $this->registerRateLimiters();

        if ($this->app->runningInConsole()) {
            $this->registerOptimizeHooks();
            $this->commands([
                CreatePluginCommand::class,
                EnablePluginCommand::class,
                DisablePluginCommand::class,
                DeletePluginCommand::class,
                PublishPluginAssetsCommand::class,
                ValidatePluginCommand::class,
                CreateThemeCommand::class,
                ListThemesCommand::class,
                ActivateThemeCommand::class,
                PublishThemeAssetsCommand::class,
                DeleteThemeCommand::class,
                ThemeBlocksCommand::class,
                ThemeDemoCommand::class,
                MakeCrudCommand::class,
                EncryptSettingsCommand::class,
            ]);
        }
    }

    /**
     * Hook into Laravel optimize and optimize:clear lifecycle commands
     * to manage plugin and theme manifest caches seamlessly.
     */
    private function registerOptimizeHooks(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            if ($event->command === 'optimize:clear') {
                if ($this->app->bound(PluginManifest::class)) {
                    $this->app->make(PluginManifest::class)->delete();
                }
                if ($this->app->bound(ThemeManifest::class)) {
                    $this->app->make(ThemeManifest::class)->delete();
                }
            } elseif ($event->command === 'optimize') {
                if ($this->app->bound(PluginManifest::class)) {
                    $this->app->make(PluginManifest::class)->rebuild();
                }
                if ($this->app->bound(ThemeManifest::class)) {
                    $this->app->make(ThemeManifest::class)->rebuild();
                }
            }
        });
    }

    /**
     * Named rate limiters plugin authors can opt in to via the
     * `throttle:<name>` middleware. Left unapplied by default so existing
     * routes are unaffected — adopt per-route as needed.
     *
     *  throttle:frnkln.write       — 60/min per authenticated user (or IP
     *                                as fallback). For POST/PUT/PATCH on
     *                                dashboard mutation endpoints.
     *  throttle:frnkln.destructive — 20/min per user/IP. For DELETE and
     *                                bulk-destroy endpoints.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('frnkln.write', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });

        RateLimiter::for('frnkln.destructive', function (Request $request) {
            return Limit::perMinute(20)->by(optional($request->user())->id ?: $request->ip());
        });
    }

    /**
     * Register standard database blueprint macros to enforce consistent
     * UUID, timestamps, soft-deletes, and user attribution across core and plugins.
     */
    private function registerBlueprintMacros(): void
    {
        if (! Blueprint::hasMacro('frnklnStandardColumns')) {
            Blueprint::macro('frnklnStandardColumns', function () {
                /** @var Blueprint $this */
                $this->uuid('uuid')->nullable()->unique();
                $this->timestamps();
                $this->softDeletes();
                $this->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $this->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (! Blueprint::hasMacro('dropFrnklnStandardColumns')) {
            Blueprint::macro('dropFrnklnStandardColumns', function () {
                /** @var Blueprint $this */
                $this->dropForeign(['created_by']);
                $this->dropForeign(['updated_by']);
                $this->dropColumn(['uuid', 'created_by', 'updated_by']);
                $this->dropTimestamps();
                $this->dropSoftDeletes();
            });
        }
    }
}
