<?php

declare(strict_types=1);

namespace App\Services;

use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\Auth\Authenticatable;

class DashboardNavigationService
{
    /** @var array<string, mixed>|null */
    protected ?array $translations = null;

    /** @var array<string, array<string, mixed>> */
    protected array $navigationMemo = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    protected array $settingsMemo = [];

    /**
     * Core settings pages: [title key, description key, path below the admin dir, icon, permission].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    protected const CORE_SETTINGS = [
        ['settings.general', 'settings.general_description', 'settings/general', 'settings-01', 'settings.general'],
        ['settings.smart_tables', 'settings.smart_tables_description', 'settings/smart-tables', 'table', 'settings.general'],
        ['settings.theme_options', 'settings.theme_options_description', 'settings/theme', 'paint-board', 'settings.theme'],
        ['settings.mail_settings', 'settings.mail_settings_description', 'settings/mail', 'mail-at-sign-01', 'settings.mail'],
        ['settings.google_analytics', 'settings.google_analytics_description', 'settings/google-analytics', 'analytics-01', 'settings.google_analytics'],
        ['settings.captcha', 'settings.captcha_description', 'settings/captcha', 'refresh-03', 'settings.captcha'],
        ['settings.social_login', 'settings.social_login_description', 'settings/social-login', 'user-lock-01', 'settings.social_login'],
        ['settings.api_settings', 'settings.api_settings_description', 'settings/api', 'api', 'settings.api_key'],
        ['settings.website_tracking', 'settings.website_tracking_description', 'settings/website-tracking', 'globe-02', 'settings.google_analytics'],
    ];

    public function __construct(
        protected TranslationService $translationService,
    ) {}

    /**
     * Build the navigation structure, memoized for the current request since the
     * sidebar, header and command palette all request the same data.
     *
     * @param  array<int, mixed>  $pluginMenus
     * @return array<string, mixed>
     */
    public function buildNavigation(?Authenticatable $user = null, array $pluginMenus = [], ?string $adminDir = null, int $maxVisible = 9): array
    {
        $key = md5(serialize([$user?->getAuthIdentifier(), $pluginMenus, $adminDir, $maxVisible, app()->getLocale()]));

        return $this->navigationMemo[$key] ??= $this->computeNavigation($user, $pluginMenus, $adminDir, $maxVisible);
    }

    /**
     * Format a menu title key using application and plugin translations.
     */
    public function formatTitle(?string $key): string
    {
        if (empty($key)) {
            return '';
        }

        if ($this->translations === null) {
            $this->translations = $this->translationService->getTranslations();
        }

        $val = data_get($this->translations, $key);
        if (! empty($val) && is_string($val)) {
            return $val;
        }

        $laravelVal = __($key);
        if (is_string($laravelVal) && $laravelVal !== $key) {
            return $laravelVal;
        }

        // Only derive a label from strings shaped like a translation key (e.g. `blog.posts.title`).
        // Already-translated labels such as "Robots.txt" are returned untouched.
        if (preg_match('/^[a-z0-9_\-]+(::[a-z0-9_\-]+)?(\.[a-z0-9_\-]+)+$/', $key)) {
            $parts = explode('.', $key);
            $last = end($parts);
            if ($last === 'title') {
                $prev = $parts[count($parts) - 2] ?? $parts[0];

                return ucfirst($prev);
            }

            return ucfirst((string) $last);
        }

        return $key;
    }

    /**
     * Determine whether the given URL is active for the current request path.
     */
    public function isActive(string $url, ?string $adminDir = null): bool
    {
        $adminDir = $adminDir ?? Helpers::adminPrefix();
        $currentPath = trim(request()->path(), '/');

        if ($url === '' || str_starts_with($url, '#')) {
            return false;
        }

        $cleanUrl = trim(parse_url($url, PHP_URL_PATH) ?? '', '/');

        if ($cleanUrl === '') {
            return false;
        }

        if ($cleanUrl === $adminDir) {
            return $currentPath === $adminDir;
        }

        return $currentPath === $cleanUrl || str_starts_with($currentPath, $cleanUrl.'/');
    }

