<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class EmailFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'email';
    }

    public function getLabel(): string
    {
        return 'Email';
    }

    public function getCategory(): string
    {
        return 'Text & Rich Content';
    }

    public function getIcon(): string
    {
        return 'IconMail';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'email';
        $rules[] = 'max:255';

        return $rules;
    }
}
