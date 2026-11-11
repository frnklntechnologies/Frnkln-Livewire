<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginDependencyException extends PluginException
{
    public function __construct(
        string $pluginId,
        protected string $dependencyId,
        string $message = '',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $message = "Plugin [{$pluginId}] requires missing dependency [{$dependencyId}].";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }

    public function getDependencyId(): string
    {
        return $this->dependencyId;
    }
}
