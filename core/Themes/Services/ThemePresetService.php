<?php

namespace Frnkln\Themes\Services;

use App\Services\ThemeContextService;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\Widgets\WidgetManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use RuntimeException;

/**
 * Demo content of a theme (the `presets` of theme.json, Amerce/Botble style): each preset names a seeder
 * class of the theme that creates pages, menus, posts and theme options. Seeders are classes (never SQL
 * dumps), idempotent, and only run for the active theme.
 */
class ThemePresetService
{
    public function __construct(protected ThemeManager $themes) {}

    /**
     * @return array<int, array{id: string, name: string, description: string|null, seeder: string, screenshot: string|null}>
     */
    public function presets(string $themeId): array
    {
        $presets = (array) ($this->themes->get($themeId)['manifest']['presets'] ?? []);

        return array_values(array_map(fn (array $preset): array => [
            'id' => (string) $preset['id'],
            'name' => (string) $preset['name'],
            'description' => isset($preset['description']) ? (string) $preset['description'] : null,
            'seeder' => (string) $preset['seeder'],
            'screenshot' => isset($preset['screenshot']) ? (string) $preset['screenshot'] : null,
        ], array_filter($presets, fn ($preset): bool => is_array($preset) && isset($preset['id'], $preset['name'], $preset['seeder']))));
    }

    /**
     * @return array{id: string, name: string, description: string|null, seeder: string, screenshot: string|null}|null
     */
    public function find(string $themeId, ?string $presetId = null): ?array
    {
        $presets = $this->presets($themeId);

        if ($presetId === null) {
            return $presets[0] ?? null;
        }

        foreach ($presets as $preset) {
            if ($preset['id'] === $presetId) {
                return $preset;
            }
        }

        return null;
    }

    /**
     * Run a preset seeder of the active theme.
     *
     * @return array{id: string, name: string, description: string|null, seeder: string, screenshot: string|null}
     */
    public function import(string $themeId, ?string $presetId = null): array
    {
        if ($this->themes->active() !== $themeId) {
            throw new RuntimeException(__('themes.presets.flash_inactive'));
        }

        $preset = $this->find($themeId, $presetId);
        if ($preset === null) {
            throw new InvalidArgumentException(__('themes.presets.flash_not_found'));
        }

        $namespace = rtrim((string) ($this->themes->get($themeId)['manifest']['namespace'] ?? ''), '\\');
        $seeder = ltrim($preset['seeder'], '\\');

        // Only seeders of the theme itself can run, never arbitrary classes named in a manifest.
        if ($namespace === '' || ! str_starts_with($seeder, $namespace.'\\') || ! is_subclass_of($seeder, Seeder::class)) {
            throw new InvalidArgumentException(__('themes.presets.flash_not_found'));
        }

        $this->themes->registerAutoload();
        app($seeder)->setContainer(app())->__invoke();

        ThemeContextService::clearMenuCaches();
        foreach (['theme_settings', 'theme_settings_map'] as $key) {
            Cache::forget($key);
        }
        app(ThemeOptions::class)->flush();
        app(WidgetManager::class)->flush();

        return $preset;
    }
}
