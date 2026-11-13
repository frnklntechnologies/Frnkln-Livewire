<?php

namespace Frnkln\Themes\View;

use App\Models\Setting;
use App\Services\NotificationService;
use Frnkln\Support\Helpers;
use Frnkln\Themes\Theme;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Admin bar on the public site (WordPress/Botble style): for signed-in staff only, a bar fixed to the top of the
 * window with the animated logo and the Admin Title, shortcuts (theme options, widgets, menus, pages, posts, media),
 * a "New" menu, the "edit this" button of the page on screen and the user menu (photo, account, notifications,
 * sign out). It is core: App\Http\Middleware\InjectAdminBar adds it to every public HTML page, whatever the theme.
 * Links are filtered by the user's permissions, the bar is hidden when none apply and it can be turned off in
 * Settings → General.
 */
class AdminBar
{
    /**
     * Setting that turns the bar on or off for the whole site (Settings → General). Default: on.
     */
    public const SETTING = 'general.show_admin_bar';

    /**
     * Height of the bar in pixels (48px on small screens), exposed to themes as
     * `--frnkln-admin-bar-height` so their fixed headers can sit below it.
     */
    public const HEIGHT = 44;

    /**
     * Theme region holding the "edit this" link of the current page: {url, label, permission}.
     */
    public const EDIT_REGION = 'admin_bar.edit';

    /**
     * Theme region a view can set to true to hide the bar (e.g. full-screen landing pages).
     */
    public const HIDE_REGION = 'admin_bar.hidden';

    public function __construct(protected Theme $theme) {}

    public function render(): HtmlString
    {
        $links = $this->links();

        if ($links === []) {
            return new HtmlString('');
        }

        $user = $this->user();
        $userName = trim((string) ($user?->name ?? ''));

        return new HtmlString(view('theme-core::admin-bar', [
            'brand' => array_shift($links),
            // Same name as the dashboard (Settings → General → Admin Title).
            'brandName' => Helpers::adminTitle(),
            'edit' => collect($links)->firstWhere('key', 'edit'),
            'links' => array_values(array_filter($links, fn (array $link): bool => $link['key'] !== 'edit')),
            'newItems' => $this->newItems(),
            'themeName' => $this->theme->name(),
            'user' => [
                'name' => $userName,
                'email' => (string) ($user?->email ?? ''),
                'avatar' => $this->avatar($user),
                'initials' => $this->initials($userName),
                'menu' => $this->userMenu(),
                'unread' => $this->unreadNotifications(),
                'logout' => Route::has('logout') ? route('logout') : null,
            ],
            'appearance' => $this->appearance(),
            'stylesheet' => asset('vendor/frnkln/css/admin-bar.css').'?v='.$this->version('css/admin-bar.css'),
            'script' => asset('vendor/frnkln/js/admin-bar.js').'?v='.$this->version('js/admin-bar.js'),
        ])->render());
    }

