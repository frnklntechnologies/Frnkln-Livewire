<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Models\BlueprintField;

class CheckboxFieldType extends AbstractFieldType
{
    public function getName(): string
    {
        return 'checkbox';
    }

    public function getLabel(): string
    {
        return 'Checkbox';
    }

    public function getCategory(): string
    {
        return 'Choice';
    }

    public function getIcon(): string
    {
        return 'IconCheckbox';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        return ['nullable'];
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return false;
        }

        // Check if serialized as JSON array of selected keys
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }
}
