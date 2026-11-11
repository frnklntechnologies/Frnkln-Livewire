<?php

namespace Frnkln\Themes\Services;

use App\Models\Setting;
use Frnkln\Themes\ThemeManifest;
use Frnkln\Themes\ThemeValidator;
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
     * Persist the active theme in the settings table. Validates that the
     * theme exists and meets the core version requirement.
     *
     * @param  array<string, array<string, mixed>>  $themes
     */
    public function activate(string $themeId, array $themes): bool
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

        if (! $this->validator->meetsCoreVersion($themes[$themeId]['manifest'])) {
            $this->lastError = "Theme [{$themeId}] does not meet core version requirements.";

            return false;
        }

        try {
            Setting::setValue('theme.active', $themeId);
            Cache::put('theme.active', $themeId, 86400);
            Cache::forget('theme_settings');
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            logger()->warning('Failed to persist active theme.', ['exception' => $e->getMessage()]);

            return false;
        }

        $this->manifest->rebuild();

        return true;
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
