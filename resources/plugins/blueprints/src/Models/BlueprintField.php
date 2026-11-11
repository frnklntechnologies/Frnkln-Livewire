<?php

namespace Plugins\Blueprints\Models;

use App\Models\Setting;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Plugins\Blueprints\Services\BlueprintsManager;

class BlueprintField extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $table = 'blueprint_fields';

    protected $fillable = [
        'blueprint_id',
        'section_id',
        'parent_id',
        'name',
        'label',
        'type',
        'instructions',
        'placeholder',
        'default_value',
        'options',
        'order',
        'is_required',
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
            'options' => 'array',
            'order' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(Blueprint::class, 'blueprint_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(BlueprintSection::class, 'section_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(BlueprintField::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(BlueprintField::class, 'parent_id')->orderBy('order');
    }

    public function values(): HasMany
    {
        return $this->hasMany(BlueprintValue::class, 'field_id');
    }
}
