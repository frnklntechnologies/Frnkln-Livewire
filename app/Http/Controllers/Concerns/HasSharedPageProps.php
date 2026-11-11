<?php

namespace App\Http\Controllers\Concerns;

use App\Services\UiBlocksRegistry;

trait HasSharedPageProps
{
    /**
     * Build shared plugin-aware props for page views.
     * Each enabled plugin registers its own data via UiBlocksRegistry.
     *
     * @return array<string, mixed>
     */
    protected function sharedPageProps(): array
    {
        $resolved = app(UiBlocksRegistry::class)->resolve();

        $pluginFlags = array_filter($resolved, fn ($v) => is_bool($v));
        $data = array_filter($resolved, fn ($v) => ! is_bool($v));

        return array_merge($data, [
            'hasMediaManager' => $pluginFlags['hasMediaManager'] ?? false,
            'plugins' => $pluginFlags,
        ]);
    }
}
