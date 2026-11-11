<?php

namespace Frnkln\Plugins\Events;

class PluginInstalled
{
    public function __construct(
        public readonly string $pluginId,
        public readonly array $manifest,
    ) {}
}
