<?php

namespace Plugins\Blog\Routing;

use App\Services\PublicContentService;
use Frnkln\Themes\Routing\PublicContent;
use Frnkln\Themes\Routing\SlugResolver;
use Plugins\Blog\Models\Post;

/**
 * Published blog posts on the public catch-all route, rendered with the theme `post` view
 * (or `page` for themes without one).
 */
class PostSlugResolver implements SlugResolver
{
    public function __construct(protected PublicContentService $content) {}

    public function resolve(string $slug): ?PublicContent
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->with(['categories', 'author', 'tags'])
            ->first();

        if (! $post) {
            return null;
        }

        return new PublicContent(
            views: ['post', 'page'],
            data: [
                'post' => $post,
                'page' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'description' => $post->description,
                    'content' => $this->content->richContent($post->content),
                    'template' => 'default',
                    'use_builder' => false,
                    'builder_content' => null,
                    'faq_schema' => null,
                ],
            ],
            edit: [
                'url' => route('blog.posts.edit', $post),
                'label' => __('blog::blog.admin_bar.edit_post'),
                'permission' => 'blog.posts.edit',
            ],
        );
    }
}
