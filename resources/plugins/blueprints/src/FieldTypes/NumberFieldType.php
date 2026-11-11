<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class NumberFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'number';
    }

    public function getLabel(): string
    {
        return 'Number';
    }

    public function getCategory(): string
    {
        return 'Number';
    }

    public function getIcon(): string
    {
        return 'IconHash';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'numeric';

        return $rules;
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return $field->default_value !== null ? (float) $field->default_value : null;
        }

        return is_numeric($raw) ? (str_contains($raw, '.') ? (float) $raw : (int) $raw) : $raw;
    }
}
