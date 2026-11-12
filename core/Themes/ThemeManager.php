<?php

namespace Frnkln\Themes;

use Composer\Autoload\ClassLoader;
use Frnkln\Themes\Services\ThemeAssetManager;
use Frnkln\Themes\Services\ThemeLifecycleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * DB-backed theme manager. The active theme is persisted in the `settings`
 * table under `theme.active`; if the DB is unreachable or empty, falls back
 * to `config('frnkln.themes.default')`.
 *
 * The list of installed themes is read from the cached ThemeManifest — no
 * disk scan or JSON decode on boot. Lifecycle actions and asset management
 * are delegated to specialized services.
 */
class ThemeManager
{
    protected array $themes = [];

    protected ?string $activeTheme = null;

    protected bool $discovered = false;

    protected bool $activeResolved = false;

    protected bool $autoloadRegistered = false;

    protected ?string $lastError = null;

    protected ThemeAssetManager $assetManager;

    protected ThemeLifecycleManager $lifecycleManager;

    public function __construct(
        protected ThemeManifest $manifest,
        protected ThemeValidator $validator,
        ?ThemeAssetManager $assetManager = null,
        ?ThemeLifecycleManager $lifecycleManager = null,
    ) {
        $this->assetManager = $assetManager ?? new ThemeAssetManager;
        $this->lifecycleManager = $lifecycleManager ?? new ThemeLifecycleManager(
            $this->manifest,
            $this->validator,
            $this->assetManager,
        );
    }

    public function getLastError(): ?string
    {
        return $this->lifecycleManager->getLastError() ?? $this->lastError;
    }

    public function discover(): void
    {
        if ($this->discovered) {
            return;
        }

        $this->themes = $this->manifest->getManifest();
        $this->discovered = true;
    }

