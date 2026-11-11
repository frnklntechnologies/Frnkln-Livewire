<?php

namespace Plugins\Blueprints\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Plugins\Blueprints\Models\BlueprintValue;
use Plugins\Blueprints\Services\BlueprintsManager;

trait HasBlueprints
{
    public function blueprintValues(): MorphMany
    {
        return $this->morphMany(BlueprintValue::class, 'model', 'model_type', 'model_id');
    }

    /**
     * Get a blueprint field value for this model.
     */
    public function getBlueprint(string $name, mixed $default = null): mixed
    {
        if ($this->relationLoaded('blueprintValues')) {
            $record = $this->blueprintValues->firstWhere('field_name', $name);

            return $record ? $record->getParsedValue() : $default;
        }

        $record = $this->blueprintValues()->where('field_name', $name)->first();

        return $record ? $record->getParsedValue() : $default;
    }

    /**
     * Set and save a blueprint field value for this model.
     */
    public function setBlueprint(string $name, mixed $value): void
    {
        app(BlueprintsManager::class)->saveValues($this, [$name => $value]);
    }
}
