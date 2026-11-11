<?php

namespace App\Support\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function scopeWhereUuid(Builder $query, string $uuid): Builder
    {
        return $query->where('uuid', $uuid);
    }

    /**
     * Scope a query to match either UUID or numeric ID safely.
     * Prevents PostgreSQL 22P02 "invalid input syntax for type uuid" error
     * when a numeric ID or invalid string is passed.
     */
    public function scopeByIdentifier(Builder $query, mixed $identifier): Builder
    {
        return $query->where(function (Builder $q) use ($identifier) {
            if (is_string($identifier) && Str::isUuid($identifier)) {
                $q->where('uuid', $identifier);
            } elseif (is_numeric($identifier)) {
                $q->where('id', (int) $identifier);
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Scope a query to match an array of mixed identifiers (UUIDs or numeric IDs) safely.
     *
     * @param  array<int, mixed>  $identifiers
     */
    public function scopeByIdentifiers(Builder $query, array $identifiers): Builder
    {
        $uuids = array_values(array_filter($identifiers, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($identifiers, 'is_numeric'));

        if (! empty($uuids) && ! empty($numericIds)) {
            return $query->where(function (Builder $q) use ($uuids, $numericIds) {
                $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
            });
        }

        if (! empty($uuids)) {
            return $query->whereIn('uuid', $uuids);
        }

        if (! empty($numericIds)) {
            return $query->whereIn('id', $numericIds);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function findByUuid(string $uuid): ?static
    {
        return static::where('uuid', $uuid)->first();
    }

    public static function findByUuidOrFail(string $uuid): static
    {
        return static::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * Find a model by its UUID or numeric ID.
     */
    public static function findByIdentifier(mixed $identifier): ?static
    {
        return static::byIdentifier($identifier)->first();
    }

    /**
     * Find a model by its UUID or numeric ID or fail.
     */
    public static function findByIdentifierOrFail(mixed $identifier): static
    {
        return static::byIdentifier($identifier)->firstOrFail();
    }

    /**
     * Retrieve the model for a bound value safely.
     * Prevents PostgreSQL 22P02 "invalid input syntax for type uuid" error
     * when a numeric ID or invalid string is passed.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        if ($field === 'uuid') {
            if (is_string($value) && Str::isUuid($value)) {
                return $this->where('uuid', $value)->first();
            }

            return null;
        }

        return parent::resolveRouteBinding($value, $field);
    }
}
