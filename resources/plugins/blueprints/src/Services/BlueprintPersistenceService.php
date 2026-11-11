<?php

namespace Plugins\Blueprints\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Models\BlueprintRule;
use Plugins\Blueprints\Models\BlueprintSection;

class BlueprintPersistenceService
{
    public function __construct(
        protected BlueprintsManager $blueprintsManager,
    ) {}

    /**
     * Format a Blueprint model into the array shape expected by the editor view.
     *
     * @return array<string, mixed>
     */
    public function formatForEdit(Blueprint $blueprint): array
    {
        $blueprint->load(['rules', 'sections.fields.children', 'fields.children']);

        $groupedRules = [];
        foreach ($blueprint->rules as $rule) {
            $groupedRules[$rule->rule_group][] = [
                'id' => $rule->id,
                'subject' => $rule->subject,
                'operator' => $rule->operator,
                'value' => $rule->value,
            ];
        }

        $sections = $blueprint->sections;
        if ($sections->isEmpty()) {
            $defaultSection = new BlueprintSection([
                'title' => $blueprint->title ?: (__('blueprints::blueprints.section_builder.default_section_title') ?: 'Seção'),
                'placement' => $blueprint->placement ?: 'main',
                'order' => 0,
            ]);
            $defaultSection->uuid = (string) Str::uuid();
            $defaultSection->setRelation('fields', $blueprint->fields);
            $sections = collect([$defaultSection]);
        }

        $formattedSections = $sections->map(fn (BlueprintSection $sec) => [
            'id' => $sec->uuid ?: (string) $sec->id,
            'uuid' => $sec->uuid,
            'title' => $sec->title,
            'placement' => $sec->placement,
            'order' => $sec->order,
            'fields' => $sec->fields->map(fn (BlueprintField $f) => $this->formatField($f, $sec->uuid ?: (string) $sec->id))->values()->toArray(),
        ])->values()->toArray();

        $formattedFields = $blueprint->fields->map(fn (BlueprintField $f) => $this->formatField($f))->values()->toArray();

        return [
            'id' => $blueprint->uuid ?: (string) $blueprint->id,
            'uuid' => $blueprint->uuid,
            'title' => $blueprint->title,
            'slug' => $blueprint->slug,
            'description' => $blueprint->description,
            'status' => $blueprint->status,
            'placement' => $blueprint->placement,
            'order' => $blueprint->order,
            'rules' => empty($groupedRules) ? [[]] : array_values($groupedRules),
            'sections' => $formattedSections,
            'fields' => $formattedFields,
        ];
    }

    /**
     * Create a new Blueprint along with its rules, sections, fields, and sub-fields.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated): Blueprint
    {
        $validated['slug'] = ! empty($validated['slug'])
            ? $this->generateUniqueSlug($validated['slug'])
            : $this->generateUniqueSlug($validated['title']);

        $blueprint = DB::transaction(function () use ($validated): Blueprint {
            $blueprint = Blueprint::create([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'placement' => $validated['placement'] ?? 'main',
                'order' => $validated['order'] ?? 0,
            ]);

            $this->syncRules($blueprint, $validated['rules'] ?? []);
            $this->syncSectionsAndFields($blueprint, $validated);

            return $blueprint;
        });

        $this->blueprintsManager->clearCache();

        return $blueprint;
    }

    /**
     * Update an existing Blueprint and sync its rules, sections, fields, and sub-fields.
     *
     * @param  array<string, mixed>  $validated
     */
    public function update(Blueprint $blueprint, array $validated): Blueprint
    {
        $validated['slug'] = ! empty($validated['slug'])
            ? $this->generateUniqueSlug($validated['slug'], $blueprint->id)
            : ($blueprint->slug ?: $this->generateUniqueSlug($validated['title'], $blueprint->id));

        DB::transaction(function () use ($blueprint, $validated): void {
            $blueprint->update([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'placement' => $validated['placement'] ?? $blueprint->placement ?? 'main',
                'order' => $validated['order'] ?? 0,
            ]);

            $blueprint->rules()->delete();
            $this->syncRules($blueprint, $validated['rules'] ?? []);
            $this->syncSectionsAndFields($blueprint, $validated);
        });

        $this->blueprintsManager->clearCache();

        return $blueprint;
    }

