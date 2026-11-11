<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class UrlFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'url';
    }

    public function getLabel(): string
    {
        return 'URL / Link';
    }

    public function getCategory(): string
    {
        return 'Text & Rich Content';
    }

    public function getIcon(): string
    {
        return 'IconLink';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'url';
        $rules[] = 'max:255';

        return $rules;
    }
}
