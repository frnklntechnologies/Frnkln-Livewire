<?php

namespace Frnkln\Plugins\Events;

class PluginUninstalled
{
    public function __construct(
        public readonly string $pluginId,
        public readonly array $manifest,
    ) {}
}
