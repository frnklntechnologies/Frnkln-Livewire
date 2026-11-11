<?php

namespace Frnkln\Themes\Services;

use Illuminate\Support\Facades\File;
use Throwable;

class ThemeAssetManager
{
    /**
     * Publish static assets for a specific theme or all themes.
     * Copies resources/themes/{themeId}/public -> public/vendor/themes/{themeId}
     *
     * @param  array<string, array<string, mixed>>  $themes
     */
    public function publishAssets(array $themes, ?string $themeId = null): bool
    {
        if ($themeId !== null && ! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            return false;
        }

        $themesToPublish = $themeId !== null
            ? (isset($themes[$themeId]) ? [$themeId => $themes[$themeId]] : [])
            : $themes;

        if ($themeId !== null && empty($themesToPublish)) {
            return false;
        }

        foreach ($themesToPublish as $id => $theme) {
            $source = ($theme['path'] ?? '').'/public';
            $destination = public_path("vendor/themes/{$id}");

            try {
                if (File::exists($source) && File::isDirectory($source)) {
                    if (! File::exists($destination)) {
                        File::makeDirectory($destination, 0755, true);
                    }
                    File::copyDirectory($source, $destination);
                }
            } catch (Throwable $e) {
                logger()->warning("Failed to publish theme assets for [{$id}]: ".$e->getMessage());
            }
        }

        return true;
    }

    /**
     * Delete published static assets for a theme from public/vendor/themes/{themeId}.
     */
    public function deletePublishedAssets(string $themeId): void
    {
        $assetsPath = public_path("vendor/themes/{$themeId}");
        $baseAssetsDir = realpath(public_path('vendor/themes'));
        $realAssetsPath = realpath($assetsPath);

        if ($realAssetsPath && $baseAssetsDir && str_starts_with($realAssetsPath, $baseAssetsDir.DIRECTORY_SEPARATOR)) {
            File::deleteDirectory($realAssetsPath);
        }
    }

    /**
     * Get the absolute path to the screenshot file for a theme, if one exists.
     *
     * @param  array<string, mixed>|null  $theme
     */
    public function getScreenshotPath(string $themeId, ?array $theme = null): ?string
    {
        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId)) {
            return null;
        }

        $basePaths = array_filter([
            $theme['path'] ?? null,
            resource_path("themes/{$themeId}"),
        ]);

        $extensions = ['png', 'jpg', 'jpeg', 'webp'];

        foreach ($basePaths as $basePath) {
            foreach ($extensions as $ext) {
                $candidate = $basePath."/screenshot.{$ext}";
                if (File::exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Determine if a theme has a physical screenshot file.
     *
     * @param  array<string, mixed>|null  $theme
     */
    public function hasScreenshot(string $themeId, ?array $theme = null): bool
    {
        return $this->getScreenshotPath($themeId, $theme) !== null;
    }
}
