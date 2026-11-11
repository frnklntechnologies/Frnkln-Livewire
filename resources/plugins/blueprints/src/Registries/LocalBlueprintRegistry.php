<?php

namespace Plugins\Blueprints\Registries;

use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Models\BlueprintRule;
use Plugins\Blueprints\Models\BlueprintSection;

class LocalBlueprintRegistry
{
    /** @var array<string, array<string, mixed>> */
    protected array $definitions = [];

    protected bool $discovered = false;

    /**
     * Register a code-based local blueprint definition.
     *
     * @param  array<string, mixed>  $definition
     */
    public function register(array $definition): void
    {
        $slug = $definition['slug'] ?? ($definition['id'] ?? Str::slug($definition['title'] ?? 'blueprint'));
        $this->definitions[$slug] = array_merge([
            'slug' => $slug,
            'status' => 'active',
            'placement' => 'main',
            'order' => 0,
            'rules' => [],
            'fields' => [],
        ], $definition);
    }

    /**
     * Register multiple code-based blueprints.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function registerMany(array $items): void
    {
        foreach ($items as $item) {
            $this->register($item);
        }
    }

    /**
     * Auto-discover blueprints declared in active plugins' config/blueprints.php and via Hooks.
     */
    public function discover(?PluginManager $pluginManager = null): void
    {
        $pluginManager = $pluginManager ?? (app()->bound(PluginManager::class) ? app(PluginManager::class) : null);

        if ($pluginManager) {
            foreach ($pluginManager->enabled() as $plugin) {
                $path = $plugin['path'] ?? null;
                if ($path && is_dir($path)) {
                    $blueprintsConfigFile = $path.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'blueprints.php';
                    if (file_exists($blueprintsConfigFile)) {
                        $declared = require $blueprintsConfigFile;
                        if (is_array($declared)) {
                            // Can be a single blueprint definition or a list of blueprints
                            if (isset($declared['title']) || isset($declared['slug'])) {
                                $this->register($declared);
                            } else {
                                $this->registerMany($declared);
                            }
                        }
                    }
                }
            }
        }

        // Allow plugins to inject local blueprints via Hook
        $hooked = Hook::filter('blueprints.local_definitions', $this->definitions, $this);
        if (is_array($hooked)) {
            foreach ($hooked as $def) {
                if (is_array($def)) {
                    $this->register($def);
                }
            }
        }

        $this->discovered = true;
    }

    /**
     * Get all local blueprint definitions converted to Eloquent Blueprint model instances.
     *
     * @return Collection<string, Blueprint>
     */
    public function all(): Collection
    {
        $this->ensureDiscovered();

        $models = collect();

        foreach ($this->definitions as $slug => $def) {
            $models->put($slug, $this->hydrateBlueprintModel($def));
        }

        return $models;
    }

