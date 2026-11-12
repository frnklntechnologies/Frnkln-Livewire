<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Setting;
use Frnkln\Facades\Shortcode;
use Plugins\Slider\Models\Slider;
use Throwable;

/**
 * Data the core hands to theme views on the public site: pages as the view payload themes expect,
 * rich content (sanitized, then shortcodes expanded) and the sliders the builder renderer needs.
 */
class PublicContentService
{
    public function __construct(protected HtmlSanitizerService $sanitizer) {}

    /**
     * Rich content for the public site: sanitized first, then shortcodes are expanded, so the trusted
     * markup shortcodes generate is not touched while anything an editor typed is.
     */
    public function richContent(?string $html): string
    {
        $clean = $this->sanitizer->sanitize($html);

        return class_exists(Shortcode::class) ? Shortcode::compile($clean) : $clean;
    }

    /**
     * The `$page` payload theme views receive.
     *
     * @return array<string, mixed>
     */
    public function pagePayload(Page $page): array
    {
        return [
            'id' => $page->uuid ?: $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'description' => $page->description,
            'content' => $this->richContent($page->content),
            'template' => $page->template ?: 'default',
            'use_builder' => (bool) $page->use_builder,
            'builder_content' => $page->builder_content,
            'faq_schema' => $page->faq_schema,
        ];
    }

    /**
     * Admin bar link that edits a page (in the Visual Builder when the page is built with it).
     *
     * @return array{url: string, label: string, permission: string}
     */
    public function pageEditLink(Page $page): array
    {
        $key = $page->uuid ?: $page->id;

        return [
            'url' => $page->use_builder ? route('pages.builder', $key) : route('pages.edit', $key),
            'label' => __('themes.admin_bar.edit_page'),
            'permission' => 'pages.edit',
        ];
    }

    /**
     * The published homepage: the page chosen in Settings → Theme, else the published page without slug.
     */
    public function homepage(): ?Page
    {
        $homepageId = Setting::getValue('theme.homepage_id');

        $page = $homepageId
            ? Page::query()->where('status', 'published')->find($homepageId)
            : null;

        return $page ?? Page::query()
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('slug')->orWhere('slug', ''))
            ->first();
    }

    public function publishedPage(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->where('status', 'published')->first();
    }

    /**
     * Published sliders (with their items) for the `plugin/slider` builder block.
     *
     * @return array<int, mixed>
     */
    public function sliders(): array
    {
        if (! class_exists(Slider::class)) {
            return [];
        }

        try {
            return Slider::query()
                ->where('status', 'published')
                ->with(['items' => fn ($query) => $query->orderBy('order')])
                ->get()
                ->toArray();
        } catch (Throwable) {
            return [];
        }
    }
}
