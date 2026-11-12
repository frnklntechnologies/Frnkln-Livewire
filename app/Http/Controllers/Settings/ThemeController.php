<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Setting;
use App\Services\SettingsService;
use Frnkln\Plugins\PluginManager;
use Frnkln\Themes\Settings\ThemeSettingsForm;
use Frnkln\Themes\View\AdminBar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ThemeController extends Controller
{
    /**
     * Tabs every theme has; the active theme adds its own (see ThemeSettingsForm).
     *
     * @var array<int, string>
     */
    public const CORE_TABS = ['theme-options', 'logo-favicon', 'social-links', 'pages'];

    public function __construct(
        protected SettingsService $settings,
        protected PluginManager $pluginManager
    ) {}

    public function edit(Request $request): View
    {
        Gate::authorize('settings.general');

        $pages = Page::select('id', 'title', 'slug', 'status')
            ->orderBy('title')
            ->get();

        $currentHomepageId = Page::whereNull('slug')->orWhere('slug', '')->value('id') ?? $this->settings->get('theme.homepage_id');

        $themeForm = ThemeSettingsForm::forActiveTheme();
        $themeTabs = $themeForm?->tabs() ?? [];

        $tab = $request->query('tab', 'theme-options');
        $validTabs = [...self::CORE_TABS, ...array_column($themeTabs, 'id')];
        $initialTab = in_array($tab, $validTabs, true) ? $tab : 'theme-options';

        return view('dashboard::pages.settings.theme', [
            'settings' => [
                'site_title' => $this->settings->get('theme.site_title'),
                'site_description' => $this->settings->get('theme.site_description'),
                'copyright' => $this->settings->get('theme.copyright'),
                'seo_index' => filter_var($this->settings->get('theme.seo_index', true), FILTER_VALIDATE_BOOLEAN),
                'seo_og_image' => $this->settings->get('theme.seo_og_image'),
                'show_admin_bar' => filter_var($this->settings->get(AdminBar::SETTING, true), FILTER_VALIDATE_BOOLEAN),
                'date_format' => (string) $this->settings->get('theme.date_format', 'F j, Y'),
                'site_logo' => $this->settings->get('theme.site_logo'),
                'favicon' => $this->settings->get('theme.favicon'),
                'social_links' => json_decode((string) $this->settings->get('theme.social_links', '[]'), true),
                'homepage_id' => $currentHomepageId ? (string) $currentHomepageId : null,
            ],
            'pages' => $pages,
            'isMediaManagerEnabled' => $this->pluginManager->isEnabled('media-manager'),
            'initialTab' => $initialTab,
            'themeTabs' => $themeTabs,
            'themeValues' => $themeForm?->getValues() ?? [],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.general');

        $themeForm = ThemeSettingsForm::forActiveTheme();

        $validated = $request->validate([
            'site_title' => 'nullable|string|max:255',
            'site_description' => 'nullable|string|max:1000',
            'seo_index' => 'boolean',
            'show_admin_bar' => 'boolean',
            'seo_og_image' => 'nullable|string',
            'copyright' => 'nullable|string|max:255',
            'date_format' => 'nullable|string|max:50',
            'site_logo' => 'nullable|string',
            'favicon' => 'nullable|string',
            'social_links' => 'nullable|array',
            'social_links.*.name' => 'required|string',
            'social_links.*.icon' => 'nullable|string',
            'social_links.*.url' => 'required|string|max:1000',
            'homepage_id' => 'nullable|exists:pages,id',
            // Fields of the active theme's own tabs, validated by its settings schema.
            ...($themeForm?->rules() ?? []),
        ]);

        if (! empty($validated['homepage_id'])) {
            $this->assignHomepage($validated['homepage_id']);
        }

        $fields = [
            'site_title' => $validated['site_title'] ?? null,
            'site_description' => $validated['site_description'] ?? null,
            'copyright' => $validated['copyright'] ?? null,
            'show_admin_bar' => (bool) ($validated['show_admin_bar'] ?? true),
            'seo_index' => $validated['seo_index'] ?? true,
            'seo_og_image' => $validated['seo_og_image'] ?? null,
            'date_format' => $validated['date_format'] ?? 'F j, Y',
            'site_logo' => $validated['site_logo'] ?? null,
            'favicon' => $validated['favicon'] ?? null,
            'social_links' => json_encode($validated['social_links'] ?? []),
            'homepage_id' => $validated['homepage_id'] ?? null,
        ];

        foreach ($fields as $key => $value) {
            Setting::updateOrCreate(
                ['key' => "theme.{$key}"],
                ['value' => $value]
            );
        }

        // Only fields declared by the active theme are stored; anything else in the request is ignored.
        $themeForm?->saveValidated($validated);

        Cache::forget('theme_page_null');
        Cache::forget('theme_page_');
        Cache::forget('theme_page_home');
        Cache::forget('theme_settings');
        Cache::forget('theme_settings_map');
        Cache::forget('theme.active');
        Setting::clearRuntimeCache();

        return back()->with('success', __('settings.flash_theme_updated'));
    }

    /**
     * Set a page as homepage with null slug while ensuring previous homepage receives a unique slug.
     */
    protected function assignHomepage(int|string $homepageId): void
    {
        $newHomepage = Page::findOrFail($homepageId);

        $previousHomepages = Page::where(function ($q) {
            $q->whereNull('slug')->orWhere('slug', '');
        })->where('id', '!=', $newHomepage->id)->get();

        foreach ($previousHomepages as $prev) {
            $baseSlug = Str::slug($prev->title) ?: 'page-'.$prev->id;
            $slug = $baseSlug;
            $count = 1;

            while (Page::where('slug', $slug)->where('id', '!=', $prev->id)->exists()) {
                $slug = "{$baseSlug}-{$count}";
                $count++;
            }

            $prev->update(['slug' => $slug]);
        }

        $newHomepage->update(['slug' => null]);
    }
}
