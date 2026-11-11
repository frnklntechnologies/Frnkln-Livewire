<?php

namespace Frnkln\Forms;

use App\Models\Setting;
use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\Sections\Section;
use Illuminate\Http\Request;

/**
 * Settings form declared by a schema array ({title, description, sections: [{name, title, description,
 * icon, fields: [{name, label, type, default, placeholder, help, span, options, rules, …}]}]}) and stored
 * in the Setting table. Plugins (`{plugin}.{field}`) and themes (`theme.{field}`) share this engine;
 * subclasses decide the storage key and the default validation rules per field type.
 */
abstract class SchemaSettingsForm extends FormAbstract
{
    /**
     * @param  array<string, mixed>  $schemaData
     */
    public function __construct(protected array $schemaData = [])
    {
        $this->fillFromSettings();
    }

    /**
     * Setting key that stores the given field.
     */
    abstract protected function settingKey(string $fieldName): string;

    /**
     * Validation rules for a field that declares no `rules` of its own.
     *
     * @param  array<string, mixed>  $rawField
     * @return array<int, mixed>
     */
    protected function defaultRules(string $type, array $rawField): array
    {
        return match ($type) {
            Field::TYPE_TOGGLE, Field::TYPE_CHECKBOX => ['nullable', 'boolean'],
            Field::TYPE_NUMBER => ['nullable', 'numeric'],
            Field::TYPE_EMAIL => ['nullable', 'email'],
            default => ['nullable'],
        };
    }

    public function getSchemaTitle(): string
    {
        return __($this->schemaData['title'] ?? '');
    }

    public function getSchemaDescription(): ?string
    {
        $description = $this->schemaData['description'] ?? null;

        return $description ? __($description) : null;
    }

    /**
     * Raw schema sections (a flat `fields` list is wrapped in one "general" section).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function rawSections(): array
    {
        $rawSections = $this->schemaData['sections'] ?? [];

        if (empty($rawSections) && ! empty($this->schemaData['fields'])) {
            $rawSections = [[
                'name' => 'general',
                'title' => $this->schemaData['title'] ?? 'General',
                'description' => $this->schemaData['description'] ?? null,
                'fields' => $this->schemaData['fields'],
            ]];
        }

        return array_values(array_filter($rawSections, 'is_array'));
    }

    /**
     * Declare sections and fields dynamically from the schema definition.
     */
    public function sections(): array
    {
        $sections = [];

        foreach ($this->rawSections() as $rawSection) {
            $section = Section::make($rawSection['name'] ?? 'section_'.count($sections));

            if (! empty($rawSection['title'])) {
                $section->title(__($rawSection['title']));
            }
            if (! empty($rawSection['description'])) {
                $section->description(__($rawSection['description']));
            }
            if (! empty($rawSection['icon'])) {
                $section->icon((string) $rawSection['icon']);
            }
            if (! empty($rawSection['sidebar'])) {
                $section->sidebar();
            }
            if (! empty($rawSection['collapsible']) || ! empty($rawSection['collapsed'])) {
                $section->collapsible(true, (bool) ($rawSection['collapsed'] ?? false));
            }

            $fields = [];
            foreach ($rawSection['fields'] ?? [] as $rawField) {
                if (is_array($rawField) && ($rawField['name'] ?? '') !== '') {
                    $fields[] = $this->makeField($rawField);
                }
            }

            $section->fields($fields);
            $sections[] = $section;
        }

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $rawField
     */
    protected function makeField(array $rawField): Field
    {
        $fieldName = (string) $rawField['name'];
        $type = (string) ($rawField['type'] ?? Field::TYPE_TEXT);
        $label = $rawField['label'] ?? ucfirst(str_replace('_', ' ', $fieldName));

        $field = Field::make($fieldName)->label(__($label))->type($type);

        if (! empty($rawField['required'])) {
            $field->required();
        }
        if (array_key_exists('default', $rawField)) {
            $default = $rawField['default'];
            $field->default(is_string($default) && str_contains($default, '::') ? __($default) : $default);
        }
        if (! empty($rawField['placeholder'])) {
            $field->placeholder(__($rawField['placeholder']));
        }
        if (! empty($rawField['help'])) {
            $field->help(__($rawField['help']));
        }
        if (! empty($rawField['span'])) {
            $field->span((int) $rawField['span']);
        }
        if (! empty($rawField['options']) && is_array($rawField['options'])) {
            $field->options(array_map(function ($option) {
                if (is_array($option) && isset($option['label'])) {
                    $option['label'] = __($option['label']);
                }

                return $option;
            }, $rawField['options']));
        }
        $field->rules(! empty($rawField['rules']) ? (array) $rawField['rules'] : $this->defaultRules($type, $rawField));
        if (! empty($rawField['disabled'])) {
            $field->disabled();
        }
        if (! empty($rawField['readonly'])) {
            $field->readonly();
        }
        if (! empty($rawField['extra']) && is_array($rawField['extra'])) {
            $field->extra($rawField['extra']);
        }

        return $field;
    }

    /**
     * @return array<int, Field>
     */
    public function getFields(): array
    {
        return $this->getFlatFields();
    }

    /**
     * @return array<string, mixed>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Field defaults declared by the schema, keyed by field name.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $defaults = [];
        foreach ($this->getFlatFields() as $field) {
            $defaults[$field->getName()] = $field->getDefault();
        }

        return $defaults;
    }

    /**
     * Populate values from the Setting storage, falling back to the declared defaults.
     */
    public function fillFromSettings(): static
    {
        foreach ($this->getFlatFields() as $field) {
            $value = Setting::getValue($this->settingKey($field->getName()), $field->getDefault());

            // Cast types for frontend SmartForm compatibility
            if ($field->getType() === Field::TYPE_TOGGLE || $field->getType() === Field::TYPE_CHECKBOX) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($field->getType() === Field::TYPE_NUMBER && is_numeric($value)) {
                $value = str_contains((string) $value, '.') ? (float) $value : (int) $value;
            } elseif ($field->getType() === Field::TYPE_PASSWORD && ! empty($value)) {
                $value = '********';
            }

            $this->values[$field->getName()] = $value;
        }

        return $this;
    }

    /**
     * Validate the request against the schema and save the declared fields only.
     *
     * @return array<string, mixed> Saved values keyed by field name.
     */
    public function saveFromRequest(Request $request): array
    {
        return $this->saveValidated($this->validate($request));
    }

    /**
     * Save already validated values; keys that are not declared fields are ignored.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function saveValidated(array $validated): array
    {
        $saved = [];

        foreach ($this->getFlatFields() as $field) {
            $name = $field->getName();
            if (! array_key_exists($name, $validated)) {
                continue;
            }

            $value = $validated[$name];

            // A masked password placeholder keeps the stored value.
            if ($field->getType() === Field::TYPE_PASSWORD && ($value === '********' || $value === null || $value === '')) {
                continue;
            }

            if ($field->getType() === Field::TYPE_TOGGLE || $field->getType() === Field::TYPE_CHECKBOX) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            Setting::setValue($this->settingKey($name), $value);
            $saved[$name] = $value;
        }

        return $saved;
    }
}
