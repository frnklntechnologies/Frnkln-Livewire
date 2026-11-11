<?php

namespace Plugins\Blueprints\FieldTypes;

use Plugins\Blueprints\Contracts\FieldTypeInterface;
use Plugins\Blueprints\Models\BlueprintField;

abstract class AbstractFieldType implements FieldTypeInterface
{
    public function getCategory(): string
    {
        return 'Basic';
    }

    public function getIcon(): string
    {
        return 'IconTypography';
    }

    public function getValidationRules(BlueprintField $field): array
    {
        $rules = [];

        if ($field->is_required) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        return $rules;
    }

    public function serialize(mixed $value, BlueprintField $field): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }

    public function deserialize(?string $raw, BlueprintField $field): mixed
    {
        if ($raw === null || $raw === '') {
            return $field->default_value;
        }

        if (str_starts_with($raw, '{') || str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $raw;
    }

    public function getSettingsSchema(): array
    {
        return [];
    }
}
