<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class MediaFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'media';
    }

    public function getLabel(): string
    {
        return 'Media image/file';
    }

    public function getCategory(): string
    {
        return 'Media';
    }

    public function getIcon(): string
    {
        return 'IconPhoto';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        return parent::getValidationRules($field);
    }
}