    /**
     * Register PSR-4 autoloading for all themes with a 'src/' directory.
     * Enables theme ServiceProviders, Controllers, Models, and Services
     * to be resolved via standard Composer autoloading.
     */
    public function registerAutoload(): void
    {
        if ($this->autoloadRegistered) {
            return;
        }

        $this->discover();

        $loader = $this->getComposerClassLoader();
        if (! $loader) {
            return;
        }

        foreach ($this->themes as $theme) {
            $namespace = $theme['manifest']['namespace'] ?? null;
            if (! $namespace) {
                $studlyId = str_replace(['-', '_'], '', ucwords($theme['id'] ?? 'default', '-_'));
                $namespace = "Themes\\{$studlyId}\\";
            }

            $srcPath = ($theme['path'] ?? resource_path('themes/'.($theme['id'] ?? 'default'))).'/src';
            if (is_dir($srcPath)) {
                $loader->setPsr4(rtrim($namespace, '\\').'\\', [$srcPath]);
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
     * Register the active theme's service provider, if declared in theme.json
     * or convention-based (Themes\{ThemeName}\Providers\{ThemeName}ThemeServiceProvider).
     */
    public function registerActiveProvider(): void
    {
        $this->registerAutoload();

        $theme = $this->activeManifest();
        if (! $theme) {
            return;
        }

        $providerClass = $theme['manifest']['provider'] ?? null;
        if (! $providerClass) {
            $studlyId = str_replace(['-', '_'], '', ucwords($theme['id'] ?? 'default', '-_'));
            $fallbackProvider = "Themes\\{$studlyId}\\Providers\\{$studlyId}ThemeServiceProvider";
            if (class_exists($fallbackProvider)) {
                $providerClass = $fallbackProvider;
            }
        }

        if ($providerClass && class_exists($providerClass)) {
            app()->register($providerClass);
        }
    }

    public function all(): array
    {
        $this->discover();

        return $this->themes;
    }

    /** Back-compat alias. */
    public function getThemes(): array
    {
        return $this->all();
    }

    public function active(): ?string
    {
        $this->discover();
        $this->resolveActive();

        return $this->activeTheme;
    }

    /**
     * @return array{id:string,path:string,manifest:array}|null
     */
    public function activeManifest(): ?array
    {
        $id = $this->active();

        return $id ? ($this->themes[$id] ?? null) : null;
    }

    /**
     * Persist the active theme in the settings table. Validates that the
     * theme exists and meets the core version requirement.
     */
    public function activate(string $themeId): bool
    {
        $this->discover();

        $previousThemeId = $this->active();

        $success = $this->lifecycleManager->activate($themeId, $this->themes, $previousThemeId);
        if ($success) {
            $this->activeTheme = $themeId;
            $this->activeResolved = true;

            // Same process (console, tests, the activation request): views and declarations follow the new theme.
            app(Theme::class)->reset();
        }

        return $success;
    }

    /** Runtime-only override — does NOT persist. */
    public function setActiveTheme(string $themeId): void
    {
        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            return;
        }

        $this->activeTheme = $themeId;
        $this->activeResolved = true;

        if (app()->resolved(Theme::class)) {
            app(Theme::class)->reset();
        }
    }

    protected function resolveActive(): void
    {
        if ($this->activeResolved) {
            return;
        }

        try {
            $cached = Cache::get('theme.active');
            if (is_string($cached) && $cached !== '' && isset($this->themes[$cached])) {
                $this->activeTheme = $cached;
                $this->activeResolved = true;

                return;
            }

            $value = DB::table('settings')->where('key', 'theme.active')->value('value');
            if ($value) {
                // Settings values may be stored as raw strings or JSON-encoded.
                $decoded = json_decode((string) $value, true);
                $this->activeTheme = is_string($decoded) ? $decoded : (string) $value;
                Cache::put('theme.active', $this->activeTheme, 86400);
            }
        } catch (Throwable $e) {
            // DB not ready — fall through to config default.
        }

        if (! $this->activeTheme || ! isset($this->themes[$this->activeTheme])) {
            $default = (string) config('frnkln.themes.default', 'default');
            $this->activeTheme = isset($this->themes[$default]) ? $default : (array_key_first($this->themes) ?: null);
        }

        $this->activeResolved = true;
    }

    public function has(string $themeId): bool
    {
        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            return false;
        }

        $this->discover();

        return isset($this->themes[$themeId]);
    }

    public function get(string $themeId): ?array
    {
        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            return null;
        }

        $this->discover();

        return $this->themes[$themeId] ?? null;
    }

    public function reset(): void
    {
        $this->discovered = false;
        $this->themes = [];
        $this->activeResolved = false;
        $this->activeTheme = null;
        // Themes installed since boot need their src/ namespace registered too.
        $this->autoloadRegistered = false;
        Cache::forget('theme.active');
        $this->manifest->rebuild();

        if (app()->resolved(Theme::class)) {
            app(Theme::class)->reset();
        }
    }

    /**
     * Publish static assets for a specific theme or all themes.
     */
    public function publishAssets(?string $themeId = null): bool
    {
        $this->discover();

        return $this->assetManager->publishAssets($this->themes, $themeId);
    }

    /**
     * Delete an installed theme directory and its published assets.
     * Cannot delete the active theme or the configured default theme.
     */
    public function delete(string $themeId): bool
    {
        $this->discover();

        $success = $this->lifecycleManager->delete($themeId, $this->themes, $this->active());
        if ($success) {
            $this->reset();
        }

        return $success;
    }

    public function path(string $path = ''): string
    {
        $theme = $this->activeManifest();
        if (! $theme) {
            return (string) config('frnkln.themes.path', resource_path('themes')).'/'.ltrim($path, '/');
        }

        return $theme['path'].'/'.ltrim($path, '/');
    }

    /**
     * Get the absolute path to the screenshot file for a theme, if one exists.
     */
    public function getScreenshotPath(string $themeId): ?string
    {
        $this->discover();

        return $this->assetManager->getScreenshotPath($themeId, $this->get($themeId));
    }

    /**
     * Determine if a theme has a physical screenshot file.
     */
    public function hasScreenshot(string $themeId): bool
    {
        $this->discover();

        return $this->assetManager->hasScreenshot($themeId, $this->get($themeId));
    }
}
