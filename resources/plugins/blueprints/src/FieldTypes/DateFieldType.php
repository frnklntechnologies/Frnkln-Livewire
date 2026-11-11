<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class DateFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'date';
    }

    public function getLabel(): string
    {
        return 'Date';
    }

    public function getCategory(): string
    {
        return 'Date & Time';
    }

    public function getIcon(): string
    {
        return 'IconCalendar';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'date';

        return $rules;
    }
}