    /**
     * Delete one or more Blueprints and all their related records.
     *
     * @param  iterable<int, Blueprint>  $blueprints
     */
    public function deleteMany(iterable $blueprints): void
    {
        DB::transaction(function () use ($blueprints): void {
            foreach ($blueprints as $blueprint) {
                $blueprint->rules()->delete();
                $blueprint->allFields()->delete();
                $blueprint->sections()->delete();
                $blueprint->delete();
            }
        });

        $this->blueprintsManager->clearCache();
    }

    /**
     * Generate a unique slug for a blueprint.
     */
    public function generateUniqueSlug(string $title, mixed $ignoreId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'blueprint';
        $slug = $baseSlug;
        $counter = 1;

        while (Blueprint::where('slug', $slug)
            ->when($ignoreId, function ($q) use ($ignoreId): void {
                if (is_numeric($ignoreId)) {
                    $q->where('id', '!=', (int) $ignoreId);
                } else {
                    $q->where('uuid', '!=', $ignoreId);
                }
            })
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<int, array<int, array<string, mixed>>>  $rules
     */
    protected function syncRules(Blueprint $blueprint, array $rules): void
    {
        foreach ($rules as $groupIndex => $ruleGroup) {
            foreach ($ruleGroup as $ruleItem) {
                BlueprintRule::create([
                    'blueprint_id' => $blueprint->id,
                    'rule_group' => (int) $groupIndex,
                    'subject' => $ruleItem['subject'],
                    'operator' => $ruleItem['operator'] ?? '==',
                    'value' => (string) ($ruleItem['value'] ?? ''),
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function syncSectionsAndFields(Blueprint $blueprint, array $validated): void
    {
        $sectionsData = ! empty($validated['sections']) ? $validated['sections'] : [];
        if (empty($sectionsData) && ! empty($validated['fields'])) {
            $sectionsData = [
                [
                    'title' => $validated['title'] ?: (__('blueprints::blueprints.section_builder.default_section_title') ?: 'Seção'),
                    'placement' => $validated['placement'] ?? 'main',
                    'order' => 0,
                    'fields' => $validated['fields'],
                ],
            ];
        }

        $keptSectionIds = [];
        $keptFieldIds = [];

        foreach ($sectionsData as $sOrder => $sectionItem) {
            $section = null;
            $rawSUuid = $sectionItem['uuid'] ?? ($sectionItem['id'] ?? null);
            $sUuid = (is_string($rawSUuid) && Str::isUuid($rawSUuid)) ? $rawSUuid : null;
            if ($sUuid) {
                $section = $blueprint->sections()->where('uuid', $sUuid)->first();
            }
            if (! $section && ! empty($sectionItem['id']) && is_numeric($sectionItem['id'])) {
                $section = $blueprint->sections()->where('id', (int) $sectionItem['id'])->first();
            }

            $sectionAttributes = [
                'title' => $sectionItem['title'] ?? (__('blueprints::blueprints.section_builder.default_section_title') ?: 'Seção'),
                'placement' => $sectionItem['placement'] ?? ($validated['placement'] ?? 'main'),
                'order' => $sectionItem['order'] ?? $sOrder,
            ];

            if ($section) {
                $section->update($sectionAttributes);
            } else {
                $section = $blueprint->sections()->create($sectionAttributes);
            }

            $keptSectionIds[] = $section->id;

            if (! empty($sectionItem['fields'])) {
                foreach ($sectionItem['fields'] as $fOrder => $fieldItem) {
                    $fieldName = Str::slug($fieldItem['name'], '_');

                    $field = null;
                    $rawUuid = $fieldItem['uuid'] ?? ($fieldItem['id'] ?? null);
                    $uuid = (is_string($rawUuid) && Str::isUuid($rawUuid)) ? $rawUuid : null;
                    if ($uuid) {
                        $field = $blueprint->allFields()->where('uuid', $uuid)->first();
                    }
                    if (! $field && ! empty($fieldItem['id']) && is_numeric($fieldItem['id'])) {
                        $field = $blueprint->allFields()->where('id', (int) $fieldItem['id'])->first();
                    }
                    if (! $field && ! empty($fieldName)) {
                        $field = $blueprint->allFields()->whereNull('parent_id')->where('name', $fieldName)->first();
                    }

                    $fieldAttributes = [
                        'section_id' => $section->id,
                        'parent_id' => null,
                        'name' => $fieldName,
                        'label' => $fieldItem['label'],
                        'type' => $fieldItem['type'],
                        'instructions' => $fieldItem['instructions'] ?? null,
                        'placeholder' => $fieldItem['placeholder'] ?? null,
                        'default_value' => $fieldItem['default_value'] ?? null,
                        'options' => $fieldItem['options'] ?? null,
                        'order' => $fieldItem['order'] ?? $fOrder,
                        'is_required' => (bool) ($fieldItem['is_required'] ?? false),
                    ];

                    if ($field) {
                        $field->update($fieldAttributes);
                    } else {
                        $field = $blueprint->allFields()->create($fieldAttributes);
                    }

                    $keptFieldIds[] = $field->id;

                    if (! empty($fieldItem['sub_fields']) && is_array($fieldItem['sub_fields'])) {
                        foreach ($fieldItem['sub_fields'] as $subOrder => $subFieldItem) {
                            $rawSubName = ! empty($subFieldItem['name']) ? $subFieldItem['name'] : ($subFieldItem['label'] ?? 'sub_field_'.($subOrder + 1));
                            $subFieldName = Str::slug($rawSubName, '_') ?: 'sub_field_'.($subOrder + 1);

                            $subField = null;
                            $rawSubUuid = $subFieldItem['uuid'] ?? ($subFieldItem['id'] ?? null);
                            $subUuid = (is_string($rawSubUuid) && Str::isUuid($rawSubUuid)) ? $rawSubUuid : null;
                            if ($subUuid) {
                                $subField = $blueprint->allFields()->where('uuid', $subUuid)->first();
                            }
                            if (! $subField && ! empty($subFieldItem['id']) && is_numeric($subFieldItem['id'])) {
                                $subField = $blueprint->allFields()->where('id', (int) $subFieldItem['id'])->first();
                            }
                            if (! $subField && ! empty($subFieldName)) {
                                $subField = $blueprint->allFields()->where('parent_id', $field->id)->where('name', $subFieldName)->first();
                            }

                            $subFieldAttributes = [
                                'section_id' => $section->id,
                                'parent_id' => $field->id,
                                'name' => $subFieldName,
                                'label' => $subFieldItem['label'] ?? ucfirst(str_replace('_', ' ', $subFieldName)),
                                'type' => $subFieldItem['type'] ?? 'text',
                                'instructions' => $subFieldItem['instructions'] ?? null,
                                'placeholder' => $subFieldItem['placeholder'] ?? null,
                                'default_value' => $subFieldItem['default_value'] ?? null,
                                'options' => $subFieldItem['options'] ?? null,
                                'order' => $subFieldItem['order'] ?? $subOrder,
                                'is_required' => (bool) ($subFieldItem['is_required'] ?? false),
                            ];

                            if ($subField) {
                                $subField->update($subFieldAttributes);
                            } else {
                                $subField = $blueprint->allFields()->create($subFieldAttributes);
                            }

                            $keptFieldIds[] = $subField->id;
                        }
                    }
                }
            }
        }

        $blueprint->allFields()->whereNotIn('id', $keptFieldIds)->delete();
        $blueprint->sections()->whereNotIn('id', $keptSectionIds)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatField(BlueprintField $field, ?string $sectionId = null): array
    {
        $formatted = [
            'id' => $field->uuid ?: (string) $field->id,
            'uuid' => $field->uuid,
            'name' => $field->name,
            'label' => $field->label,
            'type' => $field->type,
            'instructions' => $field->instructions,
            'placeholder' => $field->placeholder,
            'default_value' => $field->default_value,
            'options' => $field->options ?? [],
            'order' => $field->order,
            'is_required' => (bool) $field->is_required,
            'sub_fields' => $field->children->map(fn (BlueprintField $child) => [
                'id' => $child->uuid ?: (string) $child->id,
                'uuid' => $child->uuid,
                'name' => $child->name,
                'label' => $child->label,
                'type' => $child->type,
                'instructions' => $child->instructions,
                'placeholder' => $child->placeholder,
                'default_value' => $child->default_value,
                'options' => $child->options ?? [],
                'order' => $child->order,
                'is_required' => (bool) $child->is_required,
            ])->values()->toArray(),
        ];

        if ($sectionId !== null) {
            $formatted['section_id'] = $sectionId;
        }

        return $formatted;
    }
}
