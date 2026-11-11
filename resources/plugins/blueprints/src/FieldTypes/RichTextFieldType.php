<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class RichTextFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'rich_text';
    }

    public function getLabel(): string
    {
        return 'Muse';
    }

    public function getCategory(): string
    {
        return 'Text & Rich Content';
    }

    public function getIcon(): string
    {
        return 'MuseIcon';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = parent::getValidationRules($field);
        $rules[] = 'string';

        return $rules;
    }
}
