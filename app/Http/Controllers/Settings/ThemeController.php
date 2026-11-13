<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Setting;
use App\Services\SettingsService;
use Frnkln\Plugins\PluginManager;
use Frnkln\Themes\Options\SiteTranslations;
use Frnkln\Themes\Settings\ThemeSettingsForm;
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

        // Site texts (title, description, copyright) are translatable; the theme options are not.
        $siteLocale = $this->siteLocale($request->query('locale'));
        $isTranslating = $siteLocale !== SiteTranslations::defaultLocale();
        $siteTexts = [];
        $siteTextDefaults = [];
        foreach (SiteTranslations::FIELDS as $field) {
            $siteTextDefaults[$field] = $this->settings->get("theme.{$field}");
            $siteTexts[$field] = $isTranslating ? $this->settings->get(SiteTranslations::key($field, $siteLocale)) : $siteTextDefaults[$field];
        }

        return view('dashboard::pages.settings.theme', [
            'settings' => [
                ...$siteTexts,
                'seo_index' => filter_var($this->settings->get('theme.seo_index', true), FILTER_VALIDATE_BOOLEAN),
                'seo_og_image' => $this->settings->get('theme.seo_og_image'),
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
            'siteLocale' => $siteLocale,
            'siteLocales' => SiteTranslations::locales(),
            'defaultSiteLocale' => SiteTranslations::defaultLocale(),
            'isTranslating' => $isTranslating,
            'siteTextDefaults' => $siteTextDefaults,
        ]);
    }

    /**
     * Locale whose site texts are edited (the default locale when absent or unknown).
     */
    protected function siteLocale(mixed $locale): string
    {
        return is_string($locale) && array_key_exists($locale, SiteTranslations::locales()) ? $locale : SiteTranslations::defaultLocale();
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.general');

        $siteLocale = $this->siteLocale($request->input('site_locale'));
        $isTranslating = $siteLocale !== SiteTranslations::defaultLocale();
        $themeForm = ThemeSettingsForm::forActiveTheme();

        $validated = $request->validate([
            'site_title' => 'nullable|string|max:255',
            'site_description' => 'nullable|string|max:1000',
            'seo_index' => 'boolean',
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

        // Site texts of another locale are translations; the default locale keeps them in theme.{field}.
        $siteTexts = [];
        foreach (SiteTranslations::FIELDS as $field) {
            $siteTexts[$field] = $validated[$field] ?? null;
        }

        if ($isTranslating) {
            SiteTranslations::save($siteLocale, $siteTexts);
            $siteTexts = [];
        }

        $fields = [
            ...$siteTexts,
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
