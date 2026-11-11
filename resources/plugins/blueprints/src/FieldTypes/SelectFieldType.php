<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class SelectFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'select';
    }

    public function getLabel(): string
    {
        return 'Select dropdown';
    }

    public function getCategory(): string
    {
        return 'Choice';
    }

    public function getIcon(): string
    {
        return 'IconSelector';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';

        return $rules;
    }
}
