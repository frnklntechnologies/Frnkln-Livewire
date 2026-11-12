<?php

namespace Frnkln\Themes\View;

use App\Models\Setting;
use Frnkln\Themes\Theme;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Admin bar on the public site (WordPress/Botble style): for signed-in staff only, a bar fixed to the top of the
 * window with the animated Frnkln logo and shortcuts to edit what is on screen (page or post), the theme options,
 * widgets, menus and custom CSS. Printed by @themeFooter; links are filtered by the user's permissions, the bar is
 * hidden when none apply and it can be turned off in Settings → Theme.
 */
class AdminBar
{
    /**
     * Setting that turns the bar on or off for the whole site (Settings → Theme, first tab). Default: on.
     */
    public const SETTING = 'theme.show_admin_bar';

    /**
     * Height of the bar in pixels (46px on small screens, like WordPress), exposed to themes as
     * `--frnkln-admin-bar-height` so their fixed headers can sit below it.
     */
    public const HEIGHT = 32;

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

        $brand = array_shift($links);
        $edit = collect($links)->firstWhere('key', 'edit');
        $userName = trim((string) ($this->user()?->name ?? ''));

        return new HtmlString(view('theme-core::admin-bar', [
            'brand' => $brand,
            'edit' => $edit,
            'links' => array_values(array_filter($links, fn (array $link): bool => $link['key'] !== 'edit')),
            'themeName' => $this->theme->name(),
            'userName' => $userName,
            'userInitials' => $this->initials($userName),
            'appearance' => $this->appearance(),
            'stylesheet' => asset('vendor/frnkln/css/admin-bar.css').'?v='.$this->version(),
        ])->render());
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

    /**
     * Whether the bar is enabled in Settings → Theme.
     */
    public static function isEnabled(): bool
    {
        return filter_var(Setting::getValue(self::SETTING, true), FILTER_VALIDATE_BOOLEAN);
    }

    protected function version(): string
    {
        $path = public_path('vendor/frnkln/css/admin-bar.css');

        return is_file($path) ? (string) filemtime($path) : '1';
    }

    /**
     * Links the signed-in user can use (empty for visitors and users without any management permission).
     *
     * @return array<int, array{key: string, label: string, url: string, icon: string}>
     */
    public function links(): array
    {
        $user = $this->user();

        if (! $user || ! self::isEnabled() || $this->theme->get(self::HIDE_REGION) || request()->expectsJson() || request()->routeIs('pages.builder.block_preview')) {
            return [];
        }

        $can = fn (string ...$abilities): bool => collect($abilities)->contains(fn (string $ability): bool => $user->can($ability));
        $links = [];

        $edit = $this->theme->get(self::EDIT_REGION);
        if (is_array($edit) && isset($edit['url'], $edit['label']) && $can((string) ($edit['permission'] ?? 'pages.edit'))) {
            $links[] = ['key' => 'edit', 'label' => (string) $edit['label'], 'url' => (string) $edit['url'], 'icon' => 'edit'];
        }

        $shortcuts = [
            ['theme', 'settings.theme', ['settings.general'], __('themes.admin_bar.theme_options'), 'paint'],
            ['widgets', 'themes.widgets.index', ['settings.theme', 'themes.manage'], __('themes.admin_bar.widgets'), 'widgets'],
            ['menus', 'menus.index', ['menus.view'], __('themes.admin_bar.menus'), 'menu'],
            ['css', 'settings.custom-css', ['settings.custom_code'], __('themes.admin_bar.custom_css'), 'code'],
        ];

        foreach ($shortcuts as [$key, $route, $abilities, $label, $icon]) {
            if (Route::has($route) && $can(...$abilities)) {
                $links[] = ['key' => $key, 'label' => $label, 'url' => route($route), 'icon' => $icon];
            }
        }

        if ($links === []) {
            return [];
        }

        array_unshift($links, ['key' => 'dashboard', 'label' => __('themes.admin_bar.dashboard'), 'url' => route('dashboard'), 'icon' => 'dashboard']);

        return $links;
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
