<?php

namespace Frnkln\Facades;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool bool(string $key, bool $default = false)
 * @method static array many(array $keys)
 * @method static array all()
 * @method static array getByPrefix(string $prefix)
 * @method static void set(string $key, mixed $value)
 * @method static void forget(string $key)
 *
 * @see SettingsService
 */
class Setting extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingsService::class;
    }
}
