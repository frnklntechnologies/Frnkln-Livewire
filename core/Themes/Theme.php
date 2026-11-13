<?php

namespace Frnkln\Themes;

use App\Models\Setting;
use App\Services\ThemeContextService;
use Frnkln\Themes\Assets\ThemeAssets;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Settings\ThemeFonts;
use Frnkln\Themes\Widgets\WidgetManager;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Runtime of the active theme on the public site (Amerce/Botble `Theme` facade, Frnkln style).
 *
 * The core owns routing and data; the theme provides views under the `theme::` namespace (with the parent
 * theme as fallback), declares assets, page templates, menu locations and widget areas in its
 * `{Studly}Theme` class, and reads its options with `theme_option()`. Layouts print the collected assets
 * and generated CSS with @themeHead / @themeFooter.
 */
class Theme
{
    public const VIEW_NAMESPACE = 'theme';

    /**
     * Back-compat alias of the `theme::` namespace for views written before it existed.
     */
    public const LEGACY_NAMESPACE = 'website';

    /**
     * Templates every theme supports; a theme adds its own with pageTemplates().
     *
     * @var array<string, string> template => layout
     */
    public const CORE_TEMPLATES = ['default' => 'default', 'full_width' => 'full-width', 'without_layout' => 'without-layout'];

    /**
     * Menu locations every theme renders.
     *
     * @var array<int, string>
     */
    public const CORE_MENU_LOCATIONS = ['main_navigation', 'footer'];

    protected ?AbstractTheme $instance = null;

    protected ?ThemeAssets $assets = null;

    protected bool $booted = false;

    /** @var array<string, mixed> */
    protected array $regions = [];

    /** @var array<int, string> */
    protected array $bodyClasses = [];

    public function __construct(protected ThemeManager $themes) {}

    public function id(): string
    {
        return (string) $this->themes->active();
    }

    /**
     * @return array{id: string, path: string, manifest: array<string, mixed>}|null
     */
    public function entry(?string $themeId = null): ?array
    {
        return $themeId === null ? $this->themes->activeManifest() : $this->themes->get($themeId);
    }

    public function name(): string
    {
        return (string) ($this->entry()['manifest']['name'] ?? $this->id());
    }

    public function version(): string
    {
        return (string) ($this->entry()['manifest']['version'] ?? '1.0.0');
    }

    /**
     * Id of the theme the active one inherits from, when it is installed.
     */
    public function parentId(?string $themeId = null): ?string
    {
        $parent = $this->entry($themeId)['manifest']['inherit'] ?? null;

        return is_string($parent) && $parent !== ($themeId ?? $this->id()) && $this->themes->has($parent) ? $parent : null;
    }

    /**
     * The active theme's declarations object.
     */
    public function instance(): AbstractTheme
    {
        if ($this->instance !== null) {
            return $this->instance;
        }

        $entry = $this->entry() ?? ['id' => 'none', 'path' => (string) config('frnkln.themes.path'), 'manifest' => []];
        $entry['path'] = $this->absolutePath((string) $entry['path']);

        foreach ($this->classCandidates((string) $entry['id']) as $class) {
            if (class_exists($class) && is_subclass_of($class, AbstractTheme::class)) {
                return $this->instance = new $class($entry);
            }
        }

        return $this->instance = new GenericTheme($entry);
    }

