<?php

namespace Plugins\Blueprints\Support;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Services\BlueprintsManager;

class BlueprintFormAdapter
{
    /**
     * Adapt and inject blueprint sections into a FormAbstract instance.
     *
     * @param  array<int, Section>  $sections
     * @return array<int, Section>
     */
    public static function injectSections(array $sections, FormAbstract $form): array
    {
        $model = method_exists($form, 'getModel') ? $form->getModel() : null;
        $entityType = method_exists($form, 'getEntityType') ? $form->getEntityType() : null;

        if (! $entityType && $model) {
            $entityType = class_basename($model);
        }

        if (! $entityType && method_exists($form, 'id')) {
            // e.g. "PostForm" -> "post", "MemberForm" -> "member"
            $entityType = strtolower(preg_replace('/Form$/', '', $form->id()));
        }

        if (! $entityType) {
            return $sections;
        }

        /** @var BlueprintsManager $manager */
        $manager = app(BlueprintsManager::class);
        $blueprints = $manager->getApplicableBlueprints($entityType, $model);

        foreach ($blueprints as $blueprint) {
            $sectionsToProcess = $blueprint->sections;

            // If blueprint has explicit sections, render each section independently
            if ($sectionsToProcess && $sectionsToProcess->isNotEmpty()) {
                foreach ($sectionsToProcess as $bpSection) {
                    if ($bpSection->fields->isEmpty()) {
                        continue;
                    }

                    $sectionName = 'blueprint_'.$blueprint->slug.'_'.$bpSection->id;
                    $section = Section::make($sectionName)
                        ->title($bpSection->title);

                    if ($bpSection->description) {
                        $section->description($bpSection->description);
                    }

                    $placement = $bpSection->placement ?? $blueprint->placement ?? 'main';
                    if (str_starts_with($placement, 'sidebar')) {
                        $section->sidebar();
                    }

                    $formFields = [];
                    foreach ($bpSection->fields as $bpField) {
                        $formField = static::convertField($bpField);
                        if ($formField) {
                            $formFields[] = $formField;
                        }
                    }

                    $section->fields($formFields);

                    if (str_ends_with($placement, 'top')) {
                        array_unshift($sections, $section);
                    } else {
                        $sections[] = $section;
                    }
                }
            } else {
                if ($blueprint->fields->isEmpty()) {
                    continue;
                }

                $sectionName = 'blueprint_'.$blueprint->slug;
                $section = Section::make($sectionName)
                    ->title($blueprint->title);

                if ($blueprint->description) {
                    $section->description($blueprint->description);
                }

                $placement = $blueprint->placement ?? 'main';
                if (str_starts_with($placement, 'sidebar')) {
                    $section->sidebar();
                }

                $formFields = [];
                foreach ($blueprint->fields as $bpField) {
                    $formField = static::convertField($bpField);
                    if ($formField) {
                        $formFields[] = $formField;
                    }
                }

                $section->fields($formFields);

                if (str_ends_with($placement, 'top')) {
                    array_unshift($sections, $section);
                } else {
                    $sections[] = $section;
                }
            }
        }

        return $sections;
    }

    /**
     * Convert a BlueprintField into a Frnkln Form Field.
     */
    public static function convertField(BlueprintField $bpField): ?Field
    {
        // Field name is prefixed or kept clean
        $field = Field::make($bpField->name)
            ->label($bpField->label);

        if ($bpField->instructions) {
            $field->help($bpField->instructions);
        }

        if ($bpField->placeholder) {
            $field->placeholder($bpField->placeholder);
        }

        if ($bpField->default_value !== null) {
            $field->default($bpField->default_value);
        }

        if ($bpField->is_required) {
            $field->required();
        } else {
            $field->rules(['nullable']);
        }

        $fieldType = app(FieldTypeRegistry::class)->get($bpField->type);
        if ($fieldType) {
            $typeRules = $fieldType->getValidationRules($bpField);
            if (! empty($typeRules)) {
                $field->rules($typeRules);
            }
        }

        // Map types
        $type = match ($bpField->type) {
            'textarea' => Field::TYPE_TEXTAREA,
            'number' => Field::TYPE_NUMBER,
            'range' => 'range',
            'radio' => 'radio',
            'color' => 'color',
            'email' => Field::TYPE_EMAIL,
            'url' => 'url',
            'select' => Field::TYPE_SELECT,
            'checkbox' => Field::TYPE_CHECKBOX,
            'switch' => Field::TYPE_TOGGLE,
            'date' => Field::TYPE_DATE,
            'datetime' => Field::TYPE_DATETIME,
            'rich_text' => 'rich_text',
            'media' => 'media',
            default => Field::TYPE_TEXT,
        };

        $field->type($type);

        if (! empty($bpField->options['choices']) && is_array($bpField->options['choices'])) {
            $field->options($bpField->options['choices']);
        } elseif (! empty($bpField->options['options']) && is_array($bpField->options['options'])) {
            $field->options($bpField->options['options']);
        } elseif (! empty($bpField->options) && is_array($bpField->options) && ! isset($bpField->options['min'])) {
            $field->options($bpField->options);
        }

        if (isset($bpField->options['min'])) {
            $field->extra(['min' => $bpField->options['min']]);
        }
        if (isset($bpField->options['max'])) {
            $field->extra(['max' => $bpField->options['max']]);
        }
        if (isset($bpField->options['step'])) {
            $field->extra(['step' => $bpField->options['step']]);
        }

        $width = (string) ($bpField->options['width'] ?? '100');
        $span = match ($width) {
            '25' => 3,
            '33' => 4,
            '50' => 6,
            '66', '67' => 8,
            '75' => 9,
            default => 12,
        };
        $field->span($span);
        $field->extra(['width' => $width]);

        return $field;
    }
}
