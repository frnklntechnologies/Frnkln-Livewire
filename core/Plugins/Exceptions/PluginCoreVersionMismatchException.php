<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginCoreVersionMismatchException extends PluginException
{
    public function __construct(
        string $pluginId,
        protected string $requiredVersion,
        string $message = '',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $message = "Plugin [{$pluginId}] requires core version >= {$requiredVersion}.";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }

    public function getRequiredVersion(): string
    {
        return $this->requiredVersion;
    }
}
