<?php

namespace Frnkln\Plugins\Events;

class PluginEnabled
{
    public function __construct(
        public readonly string $pluginId,
        public readonly array $manifest,
    ) {}
}
