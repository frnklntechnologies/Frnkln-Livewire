<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Http\Controllers\Controller;
use App\Services\ThemeSwitchImpactService;
use Frnkln\Themes\Services\ThemePresetService;
use Frnkln\Themes\ThemeManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ThemesController extends Controller
{
    use LogsAuditEvents;

    public function __construct(
        protected readonly ThemeManager $themeManager,
    ) {}

    public function index(Request $request, ThemePresetService $presets): View
    {
        $this->authorizeThemesAccess();

        $activeThemeId = $this->themeManager->active();
        $themes = collect($this->themeManager->all())->map(function ($theme, $id) use ($activeThemeId): array {
            $path = $this->resolveThemePath($id, $theme);
            $hasScreenshot = $this->themeManager->hasScreenshot($id);

            return [
                'id' => $id,
                'name' => $theme['manifest']['name'] ?? ucfirst($id),
                'version' => $theme['manifest']['version'] ?? '1.0.0',
                'author' => $theme['manifest']['author'] ?? 'Frnkln Technologies',
                'description' => $theme['manifest']['description'] ?? '',
                'active' => $id === $activeThemeId,
                'has_screenshot' => $hasScreenshot,
                'screenshot_url' => route('themes.screenshot', ['id' => $id, 'v' => time()]),
            ];
        })->values();

        $user = Auth::user();

        return view('dashboard::pages.themes.index', [
            'themes' => $themes,
            'activeTheme' => $activeThemeId,
            'presets' => $activeThemeId ? $presets->presets($activeThemeId) : [],
            'canImportPresets' => (bool) $user?->hasRole('Super Admin'),
        ]);
    }

    /**
     * Import demo content of the active theme (a preset of its theme.json). Overwrites pages, menus, posts and
     * theme options with the demo ones, so only Super Admins can run it.
     */
    public function importPreset(string $id, string $preset, ThemePresetService $presets): RedirectResponse
    {
        $this->authorizeThemesManage();
        abort_unless(Auth::user()?->hasRole('Super Admin'), 403);
        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id) || ! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $preset), 404);

        if (! $this->themeManager->has($id)) {
            return back()->with('error', __('themes.flash_not_found'));
        }

        try {
            $imported = $presets->import($id, $preset);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', __('themes.presets.flash_failed'));
        }

        $this->auditLog('theme_preset_imported', ['theme_id' => $id, 'preset' => $imported['id']]);

        return back()->with('success', __('themes.presets.flash_imported', ['name' => $imported['name']]));
    }

    /**
     * What activating the theme would hide: builder pages with theme blocks the theme does not ship.
     */
    public function impact(string $id, ThemeSwitchImpactService $impact): JsonResponse
    {
        $this->authorizeThemesManage();

        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id) || ! $this->themeManager->has($id), 404);

        return response()->json($impact->forTheme($id));
    }

    public function activate(string $id): RedirectResponse
    {
        $this->authorizeThemesManage();

        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id), 404);

        if (! $this->themeManager->has($id)) {
            return back()->with('error', __('themes.flash_not_found'));
        }

        $success = $this->themeManager->activate($id);

        if (! $success) {
            return back()->with('error', $this->themeManager->getLastError() ?: __('themes.flash_activate_failed'));
        }

        // Auto-publish theme assets upon activation
        try {
            $this->themeManager->publishAssets($id);
        } catch (Throwable $e) {
            logger()->warning("Failed to auto-publish assets for theme [{$id}]: ".$e->getMessage());
        }

        // Clear compiled views so new theme templates take effect immediately
        try {
            Artisan::call('view:clear');
        } catch (Throwable) {
            // Ignore in restricted environments
        }

        // Clear route cache if active so the active theme's web.php routes are refreshed
        if (app()->routesAreCached()) {
            try {
                Artisan::call('route:clear');
            } catch (Throwable) {
                // Ignore in restricted environments
            }
        }

        $theme = $this->themeManager->get($id);
        $themeName = $theme['manifest']['name'] ?? $id;

        $this->auditLog('theme_activated', ['theme_id' => $id, 'theme_name' => $themeName]);

        return back()->with('success', __('themes.flash_activated', ['name' => $themeName]));
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->authorizeThemesManage();

        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id), 404);

        if (! $this->themeManager->has($id)) {
            return back()->with('error', __('themes.flash_not_found'));
        }

        if ($id === config('frnkln.themes.default')) {
            return back()->with('error', __('themes.flash_cannot_delete_default'));
        }

        if ($id === $this->themeManager->active()) {
            return back()->with('error', __('themes.flash_cannot_delete_active'));
        }

        $theme = $this->themeManager->get($id);
        $themeName = $theme['manifest']['name'] ?? $id;

        $success = $this->themeManager->delete($id);

        if (! $success) {
            return back()->with('error', $this->themeManager->getLastError() ?: __('themes.flash_delete_failed'));
        }

        $this->auditLog('theme_deleted', oldValues: ['theme_id' => $id, 'theme_name' => $themeName]);

        return back()->with('success', __('themes.flash_deleted', ['name' => $themeName]));
    }

    public function screenshot(string $id): BinaryFileResponse|HttpResponse
    {
        $this->authorizeThemesAccess();

        abort_if(! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id), 404);

        $theme = $this->themeManager->get($id);
        if (! $theme && ! File::isDirectory(resource_path('themes/'.$id))) {
            abort(404);
        }

        $screenshotPath = $this->themeManager->getScreenshotPath($id);
        if ($screenshotPath) {
            $ext = strtolower(pathinfo($screenshotPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            };

            return (new BinaryFileResponse($screenshotPath, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'no-cache, must-revalidate',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'inline',
            ]))->setAutoEtag();
        }

        // SVG placeholder fallback with realistic UI mockup
        $name = htmlspecialchars($theme['manifest']['name'] ?? ucfirst($id), ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars($theme['manifest']['description'] ?? 'Tema customizado Frnkln CMS', ENT_QUOTES, 'UTF-8');

        $isModern = ($id === 'modern');
        $accentColor1 = $isModern ? '#6366f1' : '#3b82f6';
        $accentColor2 = $isModern ? '#ec4899' : '#06b6d4';
        $badgeText = $isModern ? 'DESIGN SYSTEM 2.0' : 'TEMA PADRÃO';

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500" fill="none">
    <defs>
        <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#090d16" />
            <stop offset="50%" stop-color="#0f172a" />
            <stop offset="100%" stop-color="#020617" />
        </linearGradient>
        <linearGradient id="heroGlow" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="{$accentColor1}" stop-opacity="0.35" />
            <stop offset="100%" stop-color="{$accentColor2}" stop-opacity="0.3" />
        </linearGradient>
        <linearGradient id="btnGrad" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="{$accentColor1}" />
            <stop offset="100%" stop-color="{$accentColor2}" />
        </linearGradient>
        <filter id="shadow" x="-10%" y="-10%" width="120%" height="120%">
            <feDropShadow dx="0" dy="8" stdDeviation="16" flood-color="#000000" flood-opacity="0.5"/>
        </filter>
    </defs>

    <!-- Canvas Background -->
    <rect width="800" height="500" fill="url(#bgGrad)" />

    <!-- Ambient Light Bloom -->
    <circle cx="400" cy="180" r="220" fill="url(#heroGlow)" filter="blur(60px)" />

    <!-- Browser Window Header -->
    <rect x="24" y="20" width="752" height="38" rx="8" fill="#1e293b" fill-opacity="0.8" />
    <circle cx="46" cy="39" r="5" fill="#ef4444" />
    <circle cx="62" cy="39" r="5" fill="#f59e0b" />
    <circle cx="78" cy="39" r="5" fill="#10b981" />
    
    <!-- Browser Address Bar -->
    <rect x="110" y="28" width="480" height="22" rx="6" fill="#0f172a" fill-opacity="0.9" />
    <text x="125" y="43" fill="#64748b" font-size="11" font-family="system-ui, -apple-system, sans-serif">https://suaoficina.com.br</text>

    <!-- Navbar Mockup -->
    <rect x="24" y="58" width="752" height="48" fill="#0f172a" fill-opacity="0.6" />
    <circle cx="56" cy="82" r="10" fill="url(#btnGrad)" />
    <rect x="76" y="77" width="90" height="10" rx="3" fill="#f8fafc" />
    <rect x="480" y="78" width="45" height="8" rx="2" fill="#94a3b8" />
    <rect x="545" y="78" width="50" height="8" rx="2" fill="#94a3b8" />
    <rect x="615" y="78" width="55" height="8" rx="2" fill="#94a3b8" />
    <rect x="690" y="72" width="70" height="20" rx="5" fill="url(#btnGrad)" />

    <!-- Hero Content -->
    <!-- Badge -->
    <rect x="270" y="130" width="260" height="24" rx="12" fill="{$accentColor1}" fill-opacity="0.2" stroke="{$accentColor1}" stroke-opacity="0.4" />
    <text x="400" y="146" fill="#f8fafc" font-size="10" font-weight="700" letter-spacing="1.5" font-family="system-ui, -apple-system, sans-serif" text-anchor="middle">{$badgeText}</text>

    <!-- Hero Title -->
    <text x="400" y="195" fill="#f8fafc" font-size="28" font-weight="800" font-family="system-ui, -apple-system, sans-serif" text-anchor="middle">{$name}</text>
    <text x="400" y="222" fill="#94a3b8" font-size="13" font-family="system-ui, -apple-system, sans-serif" text-anchor="middle">{$desc}</text>

    <!-- CTA Buttons -->
    <rect x="300" y="245" width="105" height="32" rx="6" fill="url(#btnGrad)" />
    <text x="352" y="265" fill="#ffffff" font-size="12" font-weight="600" font-family="system-ui, -apple-system, sans-serif" text-anchor="middle">Agendar Serviço</text>
    
    <rect x="420" y="245" width="85" height="32" rx="6" fill="#1e293b" stroke="#334155" />
    <text x="462" y="265" fill="#e2e8f0" font-size="12" font-weight="500" font-family="system-ui, -apple-system, sans-serif" text-anchor="middle">Ver Serviços</text>

    <!-- 3 Cards Row Mockup -->
    <!-- Card 1 -->
    <rect x="60" y="315" width="200" height="145" rx="10" fill="#1e293b" fill-opacity="0.6" stroke="#334155" stroke-opacity="0.5" />
    <circle cx="95" cy="345" r="14" fill="{$accentColor1}" fill-opacity="0.2" />
    <rect x="85" y="375" width="100" height="10" rx="3" fill="#f8fafc" />
    <rect x="85" y="395" width="150" height="6" rx="2" fill="#64748b" />
    <rect x="85" y="408" width="120" height="6" rx="2" fill="#64748b" />
    <rect x="85" y="428" width="70" height="14" rx="4" fill="{$accentColor1}" fill-opacity="0.2" />

    <!-- Card 2 -->
    <rect x="300" y="315" width="200" height="145" rx="10" fill="#1e293b" fill-opacity="0.8" stroke="{$accentColor1}" stroke-opacity="0.5" />
    <circle cx="335" cy="345" r="14" fill="{$accentColor2}" fill-opacity="0.2" />
    <rect x="325" y="375" width="110" height="10" rx="3" fill="#f8fafc" />
    <rect x="325" y="395" width="150" height="6" rx="2" fill="#64748b" />
    <rect x="325" y="408" width="130" height="6" rx="2" fill="#64748b" />
    <rect x="325" y="428" width="70" height="14" rx="4" fill="{$accentColor2}" fill-opacity="0.2" />

    <!-- Card 3 -->
    <rect x="540" y="315" width="200" height="145" rx="10" fill="#1e293b" fill-opacity="0.6" stroke="#334155" stroke-opacity="0.5" />
    <circle cx="575" cy="345" r="14" fill="{$accentColor1}" fill-opacity="0.2" />
    <rect x="565" y="375" width="95" height="10" rx="3" fill="#f8fafc" />
    <rect x="565" y="395" width="150" height="6" rx="2" fill="#64748b" />
    <rect x="565" y="408" width="110" height="6" rx="2" fill="#64748b" />
    <rect x="565" y="428" width="70" height="14" rx="4" fill="{$accentColor1}" fill-opacity="0.2" />
</svg>
SVG;

        return Response::make($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    protected function authorizeThemesAccess(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        if ($user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('themes.view') || $user->can('settings.theme') || $user->can('settings.general')) {
            return;
        }

        abort(403, 'Unauthorized access to themes.');
    }

    protected function authorizeThemesManage(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        if ($user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('themes.manage') || $user->can('settings.theme')) {
            return;
        }

        abort(403, 'Unauthorized to manage themes.');
    }

    protected function resolveThemePath(string $id, ?array $theme = null): string
    {
        $rawPath = $theme['path'] ?? null;
        if ($rawPath) {
            if (str_starts_with($rawPath, base_path()) || preg_match('/^[a-zA-Z]:/', $rawPath)) {
                return $rawPath;
            }

            return base_path($rawPath);
        }

        return resource_path('themes/'.$id);
    }
}
