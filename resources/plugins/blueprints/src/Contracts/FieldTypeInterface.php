<?php

namespace Plugins\Blueprints\Contracts;

use Plugins\Blueprints\Models\BlueprintField;

interface FieldTypeInterface
{
    /**
     * Unique identifier for this field type (e.g. 'text', 'select', 'media').
     */
    public function getName(): string;

    /**
     * Human-readable label (e.g. 'Text field', 'Dropdown Select').
     */
    public function getLabel(): string;

    /**
     * Category for grouping in UI (e.g. 'Basic', 'Choice', 'Media', 'Advanced').
     */
    public function getCategory(): string;

    /**
     * Icon name for UI representation.
     */
    public function getIcon(): string;

    /**
     * Laravel validation rules for user input when filling this field.
     *
     * @return array<string|object>
     */
    public function getValidationRules(BlueprintField $field): array;

    /**
     * Serialize value from HTTP request to database format.
     */
    public function serialize(mixed $value, BlueprintField $field): ?string;

    /**
     * Deserialize value from database to PHP/JSON representation.
     */
    public function deserialize(?string $raw, BlueprintField $field): mixed;

    /**
     * Schema/options configuration for the field builder editor.
     *
     * @return array<string, mixed>
     */
    public function getSettingsSchema(): array;
}
