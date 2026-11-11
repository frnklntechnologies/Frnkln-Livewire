<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

interface PluginExceptionInterface extends Throwable
{
    public function getPluginId(): string;
}