    /**
     * Whether a link is the active one among its siblings: it matches the current page and no sibling matches it
     * more specifically (e.g. /themes/widgets wins over /themes on the widgets page, so only one item is active).
     *
     * @param  array<int, string>  $siblingUrls
     */
    public function isActiveAmong(string $url, array $siblingUrls, ?string $adminDir = null): bool
    {
        if (! $this->isActive($url, $adminDir)) {
            return false;
        }

        $length = strlen(trim(parse_url($url, PHP_URL_PATH) ?? '', '/'));

        foreach ($siblingUrls as $sibling) {
            if ($sibling !== $url
                && strlen(trim(parse_url($sibling, PHP_URL_PATH) ?? '', '/')) > $length
                && $this->isActive($sibling, $adminDir)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Settings pages the user can open, grouped as Core and Plugins (empty groups are omitted).
     * Shared by the settings hub and the settings sidebar; memoized for the current request.
     *
     * @return array<int, array{key: string, label: string, items: array<int, array{title: string, description: string, href: string, icon: string}>}>
     */
    public function settingsGroups(?Authenticatable $user, ?string $adminDir = null): array
    {
        $adminDir ??= Helpers::adminPrefix();
        $key = md5(serialize([$user?->getAuthIdentifier(), $adminDir, app()->getLocale()]));

        return $this->settingsMemo[$key] ??= $this->computeSettingsGroups($user, $adminDir);
    }

    /**
     * @return array<int, array{key: string, label: string, items: array<int, array{title: string, description: string, href: string, icon: string}>}>
     */
    protected function computeSettingsGroups(?Authenticatable $user, string $adminDir): array
    {
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin']);

        $core = [];
        foreach (self::CORE_SETTINGS as [$title, $description, $path, $icon, $permission]) {
            if ($isAdmin || ($user && $user->can($permission))) {
                $core[] = [
                    'title' => $this->formatTitle($title),
                    'description' => $this->formatTitle($description),
                    'href' => '/'.$adminDir.'/'.$path,
                    'icon' => $icon,
                ];
            }
        }

        // Plugin items are already filtered by permission in PluginMenuRegistry::getSettingsItems().
        $plugins = array_map(fn (array $item): array => [
            'title' => $this->formatTitle($item['title'] ?? $item['name'] ?? ''),
            'description' => $this->formatTitle($item['description'] ?? ''),
            'href' => $this->normalizeHref((string) ($item['href'] ?? $item['url'] ?? '#'), $adminDir),
            'icon' => $item['icon'] ?? 'settings-01',
        ], app(PluginManager::class)->getSettingsItems());

        return array_values(array_filter([
            ['key' => 'core', 'label' => __('settings.groups.core'), 'items' => $core],
            ['key' => 'plugins', 'label' => __('settings.groups.plugins'), 'items' => $plugins],
        ], fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * Normalize a relative menu href so it is prefixed with the admin directory.
     */
    public function normalizeHref(string $href, string $adminDir): string
    {
        if ($href === '#' || $href === '' || str_starts_with($href, 'http')) {
            return $href ?: '#';
        }

        return '/'.$adminDir.'/'.ltrim(str_replace('/'.$adminDir, '', $href), '/');
    }

    /**
     * Build the full navigation structure for dashboard header and sidebar.
     *
     * @param  array<int, mixed>  $pluginMenus
     * @return array{
     *     dashboard: array<int, array<string, mixed>>,
     *     apps: array<int, array<string, mixed>>,
     *     settings: array<int, array<string, mixed>>,
     *     allItems: array<int, array<string, mixed>>,
     *     visibleItems: array<int, array<string, mixed>>,
     *     overflowItems: array<int, array<string, mixed>>,
     *     menuGroups: array<int, array{label: string, items: array<int, array<string, mixed>>}>,
     *     pluginMenus: array<int, array<string, mixed>>,
     *     isAdmin: bool
     * }
     */
    protected function computeNavigation(?Authenticatable $user, array $pluginMenus, ?string $adminDir, int $maxVisible): array
    {
        $adminDir = $adminDir ?? Helpers::adminPrefix();
        $isAdmin = $user !== null
            && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Super Admin', 'Admin']);

        $hasPermission = function (?string $permission) use ($user, $isAdmin): bool {
            if (! $permission) {
                return true;
            }
            if ($isAdmin) {
                return true;
            }
            if ($user === null || ! method_exists($user, 'hasPermissionTo')) {
                return false;
            }
            try {
                return (bool) $user->hasPermissionTo($permission);
            } catch (\Throwable) {
                return false;
            }
        };

        $navDashboard = [
            ['title' => __('common.sidebar.dashboard', ['default' => 'Dashboard']), 'href' => '/'.$adminDir, 'icon' => 'home-04', 'permission' => null],
            ['title' => __('common.sidebar.analytics', ['default' => 'Analytics']), 'href' => '/'.$adminDir.'/analytics', 'icon' => 'analytics-01', 'permission' => 'analytics.view'],
            ['title' => __('common.sidebar.kanban', ['default' => 'Kanban']), 'href' => '/'.$adminDir.'/kanban', 'icon' => 'kanban', 'permission' => 'kanban.view'],
        ];

        $navDashboard = array_values(array_filter($navDashboard, fn (array $item) => $hasPermission($item['permission'])));

        $canViewPages = $hasPermission('pages.view');

        $navApps = [];
        if ($canViewPages) {
            $navApps[] = [
                'title' => __('common.sidebar.pages', ['default' => 'Páginas']),
                'href' => '/'.$adminDir.'/pages',
                'icon' => 'book-open-01',
                'items' => [],
                'groups' => [],
            ];
        }

        if (empty($pluginMenus) && class_exists(PluginManager::class)) {
            try {
                $pluginMenus = app(PluginManager::class)->getMenuItems();
            } catch (\Throwable) {
                $pluginMenus = [];
            }
        }

        $normalizedPluginMenus = [];
        foreach ($pluginMenus as $menu) {
            if (! is_array($menu)) {
                continue;
            }

            $rawTitle = (string) ($menu['title'] ?? $menu['name'] ?? '');
            $transTitle = $this->formatTitle($rawTitle);
            $href = $this->normalizeHref((string) ($menu['href'] ?? $menu['url'] ?? '#'), $adminDir);
            $iconName = (string) ($menu['icon'] ?? 'folder-01');

            $subItems = [];
            $rawSubItems = $menu['items'] ?? $menu['children'] ?? [];
            if (is_array($rawSubItems)) {
                foreach ($rawSubItems as $sub) {
                    if (! is_array($sub)) {
                        continue;
                    }
                    $subRawTitle = (string) ($sub['title'] ?? $sub['name'] ?? '');
                    $subItems[] = [
                        'title' => $this->formatTitle($subRawTitle),
                        'href' => $this->normalizeHref((string) ($sub['href'] ?? $sub['url'] ?? '#'), $adminDir),
                        'icon' => (string) ($sub['icon'] ?? 'link-square-01'),
                    ];
                }
            }

            $groups = [];
            if (! empty($menu['groups']) && is_array($menu['groups'])) {
                foreach ($menu['groups'] as $group) {
                    if (! is_array($group)) {
                        continue;
                    }
                    $groupRawTitle = (string) ($group['title'] ?? $group['name'] ?? '');
                    $gItems = [];
                    if (! empty($group['items']) && is_array($group['items'])) {
                        foreach ($group['items'] as $sub) {
                            if (! is_array($sub)) {
                                continue;
                            }
                            $subRawTitle = (string) ($sub['title'] ?? $sub['name'] ?? '');
                            $gItems[] = [
                                'title' => $this->formatTitle($subRawTitle),
                                'href' => $this->normalizeHref((string) ($sub['href'] ?? $sub['url'] ?? '#'), $adminDir),
                                'icon' => (string) ($sub['icon'] ?? 'link-square-01'),
                            ];
                        }
                    }
                    $groups[] = [
                        'title' => $this->formatTitle($groupRawTitle),
                        'icon' => (string) ($group['icon'] ?? 'folder-01'),
                        'items' => $gItems,
                    ];
                }
            }

            $entry = [
                'title' => $transTitle,
                'href' => $href,
                'icon' => $iconName,
                'items' => $subItems,
                'groups' => $groups,
            ];

            $normalizedPluginMenus[] = $entry;
            $navApps[] = $entry;
        }

        $appearanceItems = [
            ['title' => __('common.sidebar.themes', ['default' => 'Temas']), 'href' => '/'.$adminDir.'/themes', 'icon' => 'paint-board', 'permission' => 'settings.theme'],
            ['title' => __('common.sidebar.widgets', ['default' => 'Widgets']), 'href' => '/'.$adminDir.'/themes/widgets', 'icon' => 'layout-right', 'permission' => 'settings.theme'],
            ['title' => __('common.sidebar.menus', ['default' => 'Menus']), 'href' => '/'.$adminDir.'/menus', 'icon' => 'menu-01', 'permission' => 'menus.view'],
            ['title' => __('common.sidebar.custom_css', ['default' => 'CSS Personalizado']), 'href' => '/'.$adminDir.'/custom-css', 'icon' => 'code', 'permission' => 'settings.custom_code'],
            ['title' => __('common.sidebar.custom_html', ['default' => 'HTML Personalizado']), 'href' => '/'.$adminDir.'/custom-html', 'icon' => 'code', 'permission' => 'settings.custom_code'],
            ['title' => __('common.sidebar.robots_txt', ['default' => 'Robots.txt']), 'href' => '/'.$adminDir.'/robots-txt', 'icon' => 'bot', 'permission' => 'settings.custom_code'],
        ];

        $appearanceItems = array_values(array_filter($appearanceItems, fn (array $item) => $hasPermission($item['permission'])));

        $navSettings = [];
        if (! empty($appearanceItems)) {
            $navSettings[] = [
                'title' => __('common.sidebar.appearance', ['default' => 'Aparência']),
                'href' => '#',
                'icon' => 'paint-board',
                'items' => $appearanceItems,
                'groups' => [],
            ];
        }

        if ($hasPermission('plugins.view')) {
            $navSettings[] = [
                'title' => __('common.sidebar.plugins', ['default' => 'Plugins']),
                'href' => '/'.$adminDir.'/plugins',
                'icon' => 'block-game',
                'items' => [],
                'groups' => [],
            ];
        }

        if ($hasPermission('settings.view')) {
            $navSettings[] = [
                'title' => __('common.sidebar.settings', ['default' => 'Configurações']),
                'href' => '/'.$adminDir.'/settings',
                'icon' => 'settings-01',
                'items' => [],
                'groups' => [],
            ];
        }

        if ($hasPermission('platform.view')) {
            $navSettings[] = [
                'title' => __('common.sidebar.platform_admin', ['default' => 'Admin da Plataforma']),
                'href' => '/'.$adminDir.'/platform',
                'icon' => 'shield-01',
                'items' => [],
                'groups' => [],
            ];
        }

        $allItems = array_merge($navDashboard, $navApps, $navSettings);

        $allItems = array_map(function ($item) {
            if (empty($item['svg']) && ! empty($item['icon'])) {
                $item['svg'] = IconService::render($item['icon'], 16, 2, 'class="size-4 shrink-0 text-muted-foreground group-hover/item:text-primary transition-colors"');
            }

            return $item;
        }, $allItems);

        $visibleItems = array_slice($allItems, 0, $maxVisible);
        $overflowItems = array_slice($allItems, $maxVisible);

        $menuGroups = [
            ['label' => __('common.sidebar.dashboard', ['default' => 'Principal']), 'items' => $navDashboard],
            ['label' => __('common.sidebar.apps', ['default' => 'Apps']), 'items' => $navApps],
            ['label' => __('common.sidebar.settings', ['default' => 'Configurações']), 'items' => $navSettings],
        ];

        return [
            'dashboard' => $navDashboard,
            'apps' => $navApps,
            'settings' => $navSettings,
            'allItems' => $allItems,
            'visibleItems' => $visibleItems,
            'overflowItems' => $overflowItems,
            'menuGroups' => $menuGroups,
            'pluginMenus' => $normalizedPluginMenus,
            'isAdmin' => $isAdmin,
        ];
    }
}
