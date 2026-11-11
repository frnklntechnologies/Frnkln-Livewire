<?php

namespace Frnkln\Facades;

use Frnkln\Plugins\Hooks\HookManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void register(string $slot, callable|string $handler, int $priority = 10)
 * @method static string render(string $slot, array $data = [])
 *
 * @see HookManager
 */
class PluginSlot extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HookManager::class;
    }
}
