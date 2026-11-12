<?php

namespace Frnkln\Themes\View;

use App\Services\ThemeContextService;
use Illuminate\View\View;

/**
 * Gives every `theme::` view the shared site context it did not receive explicitly: the main and footer
 * menus (`$menuItems`, `$footerMenuItems`), the settings and theme options (`$theme`) and `$siteTitle`.
 * Controllers, plugins and the builder can therefore render any theme view without assembling that data
 * (menus and settings are cached by ThemeContextService, so partials composing it again stay cheap).
 */
class ThemeViewComposer
{
    public function __construct(protected ThemeContextService $contextService) {}

    public function compose(View $view): void
    {
        $data = $view->getData();
        $missing = [];

        if (! array_key_exists('theme', $data)) {
            $missing['theme'] = $this->contextService->getThemeSettingsMap();
        }
        if (! array_key_exists('menuItems', $data)) {
            $missing['menuItems'] = $this->contextService->getMainMenuItems();
        }
        if (! array_key_exists('footerMenuItems', $data)) {
            $missing['footerMenuItems'] = $this->contextService->getFooterMenuItems();
        }
        if (! array_key_exists('siteTitle', $data)) {
            $theme = $missing['theme'] ?? (array) $data['theme'];
            $missing['siteTitle'] = ($theme['site_title'] ?? null) ?: config('app.name');
        }

        if ($missing !== []) {
            $view->with($missing);
        }
    }
}
