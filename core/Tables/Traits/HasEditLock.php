<?php

namespace Frnkln\Tables\Traits;

trait HasEditLock
{
    protected bool $enableEditLock = true;

    /**
     * Get the resource type key for edit locking.
     */
    public function lockResourceType(): string
    {
        return property_exists($this, 'lockResourceType') && $this->lockResourceType
            ? $this->lockResourceType
            : $this->id();
    }
}
