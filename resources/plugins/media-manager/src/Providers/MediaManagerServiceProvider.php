<?php

namespace Plugins\MediaManager\Providers;

use App\Models\Setting;
use App\Policies\MediaPolicy;
use App\Services\UiBlocksRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Plugins\MediaManager\Console\Commands\PruneMediaChunksCommand;
use Plugins\MediaManager\MediaManagerPlugin;
use Plugins\MediaManager\Models\Media;

class MediaManagerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../../config/media-manager.php',
            'media-manager'
        );

        // Register plugin instance
        $this->app->singleton(MediaManagerPlugin::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        // Load routes
        $this->loadRoutesFrom($pluginPath.'/routes/web.php');

        // Load migrations
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');

        // Load views (if needed for future Blade templates)
        $this->loadViewsFrom($pluginPath.'/resources/views', 'media-manager');

        // Load translations
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'media');

        // Publish config and register commands
        if ($this->app->runningInConsole()) {
            $this->publishes([
                $pluginPath.'/config/media-manager.php' => config_path('media-manager.php'),
            ], 'media-manager-config');

            $this->commands([
                PruneMediaChunksCommand::class,
            ]);
        }

        // Register page props for the UI Blocks modal (media block)
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $this->app->make(UiBlocksRegistry::class)->register(fn () => [
                'hasMediaManager' => true,
            ]);
        }

        // Configure storage disks from database settings
        $this->configureStorageDisks();

        // Register policies if needed
        $this->registerPolicies();
    }

    /**
     * Configure storage disks dynamically from settings
     */
    protected function configureStorageDisks(): void
    {
        try {
            $settings = Setting::getAllSettingsMap();

            $get = fn ($key, $default = null) => $settings["media.{$key}"] ?? $default;

            $driver = $get('driver', 'local');

            if ($driver === 's3') {
                $key = $get('s3_key');
                $secret = $get('s3_secret');
                $region = $get('s3_region', 'us-east-1');
                $bucket = $get('s3_bucket');
                $url = $get('s3_url');
                $endpoint = $get('s3_endpoint');

                if ($key && $secret && $bucket) {
                    config([
                        'filesystems.disks.s3.key' => $key,
                        'filesystems.disks.s3.secret' => $secret,
                        'filesystems.disks.s3.region' => $region,
                        'filesystems.disks.s3.bucket' => $bucket,
                        'filesystems.disks.s3.url' => $url ?: null,
                        'filesystems.disks.s3.endpoint' => $endpoint ?: null,
                    ]);
                }
            } elseif ($driver === 'wasabi') {
                $key = $get('wasabi_key');
                $secret = $get('wasabi_secret');
                $region = $get('wasabi_region', 'us-east-1');
                $bucket = $get('wasabi_bucket');
                $url = $get('wasabi_url');
                $endpoint = $get('wasabi_endpoint', 'https://s3.wasabisys.com');

                if ($key && $secret && $bucket) {
                    config([
                        'filesystems.disks.wasabi.key' => $key,
                        'filesystems.disks.wasabi.secret' => $secret,
                        'filesystems.disks.wasabi.region' => $region,
                        'filesystems.disks.wasabi.bucket' => $bucket,
                        'filesystems.disks.wasabi.url' => $url ?: null,
                        'filesystems.disks.wasabi.endpoint' => $endpoint ?: "https://s3.{$region}.wasabisys.com",
                    ]);
                }
            } elseif ($driver === 'r2') {
                $key = $get('r2_key');
                $secret = $get('r2_secret');
                $bucket = $get('r2_bucket');
                $url = $get('r2_url');
                $accountId = $get('r2_account_id');
                $endpoint = $get('r2_endpoint');
                if (! $endpoint && $accountId) {
                    $endpoint = "https://{$accountId}.r2.cloudflarestorage.com";
                }

                if ($key && $secret && $bucket) {
                    config([
                        'filesystems.disks.r2.key' => $key,
                        'filesystems.disks.r2.secret' => $secret,
                        'filesystems.disks.r2.region' => 'auto',
                        'filesystems.disks.r2.bucket' => $bucket,
                        'filesystems.disks.r2.url' => $url ?: null,
                        'filesystems.disks.r2.endpoint' => $endpoint ?: null,
                        'filesystems.disks.r2.use_path_style_endpoint' => false,
                    ]);
                }
            } elseif ($driver === 'do_spaces') {
                $key = $get('do_spaces_key');
                $secret = $get('do_spaces_secret');
                $region = $get('do_spaces_region', 'nyc3');
                $bucket = $get('do_spaces_bucket');
                $url = $get('do_spaces_url');
                $endpoint = $get('do_spaces_endpoint', "https://{$region}.digitaloceanspaces.com");

                if ($key && $secret && $bucket) {
                    config([
                        'filesystems.disks.do_spaces.key' => $key,
                        'filesystems.disks.do_spaces.secret' => $secret,
                        'filesystems.disks.do_spaces.region' => $region,
                        'filesystems.disks.do_spaces.bucket' => $bucket,
                        'filesystems.disks.do_spaces.url' => $url ?: null,
                        'filesystems.disks.do_spaces.endpoint' => $endpoint ?: "https://{$region}.digitaloceanspaces.com",
                        'filesystems.disks.do_spaces.use_path_style_endpoint' => false,
                    ]);
                }
            } elseif ($driver === 'bunny') {
                $key = $get('bunny_key');
                $secret = $get('bunny_secret');
                $region = $get('bunny_region', 'de');
                $bucket = $get('bunny_bucket');
                $url = $get('bunny_url');
                $endpoint = $get('bunny_endpoint');
                if (! $endpoint) {
                    $endpoint = $region === 'de' ? 'https://storage.bunnycdn.com' : "https://{$region}.storage.bunnycdn.com";
                }

                if ($key && $secret && $bucket) {
                    config([
                        'filesystems.disks.bunny.key' => $key,
                        'filesystems.disks.bunny.secret' => $secret,
                        'filesystems.disks.bunny.region' => $region,
                        'filesystems.disks.bunny.bucket' => $bucket,
                        'filesystems.disks.bunny.url' => $url ?: null,
                        'filesystems.disks.bunny.endpoint' => $endpoint,
                        'filesystems.disks.bunny.use_path_style_endpoint' => false,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Fail silently during early boot/migration
        }
    }

    /**
     * Register model policies
     */
    protected function registerPolicies(): void
    {
        Gate::policy(Media::class, MediaPolicy::class);
    }
}
