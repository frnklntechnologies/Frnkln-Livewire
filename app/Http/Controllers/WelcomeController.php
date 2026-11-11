<?php

namespace App\Http\Controllers;

use Frnkln\Themes\ThemeManager;
use Illuminate\Http\Request;
use Themes\Consora\Http\Controllers\ConsoraThemeController;

/**
 * WelcomeController serves as a lightweight bridge/dispatcher to the active theme.
 * All core frontend rendering logic lives directly inside the active theme's controller.
 */
class WelcomeController extends Controller
{
    /**
     * Dispatch the index (home) action to the active theme's controller.
     */
    public function index(): mixed
    {
        return $this->resolveThemeController()->index();
    }

    /**
     * Dispatch the public slug catch-all (page/post) action to the active theme's controller.
     */
    public function show(Request $request, string $slug): mixed
    {
        return $this->resolveThemeController()->show($request, $slug);
    }

    /**
     * Track post views.
     */
    public function trackView(Request $request, int $id): mixed
    {
        return $this->resolveThemeController()->trackView($request, $id);
    }

    /**
     * Resolve the active theme's frontend controller, falling back to ConsoraThemeController.
     */
    protected function resolveThemeController(): object
    {
        $themeManager = app(ThemeManager::class);
        $theme = $themeManager->activeManifest();
        $themeId = $theme['id'] ?? 'consora';
        $studlyId = str_replace(['-', '_'], '', ucwords($themeId, '-_'));

        $customController = "Themes\\{$studlyId}\\Http\\Controllers\\{$studlyId}ThemeController";
        if (class_exists($customController)) {
            return app($customController);
        }

        return app(ConsoraThemeController::class);
    }
}
