<?php

namespace Frnkln\Plugins\Events;

class PluginDisabled
{
    public function __construct(
        public readonly string $pluginId,
        public readonly array $manifest,
    ) {}
}
