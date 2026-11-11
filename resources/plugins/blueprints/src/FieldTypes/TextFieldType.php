<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class TextFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'text';
    }

    public function getLabel(): string
    {
        return 'Text field';
    }

    public function getCategory(): string
    {
        return 'Text & Rich Content';
    }

    public function getIcon(): string
    {
        return 'IconTypography';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';
        $rules[] = 'max:255';

        return $rules;
    }
}
