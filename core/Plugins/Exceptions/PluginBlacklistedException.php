<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginBlacklistedException extends PluginException
{
    public function __construct(
        string $pluginId,
        string $message = '',
        int $code = 403,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $message = "Plugin [{$pluginId}] is blacklisted.";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }
}