    /**
     * Run the theme's boot() once per request.
     */
    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;
        $this->instance()->boot();
    }

    /**
     * View folders of the active theme, then of its parent.
     *
     * @return array<int, string>
     */
    public function viewPaths(): array
    {
        $paths = [];

        foreach (array_filter([$this->id(), $this->parentId()]) as $themeId) {
            $entry = $this->entry($themeId);
            $path = $entry ? $this->absolutePath((string) $entry['path']).'/resources/views' : null;

            if ($path && is_dir($path)) {
                $paths[] = $path;
            }
        }

        return $paths !== [] ? $paths : [$this->absolutePath((string) config('frnkln.themes.path')).'/'.$this->id().'/resources/views'];
    }

    /**
     * (Re)register the `theme::` (and legacy `website::`) view namespace for the active theme.
     */
    public function registerViews(): void
    {
        $paths = $this->viewPaths();

        View::replaceNamespace(self::VIEW_NAMESPACE, $paths);
        View::replaceNamespace(self::LEGACY_NAMESPACE, $paths);

        // Translations of the active theme and its parent, as `{theme-id}::file.key`.
        foreach (array_filter([$this->id(), $this->parentId()]) as $themeId) {
            $entry = $this->entry($themeId);
            $langPath = $entry ? $this->absolutePath((string) $entry['path']).'/resources/lang' : null;

            if ($langPath && is_dir($langPath)) {
                app('translator')->addNamespace($themeId, $langPath);
            }
        }
    }

    /**
     * Forget everything resolved for the previous active theme (theme switch in the same process, tests).
     */
    public function reset(): void
    {
        $this->instance = null;
        $this->assets = null;
        $this->booted = false;
        $this->regions = [];
        $this->bodyClasses = [];

        app(ThemeOptions::class)->flush();
        $this->registerViews();
        View::getFinder()->flush();
    }

    /*
    |--------------------------------------------------------------------------
    | Views
    |--------------------------------------------------------------------------
    */

    public function view(string $name): string
    {
        return self::VIEW_NAMESPACE.'::'.$name;
    }

    public function hasView(string $name): bool
    {
        return View::exists($this->view($name));
    }

    /**
     * The theme's version of a plugin view (`theme::plugins.{plugin}.{view}`), else the plugin's own view.
     */
    public function pluginView(string $plugin, string $view, ?string $fallback = null): string
    {
        $themeView = $this->view("plugins.{$plugin}.{$view}");

        return View::exists($themeView) ? $themeView : ($fallback ?? "{$plugin}::{$view}");
    }

    /**
     * Render the first existing view among the theme view and the fallback (404 when neither exists).
     *
     * @param  string|array<int, string>  $view  Theme view name(s), tried in order.
     * @param  array<string, mixed>  $data
     */
    public function scope(string|array $view, array $data = [], ?string $fallback = null, int $status = 200): Response
    {
        foreach ((array) $view as $candidate) {
            if ($this->hasView($candidate)) {
                return response()->view($this->view($candidate), $data, $status);
            }
        }

        abort_if($fallback === null || ! View::exists($fallback), 404);

        return response()->view($fallback, $data, $status);
    }

    /**
     * Layout view for a page template (`theme::layouts.{layout}`, falling back to `layouts.default`).
     */
    public function layout(?string $template = null): string
    {
        $layout = $this->pageTemplates()[$template ?: 'default']['layout'] ?? 'default';

        foreach ([$layout, 'default'] as $candidate) {
            if ($this->hasView("layouts.{$candidate}")) {
                return $this->view("layouts.{$candidate}");
            }
        }

        return $this->view('layouts.base');
    }

    /*
    |--------------------------------------------------------------------------
    | Regions & body attributes
    |--------------------------------------------------------------------------
    */

    public function set(string $region, mixed $value): static
    {
        $this->regions[$region] = $value;

        return $this;
    }

    public function get(string $region, mixed $default = null): mixed
    {
        return $this->regions[$region] ?? $default;
    }

    public function has(string $region): bool
    {
        return array_key_exists($region, $this->regions);
    }

    /**
     * @param  string|array<int, string>  $classes
     */
    public function addBodyClass(string|array $classes): static
    {
        foreach ((array) $classes as $class) {
            foreach (preg_split('/\s+/', trim($class)) ?: [] as $single) {
                if ($single !== '' && preg_match('/^[A-Za-z0-9_\-:]+$/', $single)) {
                    $this->bodyClasses[] = $single;
                }
            }
        }

        return $this;
    }

    public function bodyClass(string $extra = ''): string
    {
        $this->addBodyClass($extra);

        return implode(' ', array_unique(['theme-'.$this->id(), ...$this->bodyClasses]));
    }

    /*
    |--------------------------------------------------------------------------
    | Options
    |--------------------------------------------------------------------------
    */

    public function option(string $key, mixed $default = null): mixed
    {
        return app(ThemeOptions::class)->get($key, $default);
    }

    /**
     * Everything a theme view reads from `$theme`: the site-wide settings plus the theme options.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return app(ThemeContextService::class)->getThemeSettingsMap();
    }

    /*
    |--------------------------------------------------------------------------
    | Declarations
    |--------------------------------------------------------------------------
    */

    /**
     * Page templates offered in the page editor.
     *
     * @return array<string, array{label: string, layout: string}>
     */
    public function pageTemplates(): array
    {
        $templates = [];
        foreach (self::CORE_TEMPLATES as $key => $layout) {
            $templates[$key] = ['label' => __("pages.templates.{$key}"), 'layout' => $layout];
        }

        foreach ($this->instance()->pageTemplates() as $key => $template) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                continue;
            }

            $templates[$key] = [
                'label' => (string) __((string) ($template['label'] ?? Str::headline($key))),
                'layout' => (string) ($template['layout'] ?? $templates[$key]['layout'] ?? 'default'),
            ];
        }

        return $templates;
    }

    /**
     * Page templates as select options (`[['value' => …, 'label' => …]]`).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function pageTemplateOptions(): array
    {
        $options = [];
        foreach ($this->pageTemplates() as $value => $template) {
            $options[] = ['value' => $value, 'label' => $template['label']];
        }

        return $options;
    }

    /**
     * Theme-only templates (beyond the core default, full_width and without_layout).
     *
     * @return array<string, array{label: string, layout: string}>
     */
    public function extraPageTemplates(): array
    {
        return array_diff_key($this->pageTemplates(), self::CORE_TEMPLATES);
    }

    /**
     * Menu locations the active theme renders.
     *
     * @return array<string, string> location => label
     */
    public function menuLocations(): array
    {
        $locations = [
            'main_navigation' => __('menus.main_navigation'),
            'footer' => __('menus.footer_navigation'),
        ];

        foreach ($this->instance()->menuLocations() as $location => $label) {
            if (is_string($location) && preg_match('/^[a-z][a-z0-9_]*$/', $location)) {
                $locations[$location] = (string) __((string) $label);
            }
        }

        return $locations;
    }

    /**
     * Menu tree of a location (normalized items: title, url, target, children…).
     *
     * @return array<int, array<string, mixed>>
     */
    public function menu(string $location): array
    {
        $context = app(ThemeContextService::class);

        return match ($location) {
            'main_navigation' => $context->getMainMenuItems(),
            'footer' => $context->getFooterMenuItems(),
            default => $context->getMenuTreeByLocation($location),
        };
    }

    /**
     * Widget areas of the active theme.
     *
     * @return array<string, array{name: string, description: string|null}>
     */
    public function sidebars(?string $themeId = null): array
    {
        $instance = $themeId === null || $themeId === $this->id() ? $this->instance() : $this->instanceFor($themeId);
        $sidebars = [];

        foreach ($instance->sidebars() as $id => $sidebar) {
            if (is_string($id) && preg_match('/^[a-z][a-z0-9_\-]*$/', $id)) {
                $sidebars[$id] = [
                    'name' => (string) __((string) ($sidebar['name'] ?? Str::headline($id))),
                    'description' => isset($sidebar['description']) ? (string) __((string) $sidebar['description']) : null,
                ];
            }
        }

        return $sidebars;
    }

    /**
     * Rendered widgets of a widget area (empty when it has none).
     */
    public function sidebar(string $id): HtmlString
    {
        return app(WidgetManager::class)->render($this->id(), $id);
    }

    public function hasWidgets(string $sidebarId): bool
    {
        return app(WidgetManager::class)->has($this->id(), $sidebarId);
    }

    /*
    |--------------------------------------------------------------------------
    | Assets & generated markup
    |--------------------------------------------------------------------------
    */

    public function assets(): ThemeAssets
    {
        if ($this->assets === null) {
            $this->assets = new ThemeAssets('vendor/themes/'.$this->id(), $this->version());
            $this->instance()->assets($this->assets);
        }

        return $this->assets;
    }

    /**
     * Public URL of a file in the active theme's published public folder.
     */
    public function asset(string $path): string
    {
        return asset('vendor/themes/'.$this->id().'/'.ltrim($path, '/'));
    }

    /**
     * Head markup: the head assets, the Google Fonts picked in font options, the `:root` variables (theme.json
     * `tokens`, then the options an editor changed) and the custom CSS of Appearance → Custom CSS.
     */
    public function head(): HtmlString
    {
        $options = app(ThemeOptions::class);
        $parts = [(string) $this->assets()->render(ThemeAssets::HEAD)];

        if ($googleUrl = ThemeFonts::googleUrl($options->changedFonts($this->id()))) {
            $parts[] = '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
            $parts[] = '<link rel="stylesheet" href="'.e($googleUrl).'">';
        }

        $variables = [...$this->tokens(), ...$options->cssVariables($this->id())];
        if ($variables !== []) {
            $declarations = implode(' ', array_map(fn (string $property, string $value): string => "{$property}: {$value};", array_keys($variables), $variables));
            $parts[] = '<style id="theme-options-css">:root { '.$declarations.' }</style>';
        }

        $customCss = $this->customCss();
        if ($customCss !== '') {
            $parts[] = '<style id="theme-custom-css">'.$customCss.'</style>';
        }

        return new HtmlString(implode("\n", array_filter($parts, fn (string $part): bool => trim($part) !== '')));
    }

    /**
     * Footer markup: the footer assets and the custom HTML of Appearance → Custom HTML (sanitized on save,
     * editable only with the settings.custom_code permission). The staff admin bar is not part of it: the core
     * injects it in every public page (App\Http\Middleware\InjectAdminBar), whatever the theme.
     */
    public function footer(): HtmlString
    {
        $parts = [
            (string) $this->assets()->render(ThemeAssets::FOOTER),
            (string) Setting::getValue('custom_html', ''),
        ];

        return new HtmlString(implode("\n", array_filter($parts, fn (string $part): bool => trim($part) !== '')));
    }

    /**
     * Design tokens declared in theme.json (`"tokens": {"--color-brand-primary": "#000"}`), sanitized.
     *
     * @return array<string, string>
     */
    public function tokens(): array
    {
        $tokens = [];

        foreach ((array) ($this->entry()['manifest']['tokens'] ?? []) as $property => $value) {
            if (is_string($property) && preg_match('/^--[a-z0-9-]+$/i', $property) && is_scalar($value)
                && preg_match('/^[a-z0-9 #%.,()\'"\-]+$/i', (string) $value)) {
                $tokens[$property] = (string) $value;
            }
        }

        return $tokens;
    }

    /**
     * Setting key of the custom CSS of one theme (Appearance → Custom CSS, "this theme" editor).
     */
    public static function customCssKey(string $themeId): string
    {
        return ThemeOptions::PREFIX.'.'.$themeId.'.custom_css';
    }

    /**
     * Custom CSS of Appearance → Custom CSS (sanitized on save): the site-wide CSS, then the active theme's own,
     * unable to close the <style> it is printed in.
     */
    public function customCss(): string
    {
        $css = trim((string) Setting::getValue('custom_css', ''))."\n".trim((string) Setting::getValue(self::customCssKey($this->id()), ''));

        return trim((string) preg_replace('#<\s*/?\s*(style|script)[^>]*>|<!--|-->#i', '', $css));
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * Declarations object of an installed (not necessarily active) theme.
     */
    public function instanceFor(string $themeId): AbstractTheme
    {
        $entry = $this->entry($themeId);
        if (! $entry) {
            return new GenericTheme(['id' => $themeId, 'path' => '', 'manifest' => []]);
        }

        $entry['path'] = $this->absolutePath((string) $entry['path']);

        foreach ($this->classCandidates($themeId) as $class) {
            if (class_exists($class) && is_subclass_of($class, AbstractTheme::class)) {
                return new $class($entry);
            }
        }

        return new GenericTheme($entry);
    }

    /**
     * Theme classes to try: theme.json `class`, `{namespace}{Studly}Theme`, then the parent theme's class.
     *
     * @return array<int, string>
     */
    protected function classCandidates(string $themeId, int $depth = 0): array
    {
        $entry = $this->entry($themeId);
        if (! $entry || $depth > 3) {
            return [];
        }

        $studly = Str::studly($themeId);
        $namespace = rtrim((string) ($entry['manifest']['namespace'] ?? "Themes\\{$studly}\\"), '\\');
        $candidates = array_filter([
            $entry['manifest']['class'] ?? null,
            "{$namespace}\\{$studly}Theme",
        ], 'is_string');

        $parent = $this->parentId($themeId);

        return [...$candidates, ...($parent ? $this->classCandidates($parent, $depth + 1) : [])];
    }

    protected function absolutePath(string $path): string
    {
        if ($path === '' || preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path)) {
            return $path;
        }

        return base_path($path);
    }
}
