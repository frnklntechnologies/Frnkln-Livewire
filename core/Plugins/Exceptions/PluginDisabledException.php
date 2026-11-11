<?php

namespace Frnkln\Plugins\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class PluginDisabledException extends NotFoundHttpException implements PluginExceptionInterface
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function __construct(
        protected string $pluginId,
        string $message = '',
        ?Throwable $previous = null,
        int $code = 0,
        array $headers = []
    ) {
        if ($message === '') {
            $message = "ENSURE_PLUGIN_ENABLED_404: plugin [{$pluginId}] is not enabled.";
        }

        parent::__construct($message, $previous, $code, $headers);
    }

    public function getPluginId(): string
    {
        return $this->pluginId;
    }
}
