<?php

namespace Frnkln\Themes\Routing;

/**
 * What a slug resolver found for a public URL: the theme views to try (in order), the data they receive, the
 * view used when the theme provides none of them, and where an editor edits it (shown in the admin bar).
 */
final class PublicContent
{
    /**
     * @param  string|array<int, string>  $views  Theme view names (without the `theme::` namespace).
     * @param  array<string, mixed>  $data
     * @param  array{url: string, label: string, permission: string}|null  $edit
     */
    public function __construct(
        public readonly string|array $views,
        public readonly array $data = [],
        public readonly ?string $fallback = null,
        public readonly ?array $edit = null,
    ) {}
}
