<?php

namespace Plugins\Blueprints\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Models\BlueprintSection;
use Plugins\Blueprints\Models\BlueprintValue;
use Plugins\Blueprints\Registries\EntityRegistry;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Registries\LocalBlueprintRegistry;

class BlueprintsManager
{
    /**
     * Request-level memoized collection of active blueprints from the database.
     *
     * @var Collection<int, Blueprint>|null
     */
    protected ?Collection $runtimeActiveBlueprints = null;

    public function __construct(
        protected LocationMatcher $locationMatcher,
        protected EntityRegistry $entityRegistry,
        protected FieldTypeRegistry $fieldTypeRegistry,
        protected ?LocalBlueprintRegistry $localBlueprintRegistry = null,
    ) {
        $this->localBlueprintRegistry = $localBlueprintRegistry ?? (app()->bound(LocalBlueprintRegistry::class) ? app(LocalBlueprintRegistry::class) : null);
    }

    /**
     * Get all active blueprints (from database and code-based definitions) that match the given entity and context.
     *
     * @return Collection<int, Blueprint>
     */
    public function getApplicableBlueprints(string $entityType, ?object $model = null, array $extraContext = []): Collection
    {
        $context = array_merge([
            'entityType' => $entityType,
            'model' => $model,
            'user' => auth()->user(),
        ], $extraContext);

        $enableCaching = filter_var(Setting::getValue('blueprints.enable_caching', false), FILTER_VALIDATE_BOOLEAN);
        $ttl = max(60, (int) Setting::getValue('blueprints.cache_ttl', 3600));

        if ($enableCaching) {
            $dbBlueprints = Cache::remember('blueprints.active_definitions', $ttl, function () {
                return Blueprint::where('status', 'active')
                    ->with(['rules', 'sections.fields.children', 'fields.children'])
                    ->orderBy('order')
                    ->get();
            });
        } else {
            if ($this->runtimeActiveBlueprints === null) {
                $this->runtimeActiveBlueprints = Blueprint::where('status', 'active')
                    ->with(['rules', 'sections.fields.children', 'fields.children'])
                    ->orderBy('order')
                    ->get();
            }
            $dbBlueprints = $this->runtimeActiveBlueprints;
        }

        // Merge with local code-based blueprints
        $localBlueprints = $this->localBlueprintRegistry ? $this->localBlueprintRegistry->all() : collect();

        // Database blueprints override code-based blueprints with the same slug
        $dbSlugs = $dbBlueprints->pluck('slug')->filter()->all();
        $merged = $dbBlueprints->concat(
            $localBlueprints->reject(fn (Blueprint $lb) => in_array($lb->slug, $dbSlugs, true))
        )->sortBy('order')->values();

        return $merged->filter(fn (Blueprint $blueprint) => $this->locationMatcher->matches($blueprint, $context))->values();
    }

