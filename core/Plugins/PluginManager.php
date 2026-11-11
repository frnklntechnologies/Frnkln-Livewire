<?php

namespace Frnkln\Plugins;

use App\Services\TranslationService;
use Composer\Autoload\ClassLoader;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Plugins\Exceptions\PluginException;
use Frnkln\Plugins\Services\PluginAssetManager;
use Frnkln\Plugins\Services\PluginExtensionRegistry;
use Frnkln\Plugins\Services\PluginLifecycleManager;
use Frnkln\Plugins\Services\PluginMenuRegistry;
use Frnkln\Plugins\Services\PluginPermissionManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class PluginManager
{
    protected array $plugins = [];

    protected array $enabled = [];

    protected bool $discovered = false;

    protected bool $enabledLoaded = false;

    protected bool $autoloadRegistered = false;

    protected ?string $lastError = null;

    protected PluginLifecycleManager $lifecycleManager;

    protected PluginAssetManager $assetManager;

    protected PluginPermissionManager $permissionManager;

    protected PluginMenuRegistry $menuRegistry;

    protected PluginExtensionRegistry $extensionRegistry;

    public function __construct(
        protected PluginManifest $manifest,
        protected PluginValidator $validator,
        ?PluginLifecycleManager $lifecycleManager = null,
        ?PluginAssetManager $assetManager = null,
        ?PluginPermissionManager $permissionManager = null,
        ?PluginMenuRegistry $menuRegistry = null,
        ?PluginExtensionRegistry $extensionRegistry = null,
    ) {
        $this->assetManager = $assetManager ?? new PluginAssetManager;
        $this->permissionManager = $permissionManager ?? new PluginPermissionManager;
        $this->extensionRegistry = $extensionRegistry ?? new PluginExtensionRegistry;
        $this->menuRegistry = $menuRegistry ?? new PluginMenuRegistry;
        $this->lifecycleManager = $lifecycleManager ?? new PluginLifecycleManager(
            $this->manifest,
            $this->validator,
            $this->assetManager,
            $this->permissionManager,
            $this->extensionRegistry,
        );
    }

    /**
     * Populate the in-memory plugin list from the cached manifest.
     */
    public function discover(): void
    {
        if ($this->discovered) {
            return;
        }

        $this->loadEnabled();

        $this->plugins = [];
        foreach ($this->manifest->getManifest() as $id => $entry) {
            $this->plugins[$id] = [
                'path' => $entry['path'],
                'manifest' => $entry['manifest'],
                'namespace' => $entry['namespace'] ?? null,
                'enabled' => in_array($id, $this->enabled, true),
            ];
        }

        $this->discovered = true;
    }

    /**
     * Register PSR-4 autoload for every discovered plugin's `src/` directory.
     */
    public function registerAutoload(): void
    {
        if ($this->autoloadRegistered) {
            return;
        }

        $loader = $this->getComposerClassLoader();
        if (! $loader) {
            return;
        }

        foreach ($this->plugins as $plugin) {
            $namespace = $plugin['namespace'] ?? null;
            if (! $namespace) {
                continue;
            }

            $srcPath = $plugin['path'].'/src';
            if (is_dir($srcPath)) {
                $loader->setPsr4($namespace, [$srcPath]);
            }
        }

        $this->autoloadRegistered = true;
    }

    protected function getComposerClassLoader(): ?ClassLoader
    {
        foreach (spl_autoload_functions() as $fn) {
            if (is_array($fn) && isset($fn[0]) && $fn[0] instanceof ClassLoader) {
                return $fn[0];
            }
        }

        return null;
    }

    /**
     * Lazy-load the enabled plugin list from cache or the settings table.
     */
    protected function loadEnabled(): void
    {
        if ($this->enabledLoaded) {
            return;
        }

        try {
            $cached = Cache::get('plugins.enabled');
            if (is_array($cached)) {
                $this->enabled = $cached;
                $this->enabledLoaded = true;

                return;
            }

            $value = DB::table('settings')->where('key', 'plugins.enabled')->value('value');
            if ($value !== null) {
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                $this->enabled = is_array($decoded) ? $decoded : [];
                $this->enabledLoaded = true;
                Cache::put('plugins.enabled', $this->enabled, 86400);

                return;
            }
        } catch (Throwable) {
            // DB or cache not ready (e.g. during initial migration or artisan cache:clear) — fall through.
        }

        $this->enabled = array_keys($this->manifest->getManifest());
        $this->enabledLoaded = true;
    }

    public function reset(): void
    {
        $this->discovered = false;
        $this->enabledLoaded = false;
        $this->plugins = [];
        $this->enabled = [];
        $this->menuRegistry->clearCache();
        $this->extensionRegistry->clearCache();
        $this->clearTranslationCache();
    }

    public function all(): array
    {
        $this->discover();

        return $this->plugins;
    }

    public function enabled(): array
    {
        $this->discover();

        return array_filter($this->plugins, fn ($plugin) => $plugin['enabled']);
    }

    public function get(string $pluginId): ?array
    {
        $this->discover();
        if (! isset($this->plugins[$pluginId])) {
            $this->reset();
            $this->discover();
        }

        return $this->plugins[$pluginId] ?? null;
    }

    public function has(string $pluginId): bool
    {
        $this->discover();

        return isset($this->plugins[$pluginId]);
    }

    public function isEnabled(string $pluginId): bool
    {
        $this->discover();

        return in_array($pluginId, $this->enabled, true);
    }

    public function getLastError(): ?string
    {
        return $this->lifecycleManager->getLastError();
    }

    public function getLastException(): ?PluginException
    {
        return $this->lifecycleManager->getLastException();
    }

    /**
     * Enable a plugin, resolving and enabling dependencies first.
     */
    public function enable(string $pluginId, bool $isDependency = false): bool
    {
        $this->discover();

        $success = $this->lifecycleManager->enable(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover(),
            $isDependency
        );

        $this->lastError = $this->lifecycleManager->getLastError();

        return $success;
    }

    /**
     * Enable a plugin or throw an exception on failure.
     *
     * @throws PluginException
     */
    public function enableOrFail(string $pluginId, bool $isDependency = false): void
    {
        $this->discover();

        $this->lifecycleManager->enableOrFail(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover(),
            $isDependency
        );

        $this->lastError = $this->lifecycleManager->getLastError();
    }

    /**
     * Return IDs of currently-enabled plugins that declare $pluginId as a dependency.
     *
     * @return list<string>
     */
    public function getEnabledDependents(string $pluginId): array
    {
        return $this->lifecycleManager->getEnabledDependents($pluginId, $this->enabled());
    }

    public function disable(string $pluginId): bool
    {
        $this->discover();

        $success = $this->lifecycleManager->disable(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover()
        );

        $this->lastError = $this->lifecycleManager->getLastError();

        return $success;
    }

    /**
     * Disable a plugin or throw an exception on failure.
     *
     * @throws PluginException
     */
    public function disableOrFail(string $pluginId): void
    {
        $this->discover();

        $this->lifecycleManager->disableOrFail(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover()
        );

        $this->lastError = $this->lifecycleManager->getLastError();
    }

    /**
     * Delete a plugin from disk.
     */
    public function delete(string $pluginId): bool
    {
        $this->discover();

        $success = $this->lifecycleManager->delete(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover()
        );

        $this->lastError = $this->lifecycleManager->getLastError();

        return $success;
    }

    /**
     * Delete a plugin from disk or throw an exception on failure.
     *
     * @throws PluginException
     */
    public function deleteOrFail(string $pluginId): void
    {
        $this->discover();

        $this->lifecycleManager->deleteOrFail(
            $pluginId,
            $this->plugins,
            $this->enabled,
            fn (array $newEnabled) => $this->updateEnabledPlugins($newEnabled),
            fn () => $this->reDiscover()
        );

        $this->lastError = $this->lifecycleManager->getLastError();
    }

    /**
     * Publish static assets for a single plugin or all enabled plugins.
     *
     * @return array<int, string> List of plugins whose assets were published
     */
    public function publishAssets(?string $pluginId = null): array
    {
        $this->discover();
        if ($pluginId !== null && ! isset($this->plugins[$pluginId])) {
            $this->reDiscover();
        }

        $targetPlugins = $pluginId
            ? (isset($this->plugins[$pluginId]) ? [$pluginId => $this->plugins[$pluginId]] : [])
            : $this->enabled();

        return $this->assetManager->publishAssets($targetPlugins);
    }

    /**
     * Delete published assets for a plugin.
     */
    public function deletePublishedAssets(string $pluginId): void
    {
        $this->assetManager->deletePublishedAssets($pluginId);
    }

    /**
     * Discover and execute database seeders for a plugin if they exist.
     */
    public function runSeeders(string $pluginId): void
    {
        if (isset($this->plugins[$pluginId])) {
            $this->lifecycleManager->runSeeders($pluginId, $this->plugins[$pluginId]);
        }
    }

    public function syncPermissions(?string $pluginId = null): void
    {
        $this->discover();
        $targetPlugins = $pluginId
            ? (isset($this->plugins[$pluginId]) ? [$pluginId => $this->plugins[$pluginId]] : [])
            : $this->enabled();

        $this->permissionManager->syncPermissions($pluginId, $targetPlugins, syncCore: true);
    }

    public function syncEmailTemplates(?string $pluginId = null): void
    {
        $this->discover();
        $targetPlugins = $pluginId
            ? (isset($this->plugins[$pluginId]) ? [$pluginId => $this->plugins[$pluginId]] : [])
            : $this->enabled();

        $this->extensionRegistry->syncEmailTemplates($pluginId, $targetPlugins);
    }

    public function clearTranslationCache(): void
    {
        if (app()->bound(TranslationService::class)) {
            app(TranslationService::class)->clearCache();

            return;
        }

        $locales = ['pt_BR', 'pt-BR', 'en', 'es', config('app.locale'), config('app.fallback_locale')];

        foreach (array_unique(array_filter($locales)) as $locale) {
            Cache::forget("translations.dashboard.{$locale}");
        }
    }

    public function registerProviders(): void
    {
        $this->discover();

        $plugins = app()->runningInConsole() ? $this->all() : $this->enabled();

        foreach ($plugins as $plugin) {
            $providerClass = $plugin['manifest']['provider'] ?? null;

            if ($providerClass && class_exists($providerClass)) {
                app()->register($providerClass);
            }
        }
    }

    public function bootPlugins(): void
    {
        foreach ($this->enabled() as $plugin) {
            $pluginClass = $plugin['manifest']['class'] ?? null;

            if ($pluginClass && class_exists($pluginClass)) {
                try {
                    $instance = app($pluginClass);
                    if ($instance instanceof PluginInterface) {
                        $instance->boot();
                    }
                } catch (Throwable $e) {
                    logger()->error("Plugin [{$plugin['manifest']['id']}] boot() failed.", [
                        'exception' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    public function getPermissions(): array
    {
        $this->discover();

        return $this->permissionManager->getPermissions($this->enabled());
    }

    public function getMenuItems(): array
    {
        $this->discover();

        return $this->menuRegistry->getMenuItems($this->enabled());
    }

    public function getSettingsItems(): array
    {
        $this->discover();

        return $this->menuRegistry->getSettingsItems($this->enabled());
    }

    public function getProfileSettingsItems(): array
    {
        $this->discover();

        return $this->menuRegistry->getProfileSettingsItems($this->enabled());
    }

    public function getSearchProviders(): array
    {
        $this->discover();

        return $this->extensionRegistry->getSearchProviders($this->enabled());
    }

    public function getEmailTemplates(): array
    {
        $this->discover();

        return $this->extensionRegistry->getEmailTemplates($this->enabled());
    }

    public function getNotificationModules(): array
    {
        $this->discover();

        return $this->extensionRegistry->getNotificationModules($this->enabled());
    }

    protected function reDiscover(): void
    {
        $this->reset();
        $this->discover();
    }

    protected function updateEnabledPlugins(array $enabled): void
    {
        try {
            DB::table('settings')->updateOrInsert(
                ['key' => 'plugins.enabled'],
                ['value' => json_encode($enabled), 'updated_at' => now()]
            );
            Cache::put('plugins.enabled', $enabled, 86400);
        } catch (Throwable) {
            // Silent catch in case the command is running without DB
        }

        $this->menuRegistry->clearCache();
        $this->extensionRegistry->clearCache();

        config(['plugins.enabled' => $enabled]);
        $this->enabled = $enabled;

        foreach ($this->plugins as $id => &$plugin) {
            $plugin['enabled'] = in_array($id, $enabled, true);
        }
        unset($plugin);

        $this->clearTranslationCache();
    }

    /**
     * Resolve the settings URL for a plugin.
     *
     * @param  array<string, mixed>  $plugin
     */
    public function resolveSettingsUrl(array $plugin): ?string
    {
        return $this->extensionRegistry->resolveSettingsUrl($plugin);
    }

    /**
     * Enrich a plugin array with computed metadata (settings_url).
     *
     * @param  array<string, mixed>  $plugin
     * @return array<string, mixed>
     */
    public function enrich(array $plugin): array
    {
        $plugin['settings_url'] = $this->resolveSettingsUrl($plugin);

        return $plugin;
    }
}
