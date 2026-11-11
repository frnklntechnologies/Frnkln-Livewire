<?php

namespace Frnkln\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void addAction(string $name, callable $callback, int $priority = 10)
 * @method static void doAction(string $name, ...$args)
 * @method static void addFilter(string $name, callable $callback, int $priority = 10)
 * @method static mixed applyFilter(string $name, mixed $value, ...$args)
 * @method static \Frnkln\Themes\ThemeManager getTheme()
 * @method static \Frnkln\Plugins\PluginManager getPlugins()
 * @method static string adminDir(?string $path = null)
 * @method static string adminUrl(?string $path = null)
 *
 * @see \Frnkln\Core\Frnkln
 */
class Frnkln extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'frnkln';
    }
}
