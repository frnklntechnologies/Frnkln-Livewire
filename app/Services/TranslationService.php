<?php

namespace App\Services;

use App\Models\Setting;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

class TranslationService
{
    /** @var array<string, array<string, mixed>> */
    protected array $runtimeCache = [];

    public function __construct(
        protected PluginManager $pluginManager,
    ) {}

    /**
     * Resolve the current locale according to session, settings, or application defaults.
     */
    public function resolveLocale(): string
    {
        if (Session::has('locale')) {
            $locale = (string) Session::get('locale');
            app()->setLocale($locale);

            return $locale;
        }

        try {
            $defaultLocale = Setting::getValue('general.default_locale');
            if ($defaultLocale) {
                app()->setLocale($defaultLocale);

                return $defaultLocale;
            }
        } catch (\Throwable) {
            // DB might not be connected or ready yet
        }

        return app()->getLocale() ?: (string) config('app.locale', 'pt_BR');
    }

    /**
     * Get loaded translations array for the given locale or active locale, including plugin translations.
     *
     * @return array<string, mixed>
     */
    public function getTranslations(?string $locale = null): array
    {
        $locale = $locale ?: $this->resolveLocale();

        if (isset($this->runtimeCache[$locale])) {
            return $this->runtimeCache[$locale];
        }

        return $this->runtimeCache[$locale] = Cache::remember("translations.dashboard.{$locale}", 3600, function () use ($locale) {
            $translations = [];

            $langPath = $this->resolveLangPath(resource_path('lang'), $locale);

            if ($langPath && File::isDirectory($langPath)) {
                foreach (File::files($langPath) as $file) {
                    if ($file->getExtension() === 'php') {
                        $name = $file->getFilenameWithoutExtension();
                        $translations[$name] = require $file->getRealPath();
                    }
                }
            }

            $plugins = $this->pluginManager->enabled();
            foreach ($plugins as $plugin) {
                $pluginId = $plugin['manifest']['id'] ?? null;
                if (! $pluginId) {
                    continue;
                }

                $pluginLangBase = ($plugin['path'] ?? '').'/resources/lang';
                $pluginLangPath = $this->resolveLangPath($pluginLangBase, $locale);

                if ($pluginLangPath && File::isDirectory($pluginLangPath)) {
                    foreach (File::files($pluginLangPath) as $file) {
                        if ($file->getExtension() === 'php') {
                            $name = $file->getFilenameWithoutExtension();
                            $data = require $file->getRealPath();

                            if (is_array($data)) {
                                $translations[$name] = isset($translations[$name]) && is_array($translations[$name])
                                    ? array_replace_recursive($translations[$name], $data)
                                    : $data;

                                if (! isset($translations[$pluginId]) || ! is_array($translations[$pluginId])) {
                                    $translations[$pluginId] = [];
                                }
                                $translations[$pluginId][$name] = isset($translations[$pluginId][$name]) && is_array($translations[$pluginId][$name])
                                    ? array_replace_recursive($translations[$pluginId][$name], $data)
                                    : $data;
                            }
                        }
                    }
                }
            }

            return $translations;
        });
    }

    /**
     * Clear all cached translations from persistent cache and runtime memory.
     */
    public function clearCache(): void
    {
        $this->runtimeCache = [];

        $locales = ['pt_BR', 'pt-BR', 'en', 'es', config('app.locale'), config('app.fallback_locale')];

        foreach (array_unique(array_filter($locales)) as $locale) {
            Cache::forget("translations.dashboard.{$locale}");
        }
    }

    /**
     * Resolve existing directory path for a locale with fallback logic (e.g. pt-BR -> pt_BR -> pt).
     */
    protected function resolveLangPath(string $baseDir, string $locale): ?string
    {
        $path = $baseDir.'/'.$locale;
        if (File::isDirectory($path)) {
            return $path;
        }

        $normalized = str_replace('-', '_', $locale);
        $path = $baseDir.'/'.$normalized;
        if (File::isDirectory($path)) {
            return $path;
        }

        if (str_contains($normalized, '_')) {
            $fallback = explode('_', $normalized)[0];
            $path = $baseDir.'/'.$fallback;
            if (File::isDirectory($path)) {
                return $path;
            }
        }

        return null;
    }
}
