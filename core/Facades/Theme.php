<?php

namespace Frnkln\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Runtime of the active public theme.
 *
 * @method static string id()
 * @method static string name()
 * @method static string version()
 * @method static string|null parentId(?string $themeId = null)
 * @method static \Frnkln\Themes\AbstractTheme instance()
 * @method static string view(string $name)
 * @method static bool hasView(string $name)
 * @method static string pluginView(string $plugin, string $view, ?string $fallback = null)
 * @method static \Illuminate\Http\Response scope(string|array $view, array $data = [], ?string $fallback = null, int $status = 200)
 * @method static string layout(?string $template = null)
 * @method static \Frnkln\Themes\Theme set(string $region, mixed $value)
 * @method static mixed get(string $region, mixed $default = null)
 * @method static bool has(string $region)
 * @method static \Frnkln\Themes\Theme addBodyClass(string|array $classes)
 * @method static string bodyClass(string $extra = '')
 * @method static mixed option(string $key, mixed $default = null)
 * @method static array options()
 * @method static array pageTemplates()
 * @method static array menuLocations()
 * @method static array menu(string $location)
 * @method static array sidebars(?string $themeId = null)
 * @method static \Illuminate\Support\HtmlString sidebar(string $id)
 * @method static bool hasWidgets(string $sidebarId)
 * @method static \Frnkln\Themes\Assets\ThemeAssets assets()
 * @method static string asset(string $path)
 * @method static \Illuminate\Support\HtmlString head()
 * @method static \Illuminate\Support\HtmlString footer()
 *
 * @see \Frnkln\Themes\Theme
 */
class Theme extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Frnkln\Themes\Theme::class;
    }
}
