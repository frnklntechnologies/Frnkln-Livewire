<?php

namespace Frnkln\Plugins\Contracts;

interface PluginInterface
{
    /**
     * Get plugin unique identifier
     */
    public function getId(): string;

    /**
     * Get plugin display name
     */
    public function getName(): string;

    /**
     * Get plugin version
     */
    public function getVersion(): string;

    /**
     * Get plugin description
     */
    public function getDescription(): string;

    /**
     * Get plugin dependencies
     */
    public function getDependencies(): array;

    /**
     * Boot plugin
     */
    public function boot(): void;

    /**
     * Register plugin services
     */
    public function register(): void;

    /**
     * Install plugin
     */
    public function install(): void;

    /**
     * Uninstall plugin
     */
    public function uninstall(): void;
}
