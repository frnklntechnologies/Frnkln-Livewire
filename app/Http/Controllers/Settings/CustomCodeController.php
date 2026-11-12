<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use Frnkln\Themes\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomCodeController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function editCss(): View
    {
        Gate::authorize('settings.custom_code');

        $theme = app(Theme::class);

        return view('dashboard::pages.settings.custom-css', [
            'value' => (string) $this->settings->get('custom_css', ''),
            'themeValue' => (string) $this->settings->get(Theme::customCssKey($theme->id()), ''),
            'themeName' => $theme->name(),
        ]);
    }

    public function updateCss(Request $request): RedirectResponse
    {
        Gate::authorize('settings.custom_code');

        $validated = $request->validate([
            'value' => 'nullable|string|max:200000',
            'theme_value' => 'nullable|string|max:200000',
        ]);

        Setting::setValue('custom_css', $this->sanitizeCss($validated['value'] ?? ''));

        // CSS of the active theme only: stored with the theme and printed only while it is active.
        if ($request->has('theme_value')) {
            Setting::setValue(Theme::customCssKey(app(Theme::class)->id()), $this->sanitizeCss($validated['theme_value'] ?? ''));
        }

        return back()->with('success', __('settings.flash_custom_css_updated'));
    }

    public function editHtml(): View
    {
        Gate::authorize('settings.custom_code');

        return view('dashboard::pages.settings.custom-html', [
            'value' => (string) $this->settings->get('custom_html', ''),
        ]);
    }

    public function updateHtml(Request $request): RedirectResponse
    {
        Gate::authorize('settings.custom_code');

        $validated = $request->validate([
            'value' => 'nullable|string',
        ]);

        $sanitized = $this->sanitizeHtml($validated['value'] ?? '');

        Setting::setValue('custom_html', $sanitized);

        return back()->with('success', __('settings.flash_custom_html_updated'));
    }

    /**
     * Sanitize custom CSS to prevent breakout from <style> blocks and expression execution.
     */
    protected function sanitizeCss(?string $css): string
    {
        if (empty($css)) {
            return '';
        }

        // Prevent style tag breakout
        $css = preg_replace('/<\s*\/?\s*(style|script)[^>]*>/i', '', $css) ?? '';

        // Strip execution vectors
        $css = preg_replace('/javascript\s*:/i', '', $css) ?? '';
        $css = preg_replace('/vbscript\s*:/i', '', $css) ?? '';
        $css = preg_replace('/expression\s*\(/i', 'invalid(', $css) ?? '';
        $css = preg_replace('/-moz-binding\s*:/i', '', $css) ?? '';

        return trim($css);
    }

    /**
     * Sanitize custom HTML to strip dangerous event handlers and object/embed vectors.
     */
    protected function sanitizeHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Strip inline event handlers like onclick, onerror, onload, etc. (including <svg/onload=...>)
        $html = preg_replace('/[\s\/]+on[a-zA-Z0-9_\-]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';

        // Strip javascript:, vbscript:, and data: URIs
        $html = preg_replace('/(href|src|xlink:href|formaction)\s*=\s*("|\')?\s*(javascript|vbscript|data):[^\'">\s]*/i', '$1=""', $html) ?? '';

        // Disallow dangerous object/embed/base/applet tags
        $html = preg_replace('/<\s*\/?\s*(object|embed|applet|base)\b[^>]*>/i', '', $html) ?? '';

        return trim($html);
    }

    public function editRobots(): View
    {
        Gate::authorize('settings.custom_code');

        return view('dashboard::pages.settings.robots-txt', [
            'value' => (string) $this->settings->get('robots_txt', "User-agent: *\nDisallow:"),
        ]);
    }

    public function updateRobots(Request $request): RedirectResponse
    {
        Gate::authorize('settings.custom_code');

        $validated = $request->validate([
            'value' => 'nullable|string',
        ]);

        Setting::setValue('robots_txt', $validated['value'] ?? '');

        return back()->with('success', __('settings.flash_robots_updated'));
    }

    /**
     * Replace robots.txt with the contents of an uploaded .txt file.
     */
    public function uploadRobots(Request $request): RedirectResponse
    {
        Gate::authorize('settings.custom_code');

        $request->validate([
            // 512 KB is the most crawlers (e.g. Google) read from a robots.txt.
            'robots_file' => ['required', 'file', 'mimes:txt', 'extensions:txt', 'max:512'],
        ], [
            'robots_file.mimes' => __('appearance.messages.upload_txt_only'),
            'robots_file.extensions' => __('appearance.messages.upload_txt_only'),
        ]);

        $content = (string) file_get_contents($request->file('robots_file')->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            return back()->withErrors(['robots_file' => __('appearance.messages.upload_invalid_encoding')]);
        }

        $content = trim(str_replace(["\r\n", "\r"], "\n", $content));

        Setting::setValue('robots_txt', $content);

        return back()->with('success', __('settings.flash_robots_updated'));
    }
}
