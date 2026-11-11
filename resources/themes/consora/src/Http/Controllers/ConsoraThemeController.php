<?php

namespace Themes\Consora\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Setting;
use App\Services\HtmlSanitizerService;
use App\Services\ThemeContextService;
use Frnkln\Facades\Shortcode;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Plugins\Blog\Models\Post;
use Plugins\Slider\Models\Slider;

class ConsoraThemeController extends Controller
{
    public function __construct(
        protected ThemeContextService $themeContextService,
        protected HtmlSanitizerService $htmlSanitizer,
    ) {}

    /**
     * Rich content for the public site: sanitized first, then shortcodes are expanded, so the trusted
     * markup shortcodes generate is not touched while anything an editor typed is.
     */
    protected function richContent(?string $html): string
    {
        $clean = $this->htmlSanitizer->sanitize($html);

        return class_exists(Shortcode::class) ? Shortcode::compile($clean) : $clean;
    }

    /**
     * Display the theme homepage.
     */
    public function index(): mixed
    {
        $homepageId = Setting::getValue('theme.homepage_id');
        $page = null;

        if ($homepageId) {
            $page = Page::query()
                ->where('status', 'published')
                ->find($homepageId);
        }

        if (! $page) {
            $page = Page::query()
                ->where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('slug')->orWhere('slug', '');
                })
                ->first();
        }

        $themeSettings = $this->getThemeSettings();
        $menuItems = $this->themeContextService->getMainMenuItems();
        $footerMenuItems = $this->themeContextService->getFooterMenuItems();
        $posts = $this->getLatestPosts();
        $sliders = $this->getSliders();

        $data = [
            'page' => $page ? [
                'id' => $page->uuid ?: $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'description' => $page->description,
                'content' => $this->richContent($page->content),
                'template' => $page->template,
                'use_builder' => (bool) $page->use_builder,
                'builder_content' => $page->builder_content,
                'faq_schema' => $page->faq_schema,
            ] : null,
            'menuItems' => $menuItems,
            'footerMenuItems' => $footerMenuItems,
            'theme' => $themeSettings,
            'posts' => $posts,
            'blogPosts' => $posts,
            'sliders' => $sliders,
        ];

        $component = ($page && ! in_array($page->title, ['Página Inicial', 'Home', 'Homepage', 'Início'], true)) ? 'page' : 'index';

        return response()->view("website::{$component}", $data);
    }

    /**
     * Display a published page or delegate to blog post by slug.
     */
    public function show(Request $request, string $slug): mixed
    {
        // 1. Try finding a published page
        $page = Page::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if ($page) {
            $data = [
                'page' => [
                    'id' => $page->uuid ?: $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'description' => $page->description,
                    'content' => $this->richContent($page->content),
                    'template' => $page->template,
                    'use_builder' => (bool) $page->use_builder,
                    'builder_content' => $page->builder_content,
                    'faq_schema' => $page->faq_schema,
                ],
                'menuItems' => $this->themeContextService->getMainMenuItems(),
                'footerMenuItems' => $this->themeContextService->getFooterMenuItems(),
                'theme' => $this->getThemeSettings(),
                'sliders' => $this->getSliders(),
            ];

            return response()->view('website::page', $data);
        }

        // 2. Check if Blog Plugin has a post with this slug
        if (class_exists(Post::class)) {
            $post = Post::query()
                ->where('slug', $slug)
                ->where('status', 'published')
                ->with(['categories', 'author', 'tags'])
                ->first();

            if ($post) {
                $postData = [
                    'page' => [
                        'id' => $post->id,
                        'title' => $post->title,
                        'slug' => $post->slug,
                        'description' => $post->description,
                        'content' => $this->richContent($post->content),
                        'template' => 'default',
                        'use_builder' => false,
                        'builder_content' => null,
                        'faq_schema' => null,
                    ],
                    'post' => $post,
                    'menuItems' => $this->themeContextService->getMainMenuItems(),
                    'footerMenuItems' => $this->themeContextService->getFooterMenuItems(),
                    'theme' => $this->getThemeSettings(),
                ];

                if (view()->exists('website::post')) {
                    return response()->view('website::post', $postData);
                }

                return response()->view('website::page', $postData);
            }
        }

        abort(404);
    }

    /**
     * Track post views.
     */
    public function trackView(Request $request, int $id): HttpResponse
    {
        if (class_exists(Post::class)) {
            Post::where('id', $id)->increment('views');
        }

        return response()->noContent();
    }

    /**
     * Retrieve all theme settings.
     *
     * @return array<string, mixed>
     */
    protected function getThemeSettings(): array
    {
        return $this->themeContextService->getThemeSettingsMap();
    }

    /**
     * Retrieve recent blog posts if the blog plugin is installed.
     *
     * @return array<int, mixed>
     */
    protected function getLatestPosts(): array
    {
        if (! class_exists(Post::class)) {
            return [];
        }

        try {
            return Post::query()
                ->where('status', 'published')
                ->with(['categories', 'author'])
                ->latest('published_at')
                ->take(6)
                ->get()
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Retrieve sliders if slider plugin is active.
     *
     * @return array<int, mixed>
     */
    protected function getSliders(): array
    {
        if (! class_exists(Slider::class)) {
            return [];
        }

        try {
            return Slider::query()
                ->where('status', 'published')
                ->with(['items' => fn ($q) => $q->orderBy('order')])
                ->get()
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
