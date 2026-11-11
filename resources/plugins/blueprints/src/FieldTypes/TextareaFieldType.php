<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class TextareaFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'textarea';
    }

    public function getLabel(): string
    {
        return 'Textarea';
    }

    public function getCategory(): string
    {
        return 'Text & Rich Content';
    }

    public function getIcon(): string
    {
        return 'IconAlignLeft';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';

        return $rules;
    }
}
