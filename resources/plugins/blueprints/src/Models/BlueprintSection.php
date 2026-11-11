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

class BlueprintSection extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $table = 'blueprint_sections';

    protected $fillable = [
        'blueprint_id',
        'title',
        'handle',
        'description',
        'placement',
        'order',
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

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(Blueprint::class, 'blueprint_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(BlueprintField::class, 'section_id')->whereNull('parent_id')->orderBy('order');
    }

    public function allFields(): HasMany
    {
        return $this->hasMany(BlueprintField::class, 'section_id')->orderBy('order');
    }
}
