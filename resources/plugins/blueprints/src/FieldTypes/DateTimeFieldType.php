<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class DateTimeFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'datetime';
    }

    public function getLabel(): string
    {
        return 'Date & Time';
    }

    public function getCategory(): string
    {
        return 'Date & Time';
    }

    public function getIcon(): string
    {
        return 'IconClock';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'date';

        return $rules;
    }
}
