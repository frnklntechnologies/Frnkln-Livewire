<?php

namespace Frnkln\Forms;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\Sections\Section;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\Hooks\HookManager;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Base class for schema-driven forms. A concrete form declares its sections
 * (with fields); this class flattens them into Laravel validation rules,
 * fills values from a model on edit, and produces the payload rendered by <x-smart-form>.
 *
 * Usage:
 *
 *     class PostForm extends FormAbstract
 *     {
 *         public function sections(): array
 *         {
 *             return [
 *                 Section::make('content')->title('Content')->fields([
 *                     Field::make('title')->required()->maxLength(255),
 *                     Field::make('slug')->type(Field::TYPE_SLUG)->from('title'),
 *                     Field::make('content')->type('rich_text')->span(12),
 *                 ]),
 *                 Section::make('meta')->sidebar()->title('Publish')->fields([
 *                     Field::make('status')->type(Field::TYPE_SELECT)->options([
 *                         ['value' => 'draft', 'label' => 'Draft'],
 *                         ['value' => 'published', 'label' => 'Published'],
 *                     ])->default('draft'),
 *                 ]),
 *             ];
 *         }
 *     }
 *
 *     // Controller:
 *     $form = new PostForm();
 *     $form->fillFromModel($post);          // edit mode
 *     return view('...', ['form' => $form->toArray()]);
 *
 *     // On store/update:
 *     $data = (new PostForm())->validate($request);
 *     Post::create($data);
 */
abstract class FormAbstract
{
    /** @var array<int, Section>|null */
    protected ?array $resolvedSections = null;

    /** @var array<string, mixed> */
    protected array $values = [];

    /** @var array<string, array<int, string>> */
    protected array $errors = [];

    /**
     * Optional primary key or UUID to ignore in unique-style rules — set during edit
     * so subclasses can build rules like `unique:table,column,{$this->ignoreId}`.
     */
    protected int|string|null $ignoreId = null;

    public function ignoreId(int|string|null $id): static
    {
        $this->ignoreId = $id;

        return $this;
    }

    public function getIgnoreId(): int|string|null
    {
        return $this->ignoreId;
    }

    protected ?Model $model = null;

    protected ?string $entityType = null;

    public function forModel(Model $model, ?string $entityType = null): static
    {
        $this->model = $model;
        $this->entityType = $entityType;

        return $this->fillFromModel($model);
    }

    public function getModel(): ?Model
    {
        return $this->model;
    }

    public function getEntityType(): ?string
    {
        if ($this->entityType) {
            return $this->entityType;
        }

        if ($this->model) {
            return class_basename($this->model);
        }

        return null;
    }

    /** @return array<int, Section> */
    abstract public function sections(): array;

    public function fillFromModel(Model $model): static
    {
        $this->model = $model;

        foreach ($this->getFlatFields() as $field) {
            $name = $field->getName();
            if ($model->offsetExists($name) || array_key_exists($name, $model->getAttributes())) {
                $this->values[$name] = $model->getAttribute($name);
            }
        }

        // Allow plugins to inject additional values (e.g. Blueprints field values)
        // Plugin-supplied values do NOT override values already set from model attributes.
        if (app()->bound(HookManager::class)) {
            $extraValues = Hook::filter('form.fill', [], $this, $model);
            if (is_array($extraValues)) {
                foreach ($extraValues as $key => $val) {
                    if (! array_key_exists($key, $this->values) || $this->values[$key] === null) {
                        $this->values[$key] = $val;
                    }
                }
            }
        }

        return $this;
    }

    public function fillFromArray(array $values): static
    {
        foreach ($this->getFlatFields() as $field) {
            if (array_key_exists($field->getName(), $values)) {
                $this->values[$field->getName()] = $values[$field->getName()];
            }
        }

        return $this;
    }

    public function withErrors(array $errors): static
    {
        $this->errors = $errors;

        return $this;
    }

    /**
     * Laravel-compatible rules shape, keyed by field name.
     *
     * @return array<string, array<int, string|object>>
     */
    public function rules(): array
    {
        $rules = [];
        foreach ($this->getFlatFields() as $field) {
            if (! empty($field->getRules())) {
                $rules[$field->getName()] = $field->getRules();
            }
        }

        return $rules;
    }

    /**
     * Run Laravel validation against the request using this form's rules.
     * Returns the validated data on success, throws ValidationException on
     * failure (same contract as Request::validate).
     *
     * @return array<string, mixed>
     */
    public function validate(Request $request): array
    {
        return $this->makeValidator($request->all())->validate();
    }

    public function makeValidator(array $data): ValidatorContract
    {
        return Validator::make($data, $this->rules());
    }

    public function toArray(): array
    {
        $sections = $this->getSections();
        $initial = $this->buildInitialValues($sections);

        return [
            'schema' => [
                'sections' => array_map(fn (Section $s) => $s->toArray(), $sections),
            ],
            'values' => array_merge($initial, $this->values),
            'errors' => (object) $this->errors,
        ];
    }

    /**
     * Unique identifier for this form — used by Hook filters to target specific forms.
     */
    public function id(): string
    {
        return class_basename(static::class);
    }

    /** @return array<int, Section> */
    protected function getSections(): array
    {
        if ($this->resolvedSections === null) {
            $sections = $this->sections();
            $sections = Hook::filter("form.sections.{$this->id()}", $sections, $this);
            $this->resolvedSections = Hook::filter('form.sections', $sections, $this);
        }

        return $this->resolvedSections;
    }

    /** @return array<int, Field> */
    protected function getFlatFields(): array
    {
        $fields = [];
        foreach ($this->getSections() as $section) {
            foreach ($section->getFields() as $field) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * Build the initial values map from each field's declared default.
     * Values supplied via fillFromModel/fillFromArray are merged on top.
     *
     * @param  array<int, Section>  $sections
     * @return array<string, mixed>
     */
    protected function buildInitialValues(array $sections): array
    {
        $initial = [];
        foreach ($sections as $section) {
            foreach ($section->getFields() as $field) {
                $initial[$field->getName()] = $field->getDefault();
            }
        }

        return $initial;
    }
}