    /**
     * Hydrate a blueprint model from an array definition without persisting to the database.
     *
     * @param  array<string, mixed>  $def
     */
    public function hydrateBlueprintModel(array $def): Blueprint
    {
        $blueprint = new Blueprint([
            'title' => $def['title'] ?? 'Untitled Blueprint',
            'slug' => $def['slug'] ?? 'untitled',
            'description' => $def['description'] ?? null,
            'status' => $def['status'] ?? 'active',
            'placement' => $def['placement'] ?? 'main',
            'order' => (int) ($def['order'] ?? 0),
        ]);

        // Virtual/deterministic ID based on slug
        $blueprint->id = abs(crc32($def['slug'] ?? 'blueprint'));
        $blueprint->uuid = (string) Str::uuid();

        // Hydrate rules
        $rulesCollection = collect();
        $rawRules = $def['rules'] ?? [];

        foreach ($rawRules as $groupIndex => $group) {
            if (is_array($group)) {
                // If it's a list of rule items
                if (isset($group['subject'])) {
                    // Single item passed directly
                    $rule = new BlueprintRule([
                        'subject' => $group['subject'],
                        'operator' => $group['operator'] ?? '==',
                        'value' => (string) ($group['value'] ?? ''),
                        'rule_group' => 0,
                    ]);
                    $rule->id = $rulesCollection->count() + 1;
                    $rule->blueprint_id = $blueprint->id;
                    $rulesCollection->push($rule);
                } else {
                    foreach ($group as $ruleItem) {
                        if (is_array($ruleItem) && isset($ruleItem['subject'])) {
                            $rule = new BlueprintRule([
                                'subject' => $ruleItem['subject'],
                                'operator' => $ruleItem['operator'] ?? '==',
                                'value' => (string) ($ruleItem['value'] ?? ''),
                                'rule_group' => (int) $groupIndex,
                            ]);
                            $rule->id = $rulesCollection->count() + 1;
                            $rule->blueprint_id = $blueprint->id;
                            $rulesCollection->push($rule);
                        }
                    }
                }
            }
        }

        $blueprint->setRelation('rules', $rulesCollection);

        // Hydrate sections and fields
        $sectionsCollection = collect();
        $fieldsCollection = collect();
        $allFields = collect();

        if (! empty($def['sections']) && is_array($def['sections'])) {
            foreach ($def['sections'] as $sIndex => $secDef) {
                $section = new BlueprintSection([
                    'blueprint_id' => $blueprint->id,
                    'title' => $secDef['title'] ?? 'Section',
                    'handle' => $secDef['handle'] ?? null,
                    'description' => $secDef['description'] ?? null,
                    'placement' => $secDef['placement'] ?? $blueprint->placement ?? 'main',
                    'order' => (int) ($secDef['order'] ?? $sIndex),
                ]);
                $section->id = abs(crc32($blueprint->id.'_sec_'.$sIndex));
                $section->uuid = (string) Str::uuid();

                $secFields = collect();
                $rawSecFields = $secDef['fields'] ?? [];
                foreach ($rawSecFields as $fIndex => $fieldDef) {
                    if (is_array($fieldDef) && ! empty($fieldDef['name'])) {
                        $field = $this->hydrateFieldModel($fieldDef, (int) $fIndex, $blueprint->id, null, $section->id);
                        $secFields->push($field);
                        $fieldsCollection->push($field);
                        $allFields->push($field);
                        if ($field->relationLoaded('children')) {
                            foreach ($field->children as $child) {
                                $allFields->push($child);
                            }
                        }
                    }
                }
                $section->setRelation('fields', $secFields);
                $sectionsCollection->push($section);
            }
        } else {
            // Flat fields: create a default section for backwards compatibility
            $rawFields = $def['fields'] ?? [];
            $defaultSection = new BlueprintSection([
                'blueprint_id' => $blueprint->id,
                'title' => $blueprint->title ?: 'Section',
                'placement' => $blueprint->placement ?? 'main',
                'order' => 0,
            ]);
            $defaultSection->id = abs(crc32($blueprint->id.'_default_sec'));
            $defaultSection->uuid = (string) Str::uuid();

            $secFields = collect();
            foreach ($rawFields as $fieldIndex => $fieldDef) {
                if (is_array($fieldDef) && ! empty($fieldDef['name'])) {
                    $field = $this->hydrateFieldModel($fieldDef, (int) $fieldIndex, $blueprint->id, null, $defaultSection->id);
                    $secFields->push($field);
                    $fieldsCollection->push($field);
                    $allFields->push($field);
                    if ($field->relationLoaded('children')) {
                        foreach ($field->children as $child) {
                            $allFields->push($child);
                        }
                    }
                }
            }
            $defaultSection->setRelation('fields', $secFields);
            $sectionsCollection->push($defaultSection);
        }

        $blueprint->setRelation('sections', $sectionsCollection);
        $blueprint->setRelation('fields', $fieldsCollection);
        $blueprint->setRelation('allFields', $allFields);

        return $blueprint;
    }

    /**
     * @param  array<string, mixed>  $fieldDef
     */
    protected function hydrateFieldModel(array $fieldDef, int $order, int $blueprintId, ?int $parentId = null, ?int $sectionId = null): BlueprintField
    {
        $field = new BlueprintField([
            'blueprint_id' => $blueprintId,
            'section_id' => $sectionId,
            'parent_id' => $parentId,
            'name' => $fieldDef['name'],
            'label' => $fieldDef['label'] ?? Str::title(str_replace('_', ' ', $fieldDef['name'])),
            'type' => $fieldDef['type'] ?? 'text',
            'instructions' => $fieldDef['instructions'] ?? null,
            'placeholder' => $fieldDef['placeholder'] ?? null,
            'default_value' => $fieldDef['default_value'] ?? null,
            'options' => $fieldDef['options'] ?? [],
            'order' => (int) ($fieldDef['order'] ?? $order),
            'is_required' => (bool) ($fieldDef['is_required'] ?? false),
        ]);

        $field->id = abs(crc32($blueprintId.'_'.$fieldDef['name'].'_'.$parentId));
        $field->uuid = (string) Str::uuid();

        // Children (sub_fields)
        $children = collect();
        if (! empty($fieldDef['sub_fields']) && is_array($fieldDef['sub_fields'])) {
            foreach ($fieldDef['sub_fields'] as $cIndex => $childDef) {
                if (is_array($childDef) && ! empty($childDef['name'])) {
                    $child = $this->hydrateFieldModel($childDef, (int) $cIndex, $blueprintId, $field->id);
                    $children->push($child);
                }
            }
        }
        $field->setRelation('children', $children);

        return $field;
    }

    protected function ensureDiscovered(): void
    {
        if (! $this->discovered) {
            $this->discover();
        }
    }
}
