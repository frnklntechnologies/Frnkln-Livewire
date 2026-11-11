<?php

namespace Frnkln\Support\Traits;

use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Traits\Macroable;

/**
 * Trait HasDynamicRelations
 *
 * Allows Eloquent models to be dynamically extended by plugins and modules
 * (similar to Botble CMS MacroableModels).
 * Supports adding dynamic methods, relationships (HasOne, HasMany, BelongsTo, etc.),
 * and dynamic property/eager loading access.
 */
trait HasDynamicRelations
{
    use Macroable {
        __call as macroCall;
        __callStatic as macroCallStatic;
    }

    /**
     * Handle dynamic method calls into the model.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public function __call($method, $parameters)
    {
        if (static::hasMacro($method)) {
            $macro = static::$macros[$method];

            if ($macro instanceof Closure) {
                $macro = $macro->bindTo($this, static::class);
            }

            return $macro(...$parameters);
        }

        return parent::__call($method, $parameters);
    }

    /**
     * Handle dynamic static method calls into the model.
     *
     * @param  string  $method
     * @param  array  $parameters
     * @return mixed
     */
    public static function __callStatic($method, $parameters)
    {
        if (static::hasMacro($method)) {
            $macro = static::$macros[$method];

            if ($macro instanceof Closure) {
                $macro = Closure::bind($macro, null, static::class);
            }

            return $macro(...$parameters);
        }

        return (new static)->$method(...$parameters);
    }

    /**
     * Get a relationship value from a method or dynamic macro.
     *
     * @param  string  $key
     * @return mixed
     */
    public function getRelationValue($key)
    {
        // If the relation is already loaded, return it
        if ($this->relationLoaded($key)) {
            return $this->relations[$key];
        }

        // If the "relation" method exists as a macro, execute it and get results
        if (static::hasMacro($key)) {
            $relation = $this->$key();

            if ($relation instanceof Relation) {
                return $this->relations[$key] = $relation->getResults();
            }
        }

        return parent::getRelationValue($key);
    }
}
