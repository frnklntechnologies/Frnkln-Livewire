<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginInstallException extends PluginException
{
    public function __construct(
        string $pluginId,
        string $message = '',
        int $code = 500,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $prevMsg = $previous ? $previous->getMessage() : 'unknown error';
            $message = "Failed to install plugin [{$pluginId}]: {$prevMsg}";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }
}
