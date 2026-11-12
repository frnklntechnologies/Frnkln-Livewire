<?php

use Frnkln\Plugins\Hooks\HookManager;
use Frnkln\Themes\Theme;
use Illuminate\Support\Facades\Lang;

if (! function_exists('trans_fb')) {
    /**
     * Translate the given message, returning a fallback string when the key does not exist.
     * Plugin dot-notation keys (e.g. 'blog.title' → 'blog::blog.title') are resolved by FrnklnTranslator.
     */
    function trans_fb(string $key, ?string $fallback = null, array $replace = [], ?string $locale = null): string
    {
        if (Lang::has($key, $locale)) {
            return (string) __($key, $replace, $locale);
        }

        return $fallback ?? $key;
    }
}

if (! function_exists('hook')) {
    /**
     * Render handlers registered for a given hook slot.
     */
    function hook(string $slot, array $data = []): string
    {
        return app(HookManager::class)->render($slot, $data);
    }
}

if (! function_exists('theme_option')) {
    /**
     * Option of the active theme (declared in its config/options.json), translated for the current locale
     * and falling back to the declared default.
     */
    function theme_option(string $key, mixed $default = null): mixed
    {
        return app(Theme::class)->option($key, $default);
    }
}
