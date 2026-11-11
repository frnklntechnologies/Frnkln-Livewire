<?php

namespace Themes\Consora\Blocks;

use Frnkln\Themes\Blocks\ThemeBlockCatalog;

/**
 * Builder content presets made of the Consora blocks. The blocks themselves live in the theme's `blocks/`
 * folder ({name}/block.json + {name}/view.blade.php) and are discovered by the core ThemeBlockCatalog.
 */
class ConsoraBlocks
{
    public const THEME = 'consora';

    /**
     * Default props of one Consora block, by name (e.g. "hero").
     *
     * @return array<string, mixed>
     */
    public static function defaults(string $name): array
    {
        return app(ThemeBlockCatalog::class)->defaultProps(self::THEME.'/'.$name);
    }

    /**
     * Builder content of the default homepage (used when no homepage was built yet and by the demo seeder).
     *
     * @param  array<string, array<string, mixed>>  $overrides  Props per block name.
     * @return array<string, mixed>
     */
    public static function homepageContent(array $overrides = []): array
    {
        return self::pageContent([
            'hero', 'brands', 'features', 'about', 'banner', 'services', 'philosophy', 'counters',
            'industries', 'success', 'contact-form', 'blog-posts', 'cta',
        ], $overrides);
    }

    /**
     * Builder content made of full-width Consora sections, one block per section.
     *
     * @param  array<int, string|array{0: string, 1: array<string, mixed>}>  $blocks  Block names, or [name, props].
     * @param  array<string, array<string, mixed>>  $overrides
     * @return array<string, mixed>
     */
    public static function pageContent(array $blocks, array $overrides = []): array
    {
        return app(ThemeBlockCatalog::class)->pageContent(self::THEME, $blocks, $overrides);
    }
}
