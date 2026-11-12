<?php

namespace Themes\Landor\Blocks;

use Frnkln\Themes\Blocks\ThemeBlockCatalog;

/**
 * Builder content presets made of the Landor blocks. The blocks themselves live in the theme's `blocks/`
 * folder ({name}/block.json + {name}/view.blade.php) and are discovered by the core ThemeBlockCatalog.
 */
class LandorBlocks
{
    public const THEME = 'landor';

    /**
     * Blocks of the default homepage, in the order of the template's first demo.
     */
    public const HOMEPAGE = [
        'hero-video', 'features', 'about', 'mission', 'services', 'portfolio', 'testimonials', 'brands',
        'choose', 'team', 'blog-posts',
    ];

    /**
     * Default props of one Landor block, by name (e.g. "hero-video").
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
        return self::pageContent(self::HOMEPAGE, $overrides);
    }

    /**
     * Builder content made of full-width Landor sections, one block per section.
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
