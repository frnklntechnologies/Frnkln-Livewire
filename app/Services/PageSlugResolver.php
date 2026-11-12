<?php

namespace App\Services;

use Frnkln\Themes\Routing\PublicContent;
use Frnkln\Themes\Routing\SlugResolver;

/**
 * Resolves published CMS pages for the public catch-all route. A page renders with the theme view of its
 * template (`theme::templates.{template}`) when the theme ships one, else with `theme::page`.
 */
class PageSlugResolver implements SlugResolver
{
    public function __construct(protected PublicContentService $content) {}

    public function resolve(string $slug): ?PublicContent
    {
        $page = $this->content->publishedPage($slug);
        if (! $page) {
            return null;
        }

        $template = $page->template ?: 'default';

        return new PublicContent(
            views: ["templates.{$template}", 'page'],
            data: [
                'page' => $this->content->pagePayload($page),
                'pageModel' => $page,
                'sliders' => $this->content->sliders(),
            ],
            edit: $this->content->pageEditLink($page),
        );
    }
}
