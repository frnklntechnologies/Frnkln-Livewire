<?php

namespace Frnkln\Themes\Services;

use App\Models\Setting;
use Frnkln\Plugins\PluginManager;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Theme;
use Frnkln\Themes\ThemeManifest;
use Frnkln\Themes\ThemeValidator;
use Frnkln\Themes\Widgets\WidgetManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

class ThemeLifecycleManager
{
    protected ?string $lastError = null;

    public function __construct(
        protected ThemeManifest $manifest,
        protected ThemeValidator $validator,
        protected ThemeAssetManager $assetManager,
    ) {}

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Persist the active theme in the settings table. Validates that the theme exists, meets the core version,
     * that its parent theme is installed and that its required plugins can be enabled (installed but disabled
     * ones are enabled). Options and widgets the previous theme shares with the new one are copied over.
     *
     * @param  array<string, array<string, mixed>>  $themes
     */
    public function activate(string $themeId, array $themes, ?string $previousThemeId = null): bool
    {
        $this->lastError = null;

        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            $this->lastError = 'Invalid theme identifier.';

            return false;
        }

        if (! isset($themes[$themeId])) {
            $this->lastError = "Theme [{$themeId}] not found.";

            return false;
        }

        $manifest = (array) $themes[$themeId]['manifest'];

        if (! $this->validator->meetsCoreVersion($manifest)) {
            $this->lastError = "Theme [{$themeId}] does not meet core version requirements.";

            return false;
        }

        $parent = $manifest['inherit'] ?? null;
        if (is_string($parent) && ($parent === $themeId || ! isset($themes[$parent]))) {
            $this->lastError = __('themes.flash_parent_missing', ['parent' => $parent]);

            return false;
        }

        if (! $this->enableRequiredPlugins((array) ($manifest['required_plugins'] ?? []))) {
            return false;
        }

        try {
            Setting::setValue('theme.active', $themeId);
            Cache::put('theme.active', $themeId, 86400);
            Cache::forget('theme_settings');
            Cache::forget('theme_settings_map');
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            logger()->warning('Failed to persist active theme.', ['exception' => $e->getMessage()]);

            return false;
        }

        $this->manifest->rebuild();

        if ($previousThemeId !== null && $previousThemeId !== $themeId) {
            $this->carryOver($previousThemeId, $themeId);
        }

        return true;
    }

    /**
     * Plugins a theme requires that are not installed (they cannot be enabled automatically).
     *
     * @param  array<int, string>  $required
     * @return array<int, string>
     */
    public function missingPlugins(array $required): array
    {
        $plugins = app(PluginManager::class);

        return array_values(array_filter($required, fn (string $plugin): bool => ! $plugins->has($plugin)));
    }

    /**
     * @param  array<int, string>  $required
     */
    protected function enableRequiredPlugins(array $required): bool
    {
        $missing = $this->missingPlugins($required);
        if ($missing !== []) {
            $this->lastError = __('themes.flash_required_plugins_missing', ['plugins' => implode(', ', $missing)]);

            return false;
        }

        $plugins = app(PluginManager::class);

        foreach ($required as $plugin) {
            if (! $plugins->isEnabled($plugin) && ! $plugins->enable($plugin, true)) {
                $this->lastError = $plugins->getLastError() ?: __('themes.flash_required_plugins_missing', ['plugins' => $plugin]);

                return false;
            }
        }

        return true;
    }

    /**
     * Copy the options and widgets both themes share (never overwriting what the new theme already has).
     */
    protected function carryOver(string $fromThemeId, string $toThemeId): void
    {
        try {
            app(ThemeOptions::class)->copy($fromThemeId, $toThemeId);

            $sidebars = array_keys(app(Theme::class)->sidebars($toThemeId));
            app(WidgetManager::class)->copy($fromThemeId, $toThemeId, $sidebars);
        } catch (Throwable $e) {
            logger()->warning("Failed to copy options/widgets from theme [{$fromThemeId}] to [{$toThemeId}].", ['exception' => $e->getMessage()]);
        }
    }

    /**
     * Delete an installed theme directory and its published assets.
     * Cannot delete the active theme or the configured default theme.
     *
     * @param  array<string, array<string, mixed>>  $themes
     */
    public function delete(string $themeId, array $themes, ?string $activeThemeId): bool
    {
        $this->lastError = null;

        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            $this->lastError = 'Invalid theme identifier.';

            return false;
        }

        if (! isset($themes[$themeId])) {
            $this->lastError = "Theme [{$themeId}] not found.";

            return false;
        }

        if ($themeId === config('frnkln.themes.default')) {
            $this->lastError = 'The default theme cannot be deleted.';

            return false;
        }

        if ($themeId === $activeThemeId) {
            $this->lastError = 'The currently active theme cannot be deleted.';

            return false;
        }

        $themePath = $themes[$themeId]['path'] ?? resource_path("themes/{$themeId}");

        // Strict directory confinement check to prevent deleting outside resource_path('themes')
        $baseThemesDir = realpath(resource_path('themes'));
        $realThemePath = realpath($themePath);
        if (! $realThemePath || ! $baseThemesDir || ! str_starts_with($realThemePath, $baseThemesDir.DIRECTORY_SEPARATOR)) {
            $this->lastError = 'Theme path outside allowed directory.';

            return false;
        }

        File::deleteDirectory($realThemePath);

        $this->assetManager->deletePublishedAssets($themeId);

        return true;
    }
}
