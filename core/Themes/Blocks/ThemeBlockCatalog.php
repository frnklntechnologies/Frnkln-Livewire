<?php

namespace Frnkln\Themes\Blocks;

use App\Services\UiBlocksRegistry;
use Frnkln\Themes\ThemeManager;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Exposes the blocks a theme ships in its `blocks/` folder to the Visual Builder. The builder asks the theme:
 * a theme opts in with `"supports": ["builder-blocks"]` in theme.json, its blocks are discovered and validated
 * when the theme manifest is built (ThemeBlockLoader), and only the active theme's blocks are registered.
 *
 * Every theme block gets the type `{theme}/{block}`, the `theme` category and the view
 * `{theme}-blocks::{block}.view`, all derived by the core, never read from the theme files.
 */
class ThemeBlockCatalog
{
    public const SUPPORT_FLAG = 'builder-blocks';

    /** @var array<string, array<string, callable(): array<int, array{value: string|int, label: string}>>> */
    private array $optionSets = [];

    /** @var array<string, true> */
    private array $registered = [];

    public function __construct(private ThemeManager $themes) {}

    /**
     * View namespace holding the block views of a theme.
     */
    public static function viewNamespace(string $themeId): string
    {
        return "{$themeId}-blocks";
    }

    /**
     * Whether the theme declares the builder blocks capability.
     */
    public function supports(string $themeId): bool
    {
        $supports = $this->themes->get($themeId)['manifest']['supports'] ?? [];

        return is_array($supports) && in_array(self::SUPPORT_FLAG, $supports, true);
    }

    /**
     * Provide a named option set for select fields (`"options": "{name}"`), resolved lazily in the request
     * locale. Takes precedence over the same name in blocks/options.json.
     *
     * @param  callable(): array<int, array{value: string|int, label: string}>  $resolver
     */
    public function registerOptionSet(string $themeId, string $name, callable $resolver): void
    {
        $this->optionSets[$themeId][$name] = $resolver;
    }

    /**
     * Register the active theme's blocks with the builder registry (once per theme).
     */
    public function registerActive(): void
    {
        $themeId = $this->themes->active();
        if ($themeId) {
            $this->register($themeId);
        }
    }

    public function register(string $themeId): void
    {
        $theme = $this->themes->get($themeId);
        if (! $theme || isset($this->registered[$themeId]) || ! $this->supports($themeId) || empty($theme['blocks'])) {
            return;
        }

        $this->registered[$themeId] = true;
        $themePath = rtrim((string) $theme['path'], '/\\');

        View::replaceNamespace(self::viewNamespace($themeId), $themePath.DIRECTORY_SEPARATOR.ThemeBlockLoader::DIRECTORY);

        $langPath = $themePath.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'lang';
        if (is_dir($langPath) && ! array_key_exists($themeId, Lang::getLoader()->namespaces())) {
            Lang::addNamespace($themeId, $langPath);
        }

        if (app()->bound(UiBlocksRegistry::class)) {
            app(UiBlocksRegistry::class)->registerBlocks(
                fn (): array => $this->themes->active() === $themeId ? $this->blocks($themeId) : [],
            );
        }
    }

    /**
     * Builder-ready block definitions of a theme, translated in the current locale.
     *
     * @return array<int, array<string, mixed>>
     */
    public function blocks(string $themeId): array
    {
        $theme = $this->themes->get($themeId);
        if (! $theme || ! $this->supports($themeId)) {
            return [];
        }

        $optionSets = (array) ($theme['block_options'] ?? []);
        $blocks = [];

        foreach ((array) ($theme['blocks'] ?? []) as $definition) {
            $blocks[] = [
                'type' => $definition['type'],
                'name' => $this->translate($definition['label']),
                'description' => $this->translate($definition['description']),
                'category' => 'theme',
                'icon' => $definition['icon'],
                'view' => self::viewNamespace($themeId).'::'.$definition['name'].'.view',
                'section' => (bool) $definition['section'],
                'strictProps' => true,
                'defaultProps' => $definition['defaultProps'],
                'fields' => $this->resolveFields($definition['fields'], $themeId, $optionSets),
                'thumbnail' => $definition['thumbnail'] ?? null,
            ];
        }

        return $blocks;
    }

