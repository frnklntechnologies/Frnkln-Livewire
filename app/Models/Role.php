<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use Auditable, HasFactory, HasUuid;

    protected $fillable = [
        'uuid',
        'name',
        'guard_name',
        'description',
        'is_default',
    ];

    public function getRouteKey(): mixed
    {
        return $this->uuid ?: $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === null || $field === 'uuid') {
            return $this->byIdentifier($value)->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
