<?php

namespace Plugins\Blueprints\Models;

use App\Models\Setting;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Plugins\Blueprints\Services\BlueprintsManager;

class Blueprint extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $table = 'blueprints';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'status',
        'order',
        'placement',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            if (filter_var(Setting::getValue('blueprints.auto_clear_cache', true), FILTER_VALIDATE_BOOLEAN)) {
                app(BlueprintsManager::class)->clearCache();
            }
        });

        static::deleted(function () {
            if (filter_var(Setting::getValue('blueprints.auto_clear_cache', true), FILTER_VALIDATE_BOOLEAN)) {
                app(BlueprintsManager::class)->clearCache();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(BlueprintSection::class, 'blueprint_id')->orderBy('order');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(BlueprintRule::class, 'blueprint_id')->orderBy('rule_group')->orderBy('id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(BlueprintField::class, 'blueprint_id')->whereNull('parent_id')->orderBy('order');
    }

    public function allFields(): HasMany
    {
        return $this->hasMany(BlueprintField::class, 'blueprint_id')->orderBy('order');
    }

    public function resolveRouteBinding($value, $field = null): ?static
    {
        if ($field === null || $field === 'uuid') {
            return static::byIdentifier($value)->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }
}
