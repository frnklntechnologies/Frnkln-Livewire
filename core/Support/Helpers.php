<?php

namespace Frnkln\Support;

use App\Models\Setting;

class Helpers
{
    public static function corePath(string $path = ''): string
    {
        return base_path('core/'.ltrim($path, '/'));
    }

    public static function pluginPath(string $path = ''): string
    {
        return resource_path('plugins/'.ltrim($path, '/'));
    }

    public static function themePath(string $path = ''): string
    {
        return resource_path('themes/'.ltrim($path, '/'));
    }

    public static function adminDir(?string $path = null): string
    {
        $prefix = trim((string) config('frnkln.admin_dir', 'admin'), '/');
        $prefix = $prefix !== '' ? $prefix : 'admin';

        if ($path === null || trim($path) === '') {
            return $prefix;
        }

        return $prefix.'/'.ltrim($path, '/');
    }

    public static function adminUrl(?string $path = null): string
    {
        return url(static::adminDir($path));
    }

    public static function adminPrefix(): string
    {
        return static::adminDir();
    }

    public static function adminTitle(?string $default = null): string
    {
        $title = class_exists(Setting::class)
            ? Setting::getValue('general.admin_title')
            : null;

        if (! empty($title)) {
            return (string) $title;
        }

        return $default ?? config('app.name', 'Frnkln');
    }

    /**
     * Get all reserved slugs that cannot be intercepted by public page catch-all routing.
     *
     * @return array<int, string>
     */
    public static function reservedSlugs(): array
    {
        $current = static::adminPrefix();

        $reserved = [
            'account',
            'login',
            'register',
            'forgot-password',
            'reset-password',
            'logout',
            'api',
            'auth',
            'locale',
            'robots.txt',
            $current,
        ];

        return array_values(array_unique(array_filter($reserved)));
    }

    /**
     * Get a regex pattern that excludes all reserved slugs.
     */
    public static function reservedSlugsPattern(): string
    {
        $escaped = array_map(fn ($slug) => preg_quote($slug, '/'), static::reservedSlugs());

        return '^(?!'.implode('|', $escaped).').*$';
    }
}
