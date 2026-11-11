<?php

namespace Frnkln\Plugins\Contracts;

interface PermissionProviderInterface
{
    /**
     * Get plugin permissions
     */
    public function getPermissions(): array;

    /**
     * Register permissions in the system
     */
    public function registerPermissions(): void;

    /**
     * Get permission namespace (prefix)
     */
    public function getPermissionNamespace(): string;
}
