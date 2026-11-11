<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class RangeFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'range';
    }

    public function getLabel(): string
    {
        return 'Range (Slider)';
    }

    public function getCategory(): string
    {
        return 'Number';
    }

    public function getIcon(): string
    {
        return 'IconAdjustmentsHorizontal';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'numeric';

        if (isset($field->options['min']) && is_numeric($field->options['min'])) {
            $rules[] = 'min:'.$field->options['min'];
        }

        if (isset($field->options['max']) && is_numeric($field->options['max'])) {
            $rules[] = 'max:'.$field->options['max'];
        }

        return $rules;
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return $field->default_value !== null ? (float) $field->default_value : (float) ($field->options['min'] ?? 0);
        }

        return is_numeric($raw) ? (str_contains($raw, '.') ? (float) $raw : (int) $raw) : $raw;
    }
}