    /**
     * Whether the bar is enabled in Settings → General.
     */
    public static function isEnabled(): bool
    {
        return filter_var(Setting::getValue(self::SETTING, true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Links the signed-in user can use (empty for visitors and users without any management permission).
     * The first one is the dashboard (brand); "edit" is the edit link of the page on screen.
     *
     * @return array<int, array{key: string, label: string, url: string, icon: string}>
     */
    public function links(): array
    {
        $user = $this->user();

        if (! $user || ! self::isEnabled() || $this->theme->get(self::HIDE_REGION) || request()->expectsJson() || request()->routeIs('pages.builder.block_preview')) {
            return [];
        }

        $links = [];

        $edit = $this->theme->get(self::EDIT_REGION);
        if (is_array($edit) && isset($edit['url'], $edit['label']) && $this->can((string) ($edit['permission'] ?? 'pages.edit'))) {
            $links[] = ['key' => 'edit', 'label' => (string) $edit['label'], 'url' => (string) $edit['url'], 'icon' => 'pencil-edit-02'];
        }

        $shortcuts = [
            ['theme', 'settings.theme', ['settings.general'], 'themes.admin_bar.theme_options', 'paint-board'],
            ['widgets', 'themes.widgets.index', ['settings.theme', 'themes.manage'], 'themes.admin_bar.widgets', 'layout-right'],
            ['menus', 'menus.index', ['menus.view'], 'themes.admin_bar.menus', 'menu-01'],
            ['pages', 'pages.index', ['pages.view'], 'themes.admin_bar.pages', 'file-01'],
            ['posts', 'blog.posts.index', ['blog.posts.view'], 'themes.admin_bar.posts', 'news'],
            ['media', 'media.index', ['media.view'], 'themes.admin_bar.media', 'image-01'],
        ];

        foreach ($shortcuts as [$key, $route, $abilities, $label, $icon]) {
            if (Route::has($route) && $this->can(...$abilities)) {
                $links[] = ['key' => $key, 'label' => __($label), 'url' => route($route), 'icon' => $icon];
            }
        }

        if ($links === []) {
            return [];
        }

        array_unshift($links, ['key' => 'dashboard', 'label' => __('themes.admin_bar.dashboard'), 'url' => route('dashboard'), 'icon' => 'dashboard-square-01']);

        return $links;
    }

    /**
     * Items of the "New" menu the user can create.
     *
     * @return array<int, array{key: string, label: string, url: string, icon: string}>
     */
    public function newItems(): array
    {
        $items = [
            ['page', 'pages.create', 'pages.create', 'themes.admin_bar.new_page', 'file-01'],
            ['post', 'blog.posts.create', 'blog.posts.create', 'themes.admin_bar.new_post', 'news'],
        ];

        $available = [];
        foreach ($items as [$key, $route, $ability, $label, $icon]) {
            if (Route::has($route) && $this->can($ability)) {
                $available[] = ['key' => $key, 'label' => __($label), 'url' => route($route), 'icon' => $icon];
            }
        }

        return $available;
    }

    /**
     * Links of the user menu (account, notifications, dashboard, settings).
     *
     * @return array<int, array{key: string, label: string, url: string, icon: string}>
     */
    public function userMenu(): array
    {
        $items = [
            ['account', 'profile.edit', null, 'themes.admin_bar.account', 'user'],
            ['notifications', 'notifications.index', null, 'themes.admin_bar.notifications', 'notification-01'],
            ['dashboard', 'dashboard', null, 'themes.admin_bar.dashboard', 'dashboard-square-01'],
            ['settings', 'settings.index', 'settings.general', 'themes.admin_bar.settings', 'settings-01'],
        ];

        $menu = [];
        foreach ($items as [$key, $route, $ability, $label, $icon]) {
            if (Route::has($route) && ($ability === null || $this->can($ability))) {
                $menu[] = ['key' => $key, 'label' => __($label), 'url' => route($route), 'icon' => $icon];
            }
        }

        return $menu;
    }

    protected function can(string ...$abilities): bool
    {
        $user = $this->user();

        return $user !== null && collect($abilities)->contains(fn (string $ability): bool => $user->can($ability));
    }

    protected function avatar(?Authenticatable $user): ?string
    {
        $avatar = $user?->avatar ?? null;

        return is_string($avatar) && preg_match('#^(https?://|/)#i', $avatar) ? $avatar : null;
    }

    protected function unreadNotifications(): int
    {
        $user = $this->user();

        try {
            return $user ? app(NotificationService::class)->getUnreadCount($user) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * The dashboard appearance of the user (light, dark or system), so the bar matches the panel.
     */
    protected function appearance(): string
    {
        $appearance = request()->cookie('appearance');

        return in_array($appearance, ['light', 'dark'], true) ? $appearance : 'system';
    }

    protected function initials(string $name): string
    {
        $parts = preg_split('/\s+/', $name) ?: [];
        $initials = mb_substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '');

        return mb_strtoupper($initials);
    }

    protected function version(string $file): string
    {
        $path = public_path('vendor/frnkln/'.$file);

        return is_file($path) ? (string) filemtime($path) : '1';
    }

    protected function user(): ?Authenticatable
    {
        try {
            return Auth::guard('web')->user();
        } catch (Throwable) {
            return null;
        }
    }
}
