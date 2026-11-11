<?php

namespace Frnkln\Plugins\Services;

use Artisan;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Plugins\Events\PluginDisabled;
use Frnkln\Plugins\Events\PluginEnabled;
use Frnkln\Plugins\Events\PluginInstalled;
use Frnkln\Plugins\Events\PluginUninstalled;
use Frnkln\Plugins\Exceptions\PluginBlacklistedException;
use Frnkln\Plugins\Exceptions\PluginCoreVersionMismatchException;
use Frnkln\Plugins\Exceptions\PluginDependencyException;
use Frnkln\Plugins\Exceptions\PluginException;
use Frnkln\Plugins\Exceptions\PluginHasDependentsException;
use Frnkln\Plugins\Exceptions\PluginInstallException;
use Frnkln\Plugins\Exceptions\PluginNotFoundException;
use Frnkln\Plugins\PluginManifest;
use Frnkln\Plugins\PluginValidator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Throwable;

class PluginLifecycleManager
{
    protected ?string $lastError = null;

    protected ?PluginException $lastException = null;

    public function __construct(
        protected PluginManifest $manifest,
        protected PluginValidator $validator,
        protected PluginAssetManager $assetManager,
        protected PluginPermissionManager $permissionManager,
        protected PluginExtensionRegistry $extensionRegistry,
    ) {}

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function setLastError(?string $error): void
    {
        $this->lastError = $error;
    }

    public function getLastException(): ?PluginException
    {
        return $this->lastException;
    }

    public function setLastException(?PluginException $exception): void
    {
        $this->lastException = $exception;
        $this->lastError = $exception?->getMessage();
    }

    /**
     * Return IDs of currently-enabled plugins that declare $pluginId as a dependency.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return list<string>
     */
    public function getEnabledDependents(string $pluginId, array $enabledPlugins): array
    {
        $dependents = [];

        foreach ($enabledPlugins as $id => $plugin) {
            $deps = $plugin['manifest']['dependencies'] ?? [];
            if (in_array($pluginId, $deps, true)) {
                $dependents[] = (string) $id;
            }
        }

        return $dependents;
    }

    /**
     * Enable a plugin, resolving and enabling dependencies first.
     *
     * @param  array<string, array<string, mixed>>  $plugins
     * @param  array<int, string>  $enabled
     * @param  callable(array<int, string>): void  $updateEnabled
     * @param  callable(): void  $reDiscover
     */
    public function enable(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover,
        bool $isDependency = false
    ): bool {
        $this->lastError = null;
        $this->lastException = null;

        if (! isset($plugins[$pluginId])) {
            $reDiscover();
        }

        if (! isset($plugins[$pluginId])) {
            $this->setLastException(new PluginNotFoundException($pluginId));

            return false;
        }

        if (in_array($pluginId, $enabled, true)) {
            return true;
        }

        $manifest = $plugins[$pluginId]['manifest'];

        if ($this->validator->isBlacklisted($pluginId)) {
            $this->setLastException(new PluginBlacklistedException($pluginId));

            return false;
        }

        if (! $this->validator->meetsCoreVersion($manifest)) {
            $required = $manifest['minimum_core_version'] ?? '?';
            $this->setLastException(new PluginCoreVersionMismatchException($pluginId, (string) $required));

            return false;
        }

        foreach ($manifest['dependencies'] ?? [] as $dep) {
            if (! isset($plugins[$dep])) {
                $this->setLastException(new PluginDependencyException($pluginId, $dep));

                return false;
            }
            if (! $this->enable($dep, $plugins, $enabled, $updateEnabled, $reDiscover, isDependency: true)) {
                return false;
            }
        }

        $newEnabled = $enabled;
        $newEnabled[] = $pluginId;
        $updateEnabled($newEnabled);

        try {
            $this->installPlugin($pluginId, $plugins[$pluginId]);
        } catch (Throwable $e) {
            // Roll back the enable on install failure.
            $updateEnabled(array_values(array_filter($enabled, fn ($id) => $id !== $pluginId)));
            $this->setLastException(new PluginInstallException($pluginId, previous: $e));
            logger()->error($this->lastError, ['exception' => $e]);

            return false;
        }

        $this->manifest->rebuild();
        Event::dispatch(new PluginEnabled($pluginId, $manifest));

        return true;
    }

    /**
     * Enable a plugin or throw a specialized PluginException on failure.
     *
     * @throws PluginException
     */
    public function enableOrFail(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover,
        bool $isDependency = false
    ): void {
        if (! $this->enable($pluginId, $plugins, $enabled, $updateEnabled, $reDiscover, $isDependency)) {
            throw $this->lastException ?? new PluginException($pluginId, $this->lastError ?? "Failed to enable [{$pluginId}].");
        }
    }

