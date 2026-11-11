<?php

namespace Plugins\Members\Http\Controllers\Concerns;

use App\Services\ThemeContextService;

trait ProvidesThemeContext
{
    /**
     * Public member pages use the active theme's own version when it provides one
     * (website::plugins.members.{name}), so they follow the theme's markup; the plugin views are the fallback.
     */
    protected function memberView(string $name): string
    {
        $themeView = "website::plugins.members.{$name}";

        return view()->exists($themeView) ? $themeView : "members::{$name}";
    }

    /**
     * Menus and settings of the public site, so member pages render inside the active theme
     * exactly like any other page (same header menu, footer menu and theme settings).
     *
     * @return array{menuItems: array<int, mixed>, footerMenuItems: array<int, mixed>, theme: array<string, mixed>}
     */
    protected function getThemeContext(): array
    {
        $context = app(ThemeContextService::class);

        return [
            'menuItems' => $context->getMainMenuItems(),
            'footerMenuItems' => $context->getFooterMenuItems(),
            'theme' => $context->getThemeSettingsMap(),
        ];
    }
}
