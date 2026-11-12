<?php

namespace App\Services;

use App\Models\Page;
use Frnkln\Plugins\PluginManager;
use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\ThemeManager;

/**
 * Measures what a theme switch hides: builder pages holding theme blocks (`{theme}/{block}`) that the target
 * theme does not ship. The blocks keep their data and come back if their theme is reactivated.
 */
class ThemeSwitchImpactService
{
    /** Pages listed in the report; the totals always count every page. */
    public const PAGE_LIMIT = 20;

    public function __construct(private ThemeManager $themes) {}

    /**
     * @return array{blocks: int, pages_count: int, pages: array<int, array{title: string, status: string, blocks: int, url: string}>}
     */
    public function forTheme(string $themeId): array
    {
        $provided = array_flip($this->providedTypes($themeId));
        $blocks = 0;
        $pages = [];

        Page::query()
            ->where('use_builder', true)
            ->whereNotNull('builder_content')
            ->select(['id', 'uuid', 'title', 'status', 'builder_content'])
            ->lazyById(100)
            ->each(function (Page $page) use ($provided, &$blocks, &$pages): void {
                $missing = array_filter(
                    self::blockTypes((array) $page->builder_content),
                    fn (string $type): bool => UiBlocksRegistry::isThemeBlockType($type) && ! isset($provided[$type]),
                );

                if ($missing === []) {
                    return;
                }

                $blocks += count($missing);
                $pages[] = [
                    'title' => (string) $page->title,
                    'status' => (string) $page->status,
                    'blocks' => count($missing),
                    'url' => route('pages.builder', $page->uuid ?: $page->id),
                ];
            });

        usort($pages, fn (array $a, array $b): int => [$b['blocks'], $a['title']] <=> [$a['blocks'], $b['title']]);

        return [
            'blocks' => $blocks,
            'pages_count' => count($pages),
            'pages' => array_slice($pages, 0, self::PAGE_LIMIT),
            ...$this->requiredPlugins($themeId),
        ];
    }

    /**
     * Plugins the theme requires (theme.json `required_plugins`): the disabled ones are enabled on activation,
     * the missing ones block it.
     *
     * @return array{plugins_to_enable: array<int, string>, plugins_missing: array<int, string>}
     */
    public function requiredPlugins(string $themeId): array
    {
        $required = array_values(array_filter((array) ($this->themes->get($themeId)['manifest']['required_plugins'] ?? []), 'is_string'));
        $plugins = app(PluginManager::class);

        return [
            'plugins_to_enable' => array_values(array_filter($required, fn (string $plugin): bool => $plugins->has($plugin) && ! $plugins->isEnabled($plugin))),
            'plugins_missing' => array_values(array_filter($required, fn (string $plugin): bool => ! $plugins->has($plugin))),
        ];
    }

    /**
     * Every block type saved in a builder tree, nested column blocks included (one entry per block).
     *
     * @param  array<string, mixed>  $content
     * @return array<int, string>
     */
    public static function blockTypes(array $content): array
    {
        $types = [];

        foreach ((array) ($content['sections'] ?? []) as $section) {
            foreach ((array) ($section['rows'] ?? []) as $row) {
                foreach ((array) ($row['columns'] ?? []) as $column) {
                    self::collectBlockTypes((array) ($column['blocks'] ?? []), $types, 1);
                }
            }
        }

        return $types;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @param  array<int, string>  $types
     */
    private static function collectBlockTypes(array $blocks, array &$types, int $depth): void
    {
        if ($depth > 5) {
            return;
        }

        foreach ($blocks as $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null)) {
                continue;
            }

            $types[] = $block['type'];

            foreach ((array) ($block['props']['columns'] ?? []) as $column) {
                if (is_array($column)) {
                    self::collectBlockTypes((array) ($column['blocks'] ?? []), $types, $depth + 1);
                }
            }
        }
    }

    /**
     * Block types the theme ships in its blocks/ folder.
     *
     * @return array<int, string>
     */
    private function providedTypes(string $themeId): array
    {
        $theme = $this->themes->get($themeId);
        $supports = (array) ($theme['manifest']['supports'] ?? []);

        return in_array(ThemeBlockCatalog::SUPPORT_FLAG, $supports, true) ? array_keys((array) ($theme['blocks'] ?? [])) : [];
    }
}
