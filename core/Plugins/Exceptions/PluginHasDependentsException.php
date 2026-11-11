<?php

namespace Frnkln\Plugins\Exceptions;

use Throwable;

class PluginHasDependentsException extends PluginException
{
    /**
     * @param  list<string>  $dependents
     */
    public function __construct(
        string $pluginId,
        protected array $dependents,
        string $action = 'disabled',
        ?string $names = null,
        string $message = '',
        int $code = 422,
        ?Throwable $previous = null
    ) {
        if ($message === '') {
            $depsList = $names ?? implode(', ', $dependents);
            $message = "Plugin [{$pluginId}] cannot be {$action} because the following enabled plugins depend on it: {$depsList}.";
        }

        parent::__construct($pluginId, $message, $code, $previous);
    }

    /**
     * @return list<string>
     */
    public function getDependents(): array
    {
        return $this->dependents;
    }
}
