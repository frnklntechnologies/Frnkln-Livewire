<?php

namespace Themes\Landor;

use Frnkln\Themes\AbstractTheme;
use Frnkln\Themes\Assets\ThemeAssets;
use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Themes\Landor\Support\Landor;

/**
 * Landor declarations for the core: the template's stylesheets and classic scripts, the widget area of the
 * blog sidebar and the `icons` option set used by the blocks in blocks/ (discovered by the core).
 * Routing, data, 404 pages and the demo content command all come from the core.
 */
class LandorTheme extends AbstractTheme
{
    /**
     * The template's stylesheets, in cascade order.
     *
     * @var array<int, string>
     */
    public const STYLES = ['bootstrap', 'magnific-popup', 'swiper-bundle', 'font-awesome-pro', 'odometer-min', 'spacing', 'main'];

    /**
     * The template's classic scripts, in load order (each one depends on the previous).
     *
     * @var array<string, string> id => file in public/js
     */
    public const SCRIPTS = [
        'jquery' => 'vendor/jquery.js',
        'waypoints' => 'vendor/waypoints.js',
        'bootstrap' => 'bootstrap-bundle.js',
        'isotope' => 'isotope.js',
        'magnific-popup' => 'magnific-popup.js',
        'swiper' => 'swiper-bundle.js',
        'nice-select' => 'nice-select.js',
        'odometer' => 'odometer.min.js',
        'gsap' => 'gsap.min.js',
        'scroll-smoother' => 'scroll-smoother.js',
        'scroll-to' => 'ScrollToPlugin.min.js',
        'scroll-trigger' => 'ScrollTrigger.min.js',
        'split-text' => 'splitText.min.js',
        'marquee' => 'Vanilla-marquee.min.js',
        'parallax' => 'paralax.js',
        'jarallax' => 'jaralax.min.js',
        'cursor' => 'cursor.js',
        'main' => 'main.js',
    ];

    public function boot(): void
    {
        if (app()->bound(ThemeBlockCatalog::class)) {
            app(ThemeBlockCatalog::class)->registerOptionSet($this->id(), 'icons', fn (): array => Landor::iconOptions());
        }
    }

    public function assets(ThemeAssets $assets): void
    {
        $previous = [];
        foreach (self::STYLES as $style) {
            $assets->container(ThemeAssets::HEAD)->add("landor-{$style}", "css/{$style}.css", $previous);
            $previous = ["landor-{$style}"];
        }

        $previous = [];
        foreach (self::SCRIPTS as $id => $file) {
            $assets->container(ThemeAssets::FOOTER)->add("landor-{$id}", "js/{$file}", $previous);
            $previous = ["landor-{$id}"];
        }
    }

    public function sidebars(): array
    {
        return [
            'blog_sidebar' => [
                'name' => 'landor::theme.sidebars.blog.name',
                'description' => 'landor::theme.sidebars.blog.description',
            ],
        ];
    }
}
