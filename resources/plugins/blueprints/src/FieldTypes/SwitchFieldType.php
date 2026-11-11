<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class SwitchFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'switch';
    }

    public function getLabel(): string
    {
        return 'Switch / Toggle';
    }

    public function getCategory(): string
    {
        return 'Choice';
    }

    public function getIcon(): string
    {
        return 'IconToggleRight';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        return ['boolean'];
    }

    public function serialize(mixed $value, BlueprintField $field): ?string
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return filter_var($field->default_value, FILTER_VALIDATE_BOOLEAN);
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }
}
