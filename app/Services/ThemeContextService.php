<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Themes\Options\SiteTranslations;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Theme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ThemeContextService
{
    public const ALLOWED_MENU_REFERENCE_MODELS = [
        Page::class,
        'Plugins\Blog\Models\Category',
        'Plugins\Blog\Models\Post',
    ];

    /**
     * Retrieve normalized theme settings for preview and frontend rendering.
     *
     * @return array<string, mixed>
     */
    public function getThemeSettings(): array
    {
        return Cache::remember('theme_settings', 3600, function () {
            $settings = Setting::group('theme');

            $get = fn (string $key, mixed $default = null) => $settings["theme.{$key}"] ?? $default;

            return [
                'site_title' => $get('site_title', config('app.name')),
                'site_description' => $get('site_description'),
                'site_logo' => $get('site_logo'),
                'favicon' => $get('favicon'),
                'seo_og_image' => $get('seo_og_image'),
                'copyright' => $get('copyright'),
                'date_format' => $get('date_format', 'F j, Y'),
                'social_links' => json_decode((string) $get('social_links', '[]'), true) ?: [],
                'analytics_id' => $get('analytics_id'),
            ];
        });
    }

    /**
     * Everything theme views read from `$theme`: the site-wide `theme.*` settings (unprefixed, with the site texts
     * translated for the current locale) merged with the active theme's options (declared defaults filling the gaps).
     *
     * @return array<string, mixed>
     */
    public function getThemeSettingsMap(): array
    {
        return [
            ...$this->storedThemeSettingsMap(),
            ...SiteTranslations::for(app()->getLocale()),
            ...app(ThemeOptions::class)->all(),
        ];
    }

    /**
     * Resolved tree of a menu (normalized URLs, nested children).
     *
     * @return array<int, array<string, mixed>>
     */
    public function menuTree(Menu $menu): array
    {
        return $this->resolveMenuTree($menu);
    }

    /**
     * Stored theme.* settings as a flat unprefixed key => value map (cached).
     *
     * @return array<string, mixed>
     */
    protected function storedThemeSettingsMap(): array
    {
        return Cache::remember('theme_settings_map', 3600, function () {
            $settings = Setting::where('key', 'like', 'theme.%')->get();
            $mapped = [];

            foreach ($settings as $setting) {
                $cleanKey = str_replace('theme.', '', $setting->key);
                $mapped[$cleanKey] = $setting->value;
            }

            return $mapped;
        });
    }

    /**
     * Retrieve the main navigation menu items for the Page Builder preview.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMainMenuItems(): array
    {
        $locale = app()->getLocale();

        return Cache::remember("theme_main_menu_{$locale}", 3600, function () {
            $menu = Menu::where('location', 'main_navigation')
                ->where('is_active', true)
                ->first();

            if (! $menu) {
                return [];
            }

            return $this->resolveMenuTree($menu);
        });
    }

    /**
     * Retrieve the footer menu items for the Page Builder preview.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFooterMenuItems(): array
    {
        $locale = app()->getLocale();

        return Cache::remember("theme_footer_menu_{$locale}", 3600, function () {
            $menu = Menu::where(function ($q) {
                $q->where('location', 'footer')->orWhere('slug', 'footer');
            })
                ->where('is_active', true)
                ->first();

            if (! $menu) {
                return [];
            }

            return $this->resolveMenuTree($menu);
        });
    }

    /**
     * Retrieve hierarchical menu tree by theme location (e.g. main_menu, footer_menu).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMenuTreeByLocation(string $location): array
    {
        $locale = app()->getLocale();
        $cacheKey = "theme_menu_{$location}_{$locale}";

        return Cache::remember($cacheKey, 3600, function () use ($location) {
            $menu = Menu::where('location', $location)
                ->where('is_active', true)
                ->first();

            if (! $menu && $location === 'main_menu') {
                $menu = Menu::where('is_active', true)->first();
            }

            if (! $menu) {
                return [];
            }

            return $this->resolveMenuTree($menu);
        });
    }

    /**
     * Fetch breaking news items for the builder preview toolbar via plugin hook.
     *
     * @return array<int, mixed>
     */
    public function getBreakingNews(): array
    {
        return Hook::filter('page_builder.breaking_news', []);
    }

    /**
     * Clear all cached menu trees across all configured locales and locations.
     */
    public static function clearMenuCaches(): void
    {
        $locales = array_unique(array_filter([
            'pt_BR',
            'pt-BR',
            'en',
            'es',
            config('app.locale'),
            config('app.fallback_locale'),
            ...config('app.available_locales', []),
            ...array_keys(SiteTranslations::locales()),
        ]));

        // Locations of the active theme ({Studly}Theme::menuLocations()) are cached the same way.
        $locations = array_unique(['main_menu', 'footer_menu', 'main_navigation', 'footer', ...array_keys(app(Theme::class)->menuLocations())]);

        foreach ($locales as $locale) {
            Cache::forget("theme_main_menu_{$locale}");
            Cache::forget("theme_footer_menu_{$locale}");

            foreach ($locations as $location) {
                Cache::forget("theme_menu_{$location}_{$locale}");
            }
        }
    }

    /**
     * Resolve a Menu's root items and descendants without N+1 queries.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveMenuTree(Menu $menu): array
    {
        $items = $menu->rootItems()->with('allChildren')->get();

        $pageIds = collect();
        $this->collectPageIds($items, $pageIds);

        $pageSlugs = $pageIds->isNotEmpty()
            ? Page::whereIn('id', $pageIds->unique())->pluck('slug', 'id')
            : collect();

        return $this->resolveMenuItemUrls($items, $pageSlugs)->toArray();
    }

    protected function isPageReference(?string $type, ?string $itemType = null): bool
    {
        return $itemType === 'page' || in_array($type, ['Page', 'App\Models\Page', Page::class], true);
    }

    protected function collectPageIds(Collection $items, Collection $pageIds): void
    {
        foreach ($items as $item) {
            if ($this->isPageReference($item->reference_type, $item->type ?? null) && $item->reference_id) {
                $pageIds->push($item->reference_id);
            }
            if ($item->relationLoaded('allChildren') && $item->allChildren->isNotEmpty()) {
                $this->collectPageIds($item->allChildren, $pageIds);
            }
        }
    }

    protected function resolveMenuItemUrls(Collection $items, Collection $pageSlugs): Collection
    {
        return $items->map(function ($item) use ($pageSlugs) {
            $url = $this->resolveMenuItemUrl($item, $pageSlugs);

            $children = collect();
            if ($item->relationLoaded('allChildren') && $item->allChildren->isNotEmpty()) {
                $children = $this->resolveMenuItemUrls($item->allChildren, $pageSlugs);
            }

            return [
                'id' => $item->uuid ?: $item->id,
                'title' => $item->title,
                'url' => $url,
                'target' => $item->target ?? '_self',
                'icon' => $item->icon,
                'children' => $children->toArray(),
            ];
        });
    }

    protected function resolveMenuItemUrl(object $item, Collection $pageSlugs): string
    {
        if ($this->isPageReference($item->reference_type ?? null, $item->type ?? null) && $item->reference_id) {
            if ($pageSlugs->has($item->reference_id)) {
                $slug = $pageSlugs->get($item->reference_id);

                return ($slug === null || $slug === '') ? '/' : '/'.ltrim((string) $slug, '/');
            }

            return $this->sanitizeMenuUrl($item->url ?: '#');
        }

        if (! empty($item->reference_type) && ! empty($item->reference_id)) {
            $customUrl = Hook::filter('menu.resolve_item_url', null, $item);
            if ($customUrl !== null) {
                return $this->sanitizeMenuUrl((string) $customUrl);
            }

            $refClass = ltrim((string) $item->reference_type, '\\');
            if (in_array($refClass, self::ALLOWED_MENU_REFERENCE_MODELS, true) && class_exists($refClass)) {
                $refModel = $refClass::find($item->reference_id);
                if ($refModel && isset($refModel->slug)) {
                    $prefix = strtolower(class_basename($refClass));

                    return '/'.$prefix.'/'.$refModel->slug;
                }
            }

            return $this->sanitizeMenuUrl($item->url ?: '#');
        }

        return $this->sanitizeMenuUrl($item->url ?: '#');
    }

    public function sanitizeMenuUrl(?string $url): string
    {
        $trimmed = trim((string) $url);
        if ($trimmed === '' || preg_match('/^\s*(javascript|vbscript|data):/i', $trimmed)) {
            return '#';
        }

        return $trimmed;
    }
}
