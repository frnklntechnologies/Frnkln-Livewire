<?php

namespace Frnkln\Plugins\Facades;

use Frnkln\Plugins\Hooks\HookManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void addAction(string $hook, callable $callback, int $priority = 20)
 * @method static void addFilter(string $hook, callable $callback, int $priority = 20)
 * @method static void action(string $hook, mixed ...$args)
 * @method static mixed filter(string $hook, mixed $value, mixed ...$args)
 * @method static bool hasAction(string $hook)
 * @method static bool hasFilter(string $hook)
 * @method static void removeAction(string $hook, ?callable $callback = null)
 * @method static void removeFilter(string $hook, ?callable $callback = null)
 *
 * @see HookManager
 */
class Hook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HookManager::class;
    }
}