    /**
     * Disable a plugin after verifying no other enabled plugins depend on it.
     *
     * @param  array<string, array<string, mixed>>  $plugins
     * @param  array<int, string>  $enabled
     * @param  callable(array<int, string>): void  $updateEnabled
     * @param  callable(): void  $reDiscover
     */
    public function disable(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover
    ): bool {
        $this->lastError = null;
        $this->lastException = null;

        if (! isset($plugins[$pluginId])) {
            $reDiscover();
        }

        if (! isset($plugins[$pluginId])) {
            $this->setLastException(new PluginNotFoundException($pluginId));

            return false;
        }

        $enabledPlugins = array_filter($plugins, fn ($p, $id) => in_array($id, $enabled, true), ARRAY_FILTER_USE_BOTH);
        $dependents = $this->getEnabledDependents($pluginId, $enabledPlugins);

        if (! empty($dependents)) {
            $names = implode(', ', array_map(
                fn ($id) => $plugins[$id]['manifest']['name'] ?? $id,
                $dependents
            ));
            $this->setLastException(new PluginHasDependentsException($pluginId, $dependents, 'disabled', $names));

            return false;
        }

        $newEnabled = array_values(array_filter($enabled, fn ($id) => $id !== $pluginId));
        $updateEnabled($newEnabled);

        $this->manifest->rebuild();
        Event::dispatch(new PluginDisabled($pluginId, $plugins[$pluginId]['manifest']));

        return true;
    }

    /**
     * Disable a plugin or throw a specialized PluginException on failure.
     *
     * @throws PluginException
     */
    public function disableOrFail(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover
    ): void {
        if (! $this->disable($pluginId, $plugins, $enabled, $updateEnabled, $reDiscover)) {
            throw $this->lastException ?? new PluginException($pluginId, $this->lastError ?? "Failed to disable [{$pluginId}].");
        }
    }

    /**
     * Delete a plugin from disk, rolling back migrations, cleaning permissions and assets.
     *
     * @param  array<string, array<string, mixed>>  $plugins
     * @param  array<int, string>  $enabled
     * @param  callable(array<int, string>): void  $updateEnabled
     * @param  callable(): void  $reDiscover
     */
    public function delete(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover
    ): bool {
        $this->lastError = null;
        $this->lastException = null;

        if (! isset($plugins[$pluginId])) {
            $reDiscover();
        }

        if (! isset($plugins[$pluginId])) {
            $this->setLastException(new PluginNotFoundException($pluginId));

            return false;
        }

        $plugin = $plugins[$pluginId];

        if (in_array($pluginId, $enabled, true)) {
            $enabledPlugins = array_filter($plugins, fn ($p, $id) => in_array($id, $enabled, true), ARRAY_FILTER_USE_BOTH);
            $dependents = $this->getEnabledDependents($pluginId, $enabledPlugins);

            if (! empty($dependents)) {
                $names = implode(', ', array_map(
                    fn ($id) => $plugins[$id]['manifest']['name'] ?? $id,
                    $dependents
                ));
                $this->setLastException(new PluginHasDependentsException($pluginId, $dependents, 'deleted', $names));

                return false;
            }

            if (! $this->disable($pluginId, $plugins, $enabled, $updateEnabled, $reDiscover)) {
                return false;
            }
        }

        $pluginClass = $plugin['manifest']['class'] ?? null;
        if ($pluginClass && class_exists($pluginClass)) {
            try {
                $instance = app($pluginClass);
                if ($instance instanceof PluginInterface) {
                    $instance->uninstall();
                }
            } catch (Throwable $e) {
                logger()->warning("Plugin [{$pluginId}] uninstall() threw.", ['exception' => $e->getMessage()]);
            }
        }

        // Cleanup permissions associated with the plugin namespace and detach from all roles & users
        $namespace = $plugin['manifest']['permissions_namespace'] ?? $pluginId;
        $this->permissionManager->deletePermissions($namespace);

        // Rollback plugin database migrations before removing files
        $this->rollbackPluginMigrations($plugin['path']);

        // Delete published static assets from public/vendor/plugins/{pluginId}
        $this->assetManager->deletePublishedAssets($pluginId);

        $basePluginsDir = realpath(resource_path('plugins'));
        $realPluginPath = realpath($plugin['path']);
        if (! $realPluginPath || ! $basePluginsDir || ! str_starts_with($realPluginPath, $basePluginsDir.DIRECTORY_SEPARATOR)) {
            $this->lastError = "Plugin path outside allowed directory [{$plugin['path']}].";

            return false;
        }

        $success = File::deleteDirectory($realPluginPath);

        if ($success) {
            unset($plugins[$pluginId]);
            $this->manifest->rebuild();
            Event::dispatch(new PluginUninstalled($pluginId, $plugin['manifest']));
        } else {
            $this->setLastException(new PluginException($pluginId, "Failed to delete plugin directory [{$plugin['path']}]."));
        }

        return $success;
    }

