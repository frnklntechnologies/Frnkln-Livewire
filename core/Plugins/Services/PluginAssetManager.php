<?php

namespace Frnkln\Plugins\Services;

use Illuminate\Support\Facades\File;

class PluginAssetManager
{
    /**
     * Publish static assets for a single plugin or all enabled plugins.
     * Copies resources/plugins/{pluginId}/public -> public/vendor/plugins/{pluginId}
     *
     * @param  array<string, array<string, mixed>>  $targetPlugins
     * @return array<int, string> List of plugin IDs whose assets were published
     */
    public function publishAssets(array $targetPlugins): array
    {
        $published = [];

        foreach ($targetPlugins as $id => $plugin) {
            $sourceDir = $plugin['path'].'/public';
            if (File::isDirectory($sourceDir)) {
                $destDir = public_path('vendor/plugins/'.$id);
                File::ensureDirectoryExists(dirname($destDir));
                File::copyDirectory($sourceDir, $destDir);
                $published[] = (string) $id;
            }
        }

        return $published;
    }

    /**
     * Delete published assets for a plugin.
     */
    public function deletePublishedAssets(string $pluginId): void
    {
        $destDir = public_path('vendor/plugins/'.$pluginId);
        if (File::isDirectory($destDir)) {
            File::deleteDirectory($destDir);
        }
    }
}
