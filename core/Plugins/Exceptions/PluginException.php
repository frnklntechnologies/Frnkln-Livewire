<?php

namespace Frnkln\Plugins\Exceptions;

use RuntimeException;
use Throwable;

class PluginException extends RuntimeException implements PluginExceptionInterface
{
    public function __construct(
        protected string $pluginId,
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $message = "Plugin [{$pluginId}] encountered an error.";
        }

        parent::__construct($message, $code, $previous);
    }

    public function getPluginId(): string
    {
        return $this->pluginId;
    }
}
