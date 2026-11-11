<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const TTL = 3600;

    private const PREFIX = 'setting.';

    public function get(string $key, mixed $default = null): mixed
    {
        return Setting::getValue($key, $default);
    }

    /**
     * Retrieve a setting value cast to boolean.
     */
    public function bool(string $key, bool $default = false): bool
    {
        return static::toBool($this->get($key, $default));
    }

    /**
     * Cast a value to boolean using FILTER_VALIDATE_BOOLEAN.
     */
    public static function toBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Retrieve multiple keys at once. Returns an associative array keyed by setting key.
     */
    public function many(array $keys): array
    {
        $map = Setting::getAllSettingsMap();
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $map[$key] ?? null;
        }

        return $result;
    }

    /**
     * Retrieve all settings as a key => decrypted value map.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Setting::getAllSettingsMap();
    }

    /**
     * Retrieve all settings matching a prefix (e.g. 'mail.').
     *
     * @return array<string, mixed>
     */
    public function getByPrefix(string $prefix): array
    {
        $map = Setting::getAllSettingsMap();
        $result = [];

        foreach ($map as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::setValue($key, $value);
        Cache::forget(self::PREFIX.$key);
    }

    public function forget(string $key): void
    {
        Cache::forget(self::PREFIX.$key);
        Cache::forget(Setting::ALL_MAP_CACHE_KEY);
        Setting::clearRuntimeCache();
    }
}
