<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\Hooks\HookManager;
use Frnkln\Themes\Options\ThemeOptions;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Setting extends Model
{
    use Auditable;

    /** Cache key holding the raw (still encrypted) settings map. */
    public const ALL_MAP_CACHE_KEY = 'settings.all_map.v2';

    protected static array $runtimeCache = [];

    /** @var array<string, mixed>|null Per-request memo of the full settings map. */
    protected static ?array $allMapMemo = null;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => 'string',
        ];
    }

    public static function clearRuntimeCache(): void
    {
        static::$runtimeCache = [];
        static::$allMapMemo = null;
        Cache::forget(self::ALL_MAP_CACHE_KEY);
    }

    protected static function booted(): void
    {
        // Encrypt sensitive values at save time. Uses `saving` (not a
        // mutator) so both `key` and `value` are guaranteed to be set
        // regardless of attribute assignment order in updateOrCreate/fill.
        static::saving(function (self $setting): void {
            $raw = $setting->attributes['value'] ?? null;
            $key = $setting->attributes['key'] ?? '';

            if ($raw === null || $raw === '' || ! self::isSensitiveKey($key)) {
                return;
            }

            // Idempotent: if already encrypted, decryptString succeeds and
            // we skip re-encrypting.
            try {
                Crypt::decryptString((string) $raw);

                return;
            } catch (DecryptException) {
                // Plaintext — encrypt below.
            }

            $setting->attributes['value'] = Crypt::encryptString((string) $raw);
        });

        $clearExtraCaches = function (self $setting): void {
            static::$runtimeCache = [];
            static::$allMapMemo = null;
            Cache::forget(self::ALL_MAP_CACHE_KEY);
            Cache::forget('setting.'.$setting->key);

            if (str_starts_with($setting->key, 'theme.')) {
                Cache::forget('theme_settings');
                Cache::forget('theme_settings_map');
                Cache::forget('theme.active');
            }

            if (str_starts_with($setting->key, ThemeOptions::PREFIX.'.') && app()->bound(ThemeOptions::class)) {
                app(ThemeOptions::class)->flush();
            }

            // Notify plugins that a setting was saved/deleted so they can clear their own caches
            if (app()->bound(HookManager::class)) {
                Hook::action('setting.saved', $setting);
            }
        };

        static::saved($clearExtraCaches);
        static::deleted($clearExtraCaches);
    }

    /**
     * Retrieve all settings as a key => decrypted value map with caching.
     *
     * @return array<string, mixed>
     */
    public static function getAllSettingsMap(): array
    {
        if (static::$allMapMemo !== null) {
            return static::$allMapMemo;
        }

        // Cache the raw rows so encrypted values never sit decrypted in the cache store.
        $load = fn (): array => DB::table('settings')->pluck('value', 'key')->all();

        $decrypt = function (array $raw): array {
            foreach ($raw as $key => $value) {
                $raw[$key] = self::decryptValue((string) $key, $value);
            }

            return $raw;
        };

        try {
            return static::$allMapMemo = $decrypt(Cache::remember(self::ALL_MAP_CACHE_KEY, 3600, $load));
        } catch (\Throwable) {
            try {
                return static::$allMapMemo = $decrypt($load());
            } catch (\Throwable) {
                return [];
            }
        }
    }

    /**
     * All settings under a prefix (e.g. `media` → `media.*`), keyed by full key, with sensitive values decrypted.
     * Use this instead of `Setting::where('key', 'like', ...)->pluck('value', 'key')`: `pluck()` bypasses the
     * `value` accessor and would return ciphertext for encrypted keys.
     *
     * @return Collection<string, mixed>
     */
    public static function group(string $prefix): Collection
    {
        $prefix = rtrim($prefix, '.').'.';

        return collect(static::getAllSettingsMap())
            ->filter(fn (mixed $value, string $key): bool => str_starts_with($key, $prefix));
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, static::$runtimeCache)) {
            return static::$runtimeCache[$key] ?? $default;
        }

        $map = static::getAllSettingsMap();
        if (array_key_exists($key, $map)) {
            static::$runtimeCache[$key] = $map[$key];

            return $map[$key] ?? $default;
        }

        // If not in map, cache default in runtime to avoid redundant lookups
        static::$runtimeCache[$key] = $default;

        return $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        static::$runtimeCache[$key] = $value;
        Cache::forget('setting.'.$key);
        Cache::forget(self::ALL_MAP_CACHE_KEY);
    }

    /**
     * Accessor: transparently decrypt sensitive values on read.
     * Legacy plaintext values are returned as-is so migration is a no-op
     * deploy — run `frnkln:settings:encrypt` to rewrite them encrypted.
     */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $raw, array $attributes): mixed => self::decryptValue($attributes['key'] ?? '', $raw)
        );
    }

    /**
     * Decrypt a stored value when its key is sensitive; legacy plaintext is returned as-is.
     */
    public static function decryptValue(string $key, mixed $raw): mixed
    {
        if ($raw === null || $raw === '' || ! self::isSensitiveKey($key)) {
            return $raw;
        }

        try {
            return Crypt::decryptString((string) $raw);
        } catch (DecryptException) {
            // Value predates encryption — return plaintext for compatibility.
            return $raw;
        }
    }

    /**
     * Check whether a setting key matches the configured sensitive list.
     * Supports wildcard "*" which matches a single path segment.
     */
    public static function isSensitiveKey(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        foreach ((array) config('frnkln.security.encrypted_settings', []) as $pattern) {
            if ($pattern === $key) {
                return true;
            }
            if (str_contains($pattern, '*')) {
                $regex = '/^'.str_replace('\*', '[^.]+', preg_quote($pattern, '/')).'$/';
                if (preg_match($regex, $key)) {
                    return true;
                }
            }
        }

        return false;
    }
}
