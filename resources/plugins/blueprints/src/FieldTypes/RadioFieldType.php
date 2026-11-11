<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class RadioFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'radio';
    }

    public function getLabel(): string
    {
        return 'Radio';
    }

    public function getCategory(): string
    {
        return 'Choice';
    }

    public function getIcon(): string
    {
        return 'IconCircleDot';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';

        return $rules;
    }
}