    /**
     * Compile Laravel validation rules for all applicable blueprint fields for the given entity/context.
     *
     * @return array<string, array<int, string|object>>
     */
    public function getValidationRules(string $entityType, ?Model $model = null, array $extraContext = []): array
    {
        $blueprints = $this->getApplicableBlueprints($entityType, $model, $extraContext);
        $rules = [];

        foreach ($blueprints as $blueprint) {
            foreach ($blueprint->allFields as $field) {
                $fieldRules = [];

                if ($field->is_required) {
                    $fieldRules[] = 'required';
                } else {
                    $fieldRules[] = 'nullable';
                }

                $fieldType = $this->fieldTypeRegistry->get($field->type);
                if ($fieldType) {
                    $typeRules = $fieldType->getValidationRules($field);
                    $fieldRules = array_unique(array_merge($fieldRules, $typeRules));
                }

                $rules["blueprints.{$field->name}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * Clear cached blueprint definitions.
     */
    public function clearCache(): void
    {
        $this->runtimeActiveBlueprints = null;
        Cache::forget('blueprints.active_definitions');
    }

    /**
     * Get all blueprint field values for a given model as a key-value dictionary.
     *
     * @return array<string, mixed>
     */
    public function getValuesForModel(Model $model): array
    {
        $entry = $this->entityRegistry->findByModel($model);
        $entityAlias = $entry['alias'] ?? class_basename($model);
        $blueprints = $this->getApplicableBlueprints($entityAlias, $model);

        $fieldMap = [];
        foreach ($blueprints as $blueprint) {
            foreach ($blueprint->allFields as $field) {
                $fieldMap[$field->name] = $field;
            }
        }

        $records = BlueprintValue::where('model_type', $model->getMorphClass())
            ->where('model_id', $model->getKey())
            ->with('field')
            ->get();

        $values = [];
        foreach ($records as $record) {
            if ($record->field) {
                $values[$record->field_name] = $record->getParsedValue();
            } elseif (isset($fieldMap[$record->field_name])) {
                $field = $fieldMap[$record->field_name];
                $fieldType = $this->fieldTypeRegistry->get($field->type);
                $values[$record->field_name] = $fieldType->deserialize($record->value, $field);
            } else {
                $values[$record->field_name] = $record->getParsedValue();
            }
        }

        return $values;
    }

    /**
     * Save blueprint values for a model.
     *
     * @param  array<string, mixed>  $values
     */
    public function saveValues(Model $model, array $values): void
    {
        $modelType = $model->getMorphClass();
        $modelId = $model->getKey();

        if (! $modelId) {
            return;
        }

        // Find applicable blueprints to resolve field definitions
        $entry = $this->entityRegistry->findByModel($model);
        $entityAlias = $entry['alias'] ?? class_basename($model);
        $blueprints = $this->getApplicableBlueprints($entityAlias, $model);

        // Map field names to their BlueprintField models
        $fieldMap = [];
        foreach ($blueprints as $blueprint) {
            foreach ($blueprint->allFields as $field) {
                $fieldMap[$field->name] = $field;
            }
        }

        foreach ($values as $fieldName => $rawValue) {
            $field = $fieldMap[$fieldName] ?? BlueprintField::where('name', $fieldName)->first();

            if (! $field) {
                continue;
            }

            $fieldType = $this->fieldTypeRegistry->get($field->type);
            $serialized = $fieldType->serialize($rawValue, $field);

            // Record field_id if saved in database, otherwise null for local blueprints
            $fieldId = ($field->exists && $field->id) ? $field->id : null;

            BlueprintValue::updateOrCreate(
                [
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                    'field_name' => $field->name,
                ],
                [
                    'field_id' => $fieldId,
                    'value' => $serialized,
                ]
            );
        }
    }

    /**
     * Prepare blueprints payload for Blade views.
     */
    public function prepareEntityFormProps(?Model $model, string $entityType): array
    {
        $blueprints = $this->getApplicableBlueprints($entityType, $model);

        $hideEmpty = filter_var(Setting::getValue('blueprints.hide_empty_blueprints', true), FILTER_VALIDATE_BOOLEAN);
        if ($hideEmpty) {
            $blueprints = $blueprints->filter(function (Blueprint $b) {
                if ($b->sections && $b->sections->isNotEmpty()) {
                    return $b->sections->some(fn ($s) => $s->fields && $s->fields->isNotEmpty());
                }

                return $b->fields->isNotEmpty();
            })->values();
        }

        $values = $model ? $this->getValuesForModel($model) : [];

        // If creating (no model), seed defaults
        if (! $model) {
            foreach ($blueprints as $blueprint) {
                foreach ($blueprint->allFields as $field) {
                    if (! isset($values[$field->name]) && $field->default_value !== null) {
                        $fieldType = $this->fieldTypeRegistry->get($field->type);
                        $values[$field->name] = $fieldType->deserialize($field->default_value, $field);
                    }
                }
            }
        }

        $blueprintData = $blueprints->map(fn (Blueprint $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'slug' => $b->slug,
            'description' => $b->description,
            'placement' => $b->placement,
            'order' => $b->order,
            'sections' => ($b->sections && $b->sections->isNotEmpty())
                ? $b->sections->map(fn (BlueprintSection $s) => [
                    'id' => $s->id,
                    'uuid' => $s->uuid,
                    'title' => $s->title,
                    'handle' => $s->handle,
                    'description' => $s->description,
                    'placement' => $s->placement ?? 'main',
                    'order' => $s->order,
                    'fields' => $s->fields->map(fn (BlueprintField $f) => [
                        'id' => $f->id,
                        'name' => $f->name,
                        'label' => $f->label,
                        'type' => $f->type,
                        'instructions' => $f->instructions,
                        'placeholder' => $f->placeholder,
                        'default_value' => $f->default_value,
                        'options' => $f->options ?? [],
                        'is_required' => (bool) $f->is_required,
                        'order' => $f->order,
                        'sub_fields' => $f->children->map(fn (BlueprintField $child) => [
                            'id' => $child->id,
                            'name' => $child->name,
                            'label' => $child->label,
                            'type' => $child->type,
                            'instructions' => $child->instructions,
                            'placeholder' => $child->placeholder,
                            'default_value' => $child->default_value,
                            'options' => $child->options ?? [],
                            'is_required' => (bool) $child->is_required,
                        ])->values()->toArray(),
                    ])->values()->toArray(),
                ])->values()->toArray()
                : [],
            'fields' => $b->fields->map(fn (BlueprintField $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'label' => $f->label,
                'type' => $f->type,
                'instructions' => $f->instructions,
                'placeholder' => $f->placeholder,
                'default_value' => $f->default_value,
                'options' => $f->options ?? [],
                'is_required' => (bool) $f->is_required,
                'order' => $f->order,
                'sub_fields' => $f->children->map(fn (BlueprintField $child) => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'label' => $child->label,
                    'type' => $child->type,
                    'instructions' => $child->instructions,
                    'placeholder' => $child->placeholder,
                    'default_value' => $child->default_value,
                    'options' => $child->options ?? [],
                    'is_required' => (bool) $child->is_required,
                ])->values()->toArray(),
            ])->values()->toArray(),
        ])->values()->toArray();

        return [
            'blueprints' => $blueprintData,
            'blueprintValues' => $values,
        ];
    }
}
