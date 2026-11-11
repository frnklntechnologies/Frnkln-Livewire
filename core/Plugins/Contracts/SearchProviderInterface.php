<?php

namespace Frnkln\Plugins\Contracts;

interface SearchProviderInterface
{
    /**
     * Get the permission required to use this search provider.
     * Return null if no permission is required.
     */
    public function getPermission(): ?string;

    /**
     * Perform the search based on the query string.
     * Should return an array of associative arrays with:
     * [
     *     'type' => string,
     *     'title' => string,
     *     'subtitle' => string,
     *     'url' => string,
     *     'icon' => string,
     * ]
     */
    public function search(string $query): array;
}
