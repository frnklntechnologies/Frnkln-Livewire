<?php

namespace Frnkln\Themes\Routing;

/**
 * Ordered list of slug resolvers used by the public catch-all route; the first match wins.
 */
class SlugResolverRegistry
{
    /**
     * @var array<string, array{resolver: SlugResolver|class-string<SlugResolver>, priority: int}>
     */
    protected array $resolvers = [];

    /**
     * @param  SlugResolver|class-string<SlugResolver>  $resolver
     */
    public function register(string $name, SlugResolver|string $resolver, int $priority = 50): void
    {
        $this->resolvers[$name] = ['resolver' => $resolver, 'priority' => $priority];
    }

    public function has(string $name): bool
    {
        return isset($this->resolvers[$name]);
    }

    public function resolve(string $slug): ?PublicContent
    {
        foreach ($this->ordered() as $resolver) {
            $content = $resolver->resolve($slug);
            if ($content !== null) {
                return $content;
            }
        }

        return null;
    }

    /**
     * @return array<int, SlugResolver>
     */
    protected function ordered(): array
    {
        $entries = $this->resolvers;
        uasort($entries, fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return array_values(array_map(
            fn (array $entry): SlugResolver => is_string($entry['resolver']) ? app($entry['resolver']) : $entry['resolver'],
            $entries,
        ));
    }
}
