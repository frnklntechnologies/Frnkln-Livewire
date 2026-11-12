<?php

namespace Frnkln\Themes\Routing;

/**
 * Turns a public slug (`/{slug}`) into content rendered by the active theme. The core resolves pages;
 * plugins register their own resolvers (blog posts, products…) in SlugResolverRegistry.
 */
interface SlugResolver
{
    public function resolve(string $slug): ?PublicContent;
}
