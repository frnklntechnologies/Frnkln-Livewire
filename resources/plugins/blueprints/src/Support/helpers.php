<?php

use Illuminate\Database\Eloquent\Model;
use Plugins\Blueprints\Services\BlueprintsManager;

if (! function_exists('blueprint')) {
    /**
     * Helper to retrieve a blueprint field value from an Eloquent model.
     */
    function blueprint(Model $model, string $key, mixed $default = null): mixed
    {
        if (method_exists($model, 'getBlueprint')) {
            return $model->getBlueprint($key, $default);
        }

        $values = app(BlueprintsManager::class)->getValuesForModel($model);

        return $values[$key] ?? $default;
    }
}
