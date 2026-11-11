<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginNotFoundException extends PluginException
{
    public function __construct(
        string $pluginId,
        string $message = '',
        int $code = 404,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $message = "Plugin [{$pluginId}] not found.";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }
}