    /**
     * Delete a plugin from disk or throw a specialized PluginException on failure.
     *
     * @throws PluginException
     */
    public function deleteOrFail(
        string $pluginId,
        array &$plugins,
        array &$enabled,
        callable $updateEnabled,
        callable $reDiscover
    ): void {
        if (! $this->delete($pluginId, $plugins, $enabled, $updateEnabled, $reDiscover)) {
            throw $this->lastException ?? new PluginException($pluginId, $this->lastError ?? "Failed to delete [{$pluginId}].");
        }
    }

    /**
     * Install plugin (run migrations, seeders, assets, register permissions, call install hook).
     *
     * @param  array<string, mixed>  $plugin
     */
    public function installPlugin(string $pluginId, array $plugin): void
    {
        $pluginClass = $plugin['manifest']['class'] ?? null;

        if ($pluginClass && class_exists($pluginClass)) {
            $instance = app($pluginClass);

            if ($instance instanceof PluginInterface) {
                $instance->install();
            }
        }

        $migrationsPath = $plugin['path'].'/database/migrations';
        if (File::isDirectory($migrationsPath)) {
            $this->runMigrations($migrationsPath);
        }

        // Run seeders if available
        $this->runSeeders($pluginId, $plugin);

        // Publish static assets if available
        $this->assetManager->publishAssets([$pluginId => $plugin]);

        $this->permissionManager->syncPermissions($pluginId, [$pluginId => $plugin], syncCore: false);
        $this->extensionRegistry->syncEmailTemplates($pluginId, [$pluginId => $plugin]);

        Event::dispatch(new PluginInstalled($pluginId, $plugin['manifest']));
    }

    /**
     * Discover and execute database seeders for a plugin if they exist.
     *
     * @param  array<string, mixed>  $plugin
     */
    public function runSeeders(string $pluginId, array $plugin): void
    {
        $seedersPath = $plugin['path'].'/database/seeders';
        if (! File::isDirectory($seedersPath)) {
            return;
        }

        $namespace = $plugin['namespace'] ?? null;
        $files = File::glob($seedersPath.'/*DatabaseSeeder.php');
        if (empty($files)) {
            $files = File::glob($seedersPath.'/*Seeder.php');
        }

        foreach ($files as $file) {
            $className = pathinfo($file, PATHINFO_FILENAME);
            $fullClass = $namespace ? rtrim($namespace, '\\').'\\Database\\Seeders\\'.$className : null;

            if ($fullClass && class_exists($fullClass)) {
                try {
                    Artisan::call('db:seed', [
                        '--class' => $fullClass,
                        '--force' => true,
                    ]);
                } catch (Throwable $e) {
                    logger()->warning("Failed to run seeder [{$fullClass}] for plugin [{$pluginId}]: ".$e->getMessage());
                }
            }
        }
    }

    /**
     * Run migrations for a given directory path.
     */
    public function runMigrations(string $path): void
    {
        $cleanBasePath = str_replace('\\', '/', base_path());
        $cleanPath = str_replace('\\', '/', $path);
        $relativePath = ltrim(str_replace($cleanBasePath, '', $cleanPath), '/');

        Artisan::call('migrate', [
            '--path' => $relativePath,
            '--force' => true,
        ]);
    }

    /**
     * Rollback migrations belonging to a plugin.
     */
    public function rollbackPluginMigrations(string $pluginPath): void
    {
        $migrationsPath = $pluginPath.'/database/migrations';
        if (! File::isDirectory($migrationsPath)) {
            return;
        }

        $cleanBasePath = str_replace('\\', '/', base_path());
        $cleanPath = str_replace('\\', '/', $migrationsPath);
        $relativePath = ltrim(str_replace($cleanBasePath, '', $cleanPath), '/');

        try {
            Artisan::call('migrate:reset', [
                '--path' => $relativePath,
                '--force' => true,
            ]);
        } catch (Throwable $e) {
            logger()->warning("Failed to rollback migrations for path [{$relativePath}]: ".$e->getMessage());
        }
    }
}