    /**
     * Default props of a theme block (`{theme}/{block}`), empty when unknown.
     *
     * @return array<string, mixed>
     */
    public function defaultProps(string $type): array
    {
        [$themeId] = explode('/', $type, 2) + [''];

        return (array) ($this->themes->get($themeId)['blocks'][$type]['defaultProps'] ?? []);
    }

    /**
     * Builder content made of full-width theme sections, one block per section (default pages, demo seeders).
     *
     * @param  array<int, string|array{0: string, 1: array<string, mixed>}>  $blocks  Block names, or [name, props].
     * @param  array<string, array<string, mixed>>  $overrides  Props per block name.
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function pageContent(string $themeId, array $blocks, array $overrides = [], array $settings = []): array
    {
        $sections = [];

        foreach ($blocks as $index => $entry) {
            [$name, $props] = is_array($entry) ? $entry : [$entry, []];
            $type = "{$themeId}/{$name}";
            $props = array_replace($this->defaultProps($type), $overrides[$name] ?? [], $props);
            $id = Str::lower(Str::random(8));

            $sections[] = [
                'id' => "sec_{$id}",
                'settings' => [
                    'fullWidth' => true,
                    'containerType' => 'fluid',
                    'padding' => ['top' => '0px', 'bottom' => '0px', 'left' => '0px', 'right' => '0px'],
                ],
                'rows' => [[
                    'id' => "row_{$id}",
                    'columns' => [[
                        'id' => "col_{$id}",
                        'width' => 12,
                        'blocks' => [[
                            'id' => "blk_{$id}_{$index}",
                            'type' => $type,
                            'props' => $props,
                        ]],
                    ]],
                ]],
            ];
        }

        return [
            'version' => '1.0',
            'settings' => array_replace(['custom_css' => '', 'page_background' => '#ffffff'], $settings),
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, array<int, array{value: string, label: string}>>  $fileOptionSets
     * @return array<int, array<string, mixed>>
     */
    private function resolveFields(array $fields, string $themeId, array $fileOptionSets): array
    {
        return array_map(function (array $field) use ($themeId, $fileOptionSets): array {
            $field['label'] = $this->translate($field['label']);

            if (isset($field['help'])) {
                $field['help'] = $this->translate($field['help']);
            }

            if (array_key_exists('options', $field)) {
                $options = is_string($field['options'])
                    ? $this->optionSet($themeId, $field['options'], $fileOptionSets)
                    : $field['options'];

                $field['options'] = array_map(fn (array $option): array => array_filter([
                    'value' => (string) $option['value'],
                    'label' => $this->translate((string) $option['label']),
                    'image' => isset($option['image']) ? (string) $option['image'] : null,
                ], fn ($value): bool => $value !== null), $options);
            }

            if (isset($field['fields'])) {
                $field['fields'] = $this->resolveFields($field['fields'], $themeId, $fileOptionSets);
            }

            return $field;
        }, $fields);
    }

    /**
     * @param  array<string, array<int, array{value: string, label: string}>>  $fileOptionSets
     * @return array<int, array{value: string|int, label: string}>
     */
    private function optionSet(string $themeId, string $name, array $fileOptionSets): array
    {
        if (isset($this->optionSets[$themeId][$name])) {
            $options = ($this->optionSets[$themeId][$name])();

            return array_values(array_filter((array) $options, fn (mixed $option): bool => is_array($option)
                && isset($option['value'], $option['label'])
                && is_scalar($option['value'])
                && is_string($option['label'])));
        }

        if (isset($fileOptionSets[$name])) {
            return $fileOptionSets[$name];
        }

        logger()->warning('Theme block option set not found.', ['theme' => $themeId, 'set' => $name]);

        return [];
    }

    private function translate(string $value): string
    {
        return ThemeBlockSchema::isTranslationKey($value) ? (string) __($value) : $value;
    }
}
