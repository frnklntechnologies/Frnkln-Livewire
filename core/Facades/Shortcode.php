<?php

namespace Frnkln\Facades;

use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void register(string $name, \Closure $handler)
 * @method static void unregister(string $name)
 * @method static bool has(string $name)
 * @method static array names()
 * @method static string parse(?string $content)
 * @method static string compile(?string $content)
 *
 * @see ShortcodeManager
 */
class Shortcode extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'frnkln.shortcode';
    }
}
