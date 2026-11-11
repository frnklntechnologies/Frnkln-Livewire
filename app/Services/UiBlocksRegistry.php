<?php

namespace App\Services;

/**
 * Registry that plugins use to contribute their page props (flags + data)
 * to the Page create/edit views. Each plugin registers a callable that returns
 * an array which gets merged into the final shared props array.
 *
 * Usage in a plugin ServiceProvider:
 *
 *   app(UiBlocksRegistry::class)->register(fn() => [
 *       'hasMyPlugin' => true,
 *       'myData'      => MyModel::all(['id', 'name']),
 *   ]);
 */
class UiBlocksRegistry
{
    private array $providers = [];

    private array $blocks = [];

    /** @var array<int, callable(): array<int, array<string, mixed>>> */
    private array $blockResolvers = [];

    /** @var array<string, array<string, mixed>>|null */
    private ?array $resolvedBlocks = null;

    private ?string $resolvedLocale = null;

    public function register(callable $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * Register a builder block. Besides the metadata (type, name, category, icon, description, defaultProps),
     * a block may declare:
     *  - `view`: Blade view rendered with `$props` on the public site and in the builder preview iframe;
     *  - `fields`: inspector schema edited by the generic inspector (text, textarea, url, number, select,
     *    toggle, image, slider, repeater with nested `fields`);
     *  - `section`: true when the view renders a complete page section, so a section holding only such
     *    blocks is output without the builder's own section/row/column wrappers;
     *  - `strictProps`: true to drop saved props that are neither default props nor fields before rendering
     *    (always set for theme blocks, see Frnkln\Themes\Blocks\ThemeBlockCatalog).
     *
     * @param  array<string, mixed>  $block
     */
    public function registerBlock(array $block): void
    {
        $type = $block['type'] ?? null;
        if ($type) {
            $this->blocks[$type] = $this->prepareBlock($block);
            $this->resolvedBlocks = null;
        }
    }

    /**
     * Register a lazy list of blocks, resolved on first use within the current locale (so translated
     * names, descriptions and field labels follow the request locale instead of the boot-time one).
     *
     * @param  callable(): array<int, array<string, mixed>>  $resolver
     */
    public function registerBlocks(callable $resolver): void
    {
        $this->blockResolvers[] = $resolver;
        $this->resolvedBlocks = null;
    }

    /**
     * Registered (non-core) blocks keyed by type, including lazily resolved ones.
     *
     * @return array<string, array<string, mixed>>
     */
    private function registeredBlocks(): array
    {
        $locale = app()->getLocale();

        if ($this->resolvedBlocks === null || $this->resolvedLocale !== $locale) {
            $blocks = $this->blocks;
            foreach ($this->blockResolvers as $resolver) {
                foreach ((array) $resolver() as $block) {
                    if (! empty($block['type'])) {
                        $blocks[$block['type']] = $this->prepareBlock($block);
                    }
                }
            }
            $this->resolvedBlocks = $blocks;
            $this->resolvedLocale = $locale;
        }

        return $this->resolvedBlocks;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function prepareBlock(array $block): array
    {
        if (! empty($block['view'])) {
            $block['preview'] = 'iframe';
        }

        return $block;
    }

    /**
     * Registered (non-core) block definition by type.
     *
     * @return array<string, mixed>|null
     */
    public function getBlock(string $type): ?array
    {
        return $this->registeredBlocks()[$type] ?? null;
    }

    /**
     * Whether a saved block belongs to a theme (any namespace other than `core/` and `plugin/`).
     */
    public static function isThemeBlockType(string $type): bool
    {
        $namespace = strstr($type, '/', true);

        return $namespace !== false && $namespace !== '' && ! in_array($namespace, ['core', 'plugin'], true);
    }

    /**
     * Whether a saved theme block can no longer be rendered (its theme is not active or no longer ships it).
     * Its data stays in the page so it comes back when the theme is reactivated.
     */
    public function isUnavailable(string $type): bool
    {
        return self::isThemeBlockType($type) && $this->getBlock($type) === null;
    }

    /**
     * Whether the block renders a whole page section through its own view.
     */
    public function isSectionBlock(string $type): bool
    {
        $block = $this->registeredBlocks()[$type] ?? null;

        return $block !== null && ! empty($block['view']) && ! empty($block['section']);
    }

    /**
     * Render a view-backed block with its default props merged under the saved ones.
     * Returns null when the type has no view, so callers can fall back to their own rendering.
     *
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $context
     */
    public function renderViewBlock(string $type, array $props, array $context = []): ?string
    {
        $block = $this->registeredBlocks()[$type] ?? null;
        $view = $block['view'] ?? null;

        if (! $view || ! view()->exists($view)) {
            return null;
        }

        $defaults = (array) ($block['defaultProps'] ?? []);

        if (! empty($block['strictProps'])) {
            $allowedKeys = array_merge(array_keys($defaults), array_column((array) ($block['fields'] ?? []), 'key'));
            $props = array_intersect_key($props, array_flip($allowedKeys));
        }

        $props = array_replace($defaults, $props);

        return view($view, array_merge($context, ['props' => $props, 'blockType' => $type]))->render();
    }

    /**
     * Get all registered blocks including core blocks and plugin blocks.
     *
     * @return array<string, mixed>
     */
    public function getBlocks(): array
    {
        $coreBlocks = $this->getDefaultCoreBlocks();

        return array_values(array_merge($coreBlocks, $this->registeredBlocks()));
    }

    public function resolve(): array
    {
        $result = [];
        foreach ($this->providers as $provider) {
            $result = array_merge($result, $provider());
        }

        return $result;
    }

    /**
     * Define default built-in core blocks.
     *
     * @return array<string, mixed>
     */
    protected function getDefaultCoreBlocks(): array
    {
        return [
            'core/heading' => [
                'type' => 'core/heading',
                'name' => __('pages.builder.blocks.heading.name'),
                'category' => 'basic',
                'icon' => 'Heading01Icon',
                'description' => __('pages.builder.blocks.heading.description'),
                'defaultProps' => [
                    'text' => __('pages.builder.blocks.heading.default_text'),
                    'tag' => 'h2',
                    'align' => 'left',
                    'color' => '',
                ],
            ],
            'core/text' => [
                'type' => 'core/text',
                'name' => __('pages.builder.blocks.text.name'),
                'category' => 'basic',
                'icon' => 'TextFontIcon',
                'description' => __('pages.builder.blocks.text.description'),
                'defaultProps' => [
                    'content' => __('pages.builder.blocks.text.default_content'),
                    'align' => 'left',
                ],
            ],
            'core/button' => [
                'type' => 'core/button',
                'name' => __('pages.builder.blocks.button.name'),
                'category' => 'basic',
                'icon' => 'CursorPointer01Icon',
                'description' => __('pages.builder.blocks.button.description'),
                'defaultProps' => [
                    'text' => __('pages.builder.blocks.button.default_text'),
                    'url' => '#',
                    'target' => '_self',
                    'variant' => 'primary',
                    'size' => 'md',
                    'align' => 'left',
                ],
            ],
            'core/image' => [
                'type' => 'core/image',
                'name' => __('pages.builder.blocks.image.name'),
                'category' => 'media',
                'icon' => 'Image01Icon',
                'description' => __('pages.builder.blocks.image.description'),
                'defaultProps' => [
                    'src' => '',
                    'url' => '',
                    'target' => '_self',
                    'alt' => __('pages.builder.blocks.image.default_alt'),
                    'caption' => '',
                    'aspectRatio' => 'auto',
                    'rounded' => 'lg',
                ],
            ],
            'core/columns' => [
                'type' => 'core/columns',
                'name' => __('pages.builder.blocks.columns.name'),
                'category' => 'layout',
                'icon' => 'Layout2ColumnIcon',
                'description' => __('pages.builder.blocks.columns.description'),
                'defaultProps' => [
                    'layout' => '1/2+1/2',
                    'gap' => 'md',
                    'columns' => [
                        [
                            'id' => 'col_inner_1',
                            'width' => 6,
                            'blocks' => [],
                        ],
                        [
                            'id' => 'col_inner_2',
                            'width' => 6,
                            'blocks' => [],
                        ],
                    ],
                ],
            ],
            'core/spacer' => [
                'type' => 'core/spacer',
                'name' => __('pages.builder.blocks.spacer.name'),
                'category' => 'layout',
                'icon' => 'ArrowUpDownIcon',
                'description' => __('pages.builder.blocks.spacer.description'),
                'defaultProps' => [
                    'height' => 40,
                ],
            ],
            'core/divider' => [
                'type' => 'core/divider',
                'name' => __('pages.builder.blocks.divider.name'),
                'category' => 'layout',
                'icon' => 'MinusSignIcon',
                'description' => __('pages.builder.blocks.divider.description'),
                'defaultProps' => [
                    'style' => 'solid',
                    'color' => '#e2e8f0',
                ],
            ],
            'core/accordion' => [
                'type' => 'core/accordion',
                'name' => __('pages.builder.blocks.accordion.name'),
                'category' => 'interactive',
                'icon' => 'HelpCircleIcon',
                'description' => __('pages.builder.blocks.accordion.description'),
                'defaultProps' => [
                    'title' => __('pages.builder.blocks.accordion.default_title'),
                    'items' => [
                        ['question' => __('pages.builder.blocks.accordion.q1'), 'answer' => __('pages.builder.blocks.accordion.a1')],
                        ['question' => __('pages.builder.blocks.accordion.q2'), 'answer' => __('pages.builder.blocks.accordion.a2')],
                    ],
                ],
            ],
            'core/blockquote' => [
                'type' => 'core/blockquote',
                'name' => __('pages.builder.blocks.blockquote.name'),
                'category' => 'basic',
                'icon' => 'QuoteDownIcon',
                'description' => __('pages.builder.blocks.blockquote.description'),
                'defaultProps' => [
                    'quote' => __('pages.builder.blocks.blockquote.default_quote'),
                    'author' => __('pages.builder.blocks.blockquote.default_author'),
                    'variant' => 'default',
                    'align' => 'left',
                ],
            ],
            'core/video' => [
                'type' => 'core/video',
                'name' => __('pages.builder.blocks.video.name'),
                'category' => 'media',
                'icon' => 'Video01Icon',
                'description' => __('pages.builder.blocks.video.description'),
                'defaultProps' => [
                    'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                    'poster' => '',
                    'aspectRatio' => '16/9',
                    'autoplay' => false,
                    'controls' => true,
                ],
            ],
            'core/feature' => [
                'type' => 'core/feature',
                'name' => __('pages.builder.blocks.feature.name'),
                'category' => 'interactive',
                'icon' => 'CheckmarkBadge01Icon',
                'description' => __('pages.builder.blocks.feature.description'),
                'defaultProps' => [
                    'icon' => 'Sparkles',
                    'title' => __('pages.builder.blocks.feature.default_title'),
                    'description' => __('pages.builder.blocks.feature.default_description'),
                    'linkText' => __('pages.builder.blocks.feature.default_link'),
                    'linkUrl' => '#',
                    'target' => '_self',
                    'badge' => __('pages.builder.blocks.feature.default_badge'),
                ],
            ],
            'core/cta' => [
                'type' => 'core/cta',
                'name' => __('pages.builder.blocks.cta.name'),
                'category' => 'interactive',
                'icon' => 'Megaphone01Icon',
                'description' => __('pages.builder.blocks.cta.description'),
                'defaultProps' => [
                    'title' => __('pages.builder.blocks.cta.default_title'),
                    'subtitle' => __('pages.builder.blocks.cta.default_subtitle'),
                    'buttonText' => __('pages.builder.blocks.cta.default_button'),
                    'buttonUrl' => '#',
                    'target' => '_self',
                    'buttonVariant' => 'primary',
                    'bgImage' => '',
                    'bgColor' => '#0f172a',
                    'textColor' => '#ffffff',
                    'align' => 'center',
                ],
            ],
            'core/stats' => [
                'type' => 'core/stats',
                'name' => __('pages.builder.blocks.stats.name'),
                'category' => 'interactive',
                'icon' => 'Analytics01Icon',
                'description' => __('pages.builder.blocks.stats.description'),
                'defaultProps' => [
                    'value' => __('pages.builder.blocks.stats.default_value'),
                    'label' => __('pages.builder.blocks.stats.default_label'),
                    'description' => __('pages.builder.blocks.stats.default_desc'),
                    'prefix' => '',
                    'suffix' => '',
                ],
            ],
            'core/testimonial' => [
                'type' => 'core/testimonial',
                'name' => __('pages.builder.blocks.testimonial.name'),
                'category' => 'interactive',
                'icon' => 'UserStar01Icon',
                'description' => __('pages.builder.blocks.testimonial.description'),
                'defaultProps' => [
                    'quote' => __('pages.builder.blocks.testimonial.default_quote'),
                    'author' => __('pages.builder.blocks.testimonial.default_author'),
                    'role' => __('pages.builder.blocks.testimonial.default_role'),
                    'avatar' => '',
                    'rating' => 5,
                ],
            ],
            'core/pricing' => [
                'type' => 'core/pricing',
                'name' => __('pages.builder.blocks.pricing.name'),
                'category' => 'interactive',
                'icon' => 'Tag01Icon',
                'description' => __('pages.builder.blocks.pricing.description'),
                'defaultProps' => [
                    'name' => __('pages.builder.blocks.pricing.default_name'),
                    'price' => __('pages.builder.blocks.pricing.default_price'),
                    'period' => __('pages.builder.blocks.pricing.default_period'),
                    'description' => __('pages.builder.blocks.pricing.default_desc'),
                    'badge' => __('pages.builder.blocks.pricing.default_badge'),
                    'isFeatured' => true,
                    'features' => [
                        __('pages.builder.blocks.pricing.f1'),
                        __('pages.builder.blocks.pricing.f2'),
                        __('pages.builder.blocks.pricing.f3'),
                        __('pages.builder.blocks.pricing.f4'),
                    ],
                    'buttonText' => __('pages.builder.blocks.pricing.default_button'),
                    'buttonUrl' => '#',
                    'target' => '_self',
                ],
            ],
            'core/gallery' => [
                'type' => 'core/gallery',
                'name' => __('pages.builder.blocks.gallery.name'),
                'category' => 'media',
                'icon' => 'ImagesIcon',
                'description' => __('pages.builder.blocks.gallery.description'),
                'defaultProps' => [
                    'columns' => 3,
                    'images' => [],
                ],
            ],
            'core/html' => [
                'type' => 'core/html',
                'name' => __('pages.builder.blocks.html.name'),
                'category' => 'interactive',
                'icon' => 'CodeIcon',
                'description' => __('pages.builder.blocks.html.description'),
                'defaultProps' => [
                    'code' => __('pages.builder.blocks.html.default_code'),
                ],
            ],
        ];
    }
}
