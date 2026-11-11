<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class ColorFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'color';
    }

    public function getLabel(): string
    {
        return 'Color Picker';
    }

    public function getCategory(): string
    {
        return 'Choice';
    }

    public function getIcon(): string
    {
        return 'IconPalette';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';
        $rules[] = 'max:30';

        return $rules;
    }
}
