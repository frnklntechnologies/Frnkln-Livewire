<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class BlogSettingsController extends Controller
{
    use LogsAuditEvents;

    public function edit()
    {
        Gate::authorize('blog.manage');

        // Fetch all settings that start with 'blog.'
        $settings = Setting::group('blog');

        // Helper to get value with default
        $get = fn ($key, $default) => $settings["blog.{$key}"] ?? $default;

        $pages = Page::select('id', 'title')->get();

        return view('blog::settings', [
            'settings' => [
                'blog_page' => $get('blog_page', ''),
                'posts_per_page' => (int) $get('posts_per_page', 10),
                'enable_schema' => filter_var($get('enable_schema', false), FILTER_VALIDATE_BOOLEAN),
                'schema_type' => $get('schema_type', 'NewsArticle'),
            ],
            'pages' => $pages,
        ]);
    }

    public function update(Request $request)
    {
        Gate::authorize('blog.manage');

        $validated = $request->validate([
            'blog_page' => 'nullable|exists:pages,id',
            'posts_per_page' => 'required|numeric|min:5|max:25',
            'enable_schema' => 'boolean',
            'schema_type' => 'required|in:NewsArticle,Article,BlogPosting',
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue("blog.{$key}", is_bool($value) ? ($value ? '1' : '0') : $value);
        }

        Setting::clearRuntimeCache();

        $this->auditLog('blog.settings.updated', $validated, auditableType: Setting::class);

        return back()->with('success', __('blog::blog.flash_blog_settings_updated'));
    }
}
