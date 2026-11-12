<?php

namespace Frnkln\Themes;

use Frnkln\Themes\Assets\ThemeAssets;

/**
 * Entry point of a theme: `src/{Studly}Theme.php` in the theme folder, resolved by the core from the
 * theme namespace (or the `class` key of theme.json). Everything a theme declares to the core lives here,
 * so themes need no controllers, routes or service providers of their own:
 *
 *  - assets():        stylesheets and scripts, in the head or footer container, with dependencies;
 *  - pageTemplates(): templates offered in the page editor and the layout each one uses;
 *  - menuLocations(): menu locations the theme renders;
 *  - sidebars():      widget areas the theme renders with Theme::sidebar();
 *  - boot():          anything else (view composers, block option sets…), run once per request.
 *
 * A child theme (`"inherit": "parent-id"` in theme.json) without a class of its own uses the parent class.
 */
abstract class AbstractTheme
{
    /**
     * @param  array{id: string, path: string, manifest: array<string, mixed>}  $entry  Theme manifest entry.
     */
    public function __construct(protected array $entry) {}

    public function id(): string
    {
        return (string) $this->entry['id'];
    }

    public function path(string $path = ''): string
    {
        return rtrim((string) $this->entry['path'], '/\\').($path !== '' ? '/'.ltrim($path, '/') : '');
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        return (array) ($this->entry['manifest'] ?? []);
    }

    public function version(): string
    {
        return (string) ($this->manifest()['version'] ?? '1.0.0');
    }

    /**
     * Run once per request, after the theme views and options are available.
     */
    public function boot(): void {}

    /**
     * Register the theme stylesheets and scripts.
     */
    public function assets(ThemeAssets $assets): void {}

    /**
     * Page templates added by the theme (on top of the core default, full_width and without_layout).
     * Each template renders with `theme::layouts.{layout}` (falling back to `layouts.default`).
     *
     * @return array<string, array{label: string, layout?: string}>
     */
    public function pageTemplates(): array
    {
        return [];
    }

    /**
     * Menu locations the theme renders (on top of the core main_navigation and footer).
     *
     * @return array<string, string> location => label
     */
    public function menuLocations(): array
    {
        return [];
    }

    /**
     * Widget areas the theme renders with Theme::sidebar('{id}').
     *
     * @return array<string, array{name: string, description?: string}>
     */
    public function sidebars(): array
    {
        return [];
    }
}
