<?php

namespace Frnkln\Themes\Widgets;

use Illuminate\Support\Facades\View;

/**
 * A widget editors place in a theme widget area (sidebar) from Appearance → Widgets.
 *
 * Its settings are declared like theme options (`fields()`: name, label, type, default, options…), so the
 * admin renders them with <x-smart-form.field> and validates them with the rules derived from each type.
 * On the public site it renders `theme::widgets.{key}` when the active theme styles it, else the core view.
 */
abstract class AbstractWidget
{
    /**
     * Unique widget type key (snake_case, prefixed by the plugin for plugin widgets, e.g. "blog_recent_posts").
     */
    abstract public function key(): string;

    abstract public function name(): string;

    /**
     * Core view used when the active theme does not style this widget.
     */
    abstract public function defaultView(): string;

    public function description(): ?string
    {
        return null;
    }

    /**
     * Hugeicons name shown in Appearance → Widgets.
     */
    public function icon(): string
    {
        return 'package';
    }

    /**
     * Settings fields (same shape as theme option fields).
     *
     * @return array<int, array<string, mixed>>
     */
    public function fields(): array
    {
        return [
            ['name' => 'title', 'label' => __('themes.widgets.fields.title'), 'type' => 'text'],
        ];
    }

    /**
     * Data the widget view receives (settings are already validated).
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function data(array $settings): array
    {
        return [];
    }

    /**
     * Whether the widget can be used (e.g. the plugin providing its data is enabled).
     */
    public function isAvailable(): bool
    {
        return true;
    }

    /**
     * Settings with the declared defaults filling the gaps.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function settings(array $settings): array
    {
        foreach ($this->fields() as $field) {
            $name = (string) $field['name'];
            if (! array_key_exists($name, $settings) || $settings[$name] === null || $settings[$name] === '') {
                $settings[$name] = $field['default'] ?? null;
            }
        }

        return $settings;
    }

    /**
     * Validation rules for the settings form.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $field) {
            $name = (string) $field['name'];
            $rules[$name] = $field['rules'] ?? match ($field['type'] ?? 'text') {
                'number', 'range' => ['nullable', 'integer', 'min:'.($field['min'] ?? 0), 'max:'.($field['max'] ?? 100)],
                'toggle', 'checkbox' => ['nullable', 'boolean'],
                'textarea' => ['nullable', 'string', 'max:10000'],
                'select', 'radio' => ['nullable', 'in:'.implode(',', $this->optionValues($field))],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        return $rules;
    }

    /**
     * Rendered HTML of one placed widget.
     *
     * @param  array<string, mixed>  $settings
     */
    public function render(array $settings, string $sidebar): string
    {
        $settings = $this->settings($settings);
        $themeView = 'theme::widgets.'.str_replace('_', '-', $this->key());
        $view = View::exists($themeView) ? $themeView : $this->defaultView();

        return View::make($view, [
            ...$this->data($settings),
            'settings' => $settings,
            'title' => $settings['title'] ?? null,
            'sidebar' => $sidebar,
            'widget' => $this,
        ])->render();
    }

    /**
     * @return array{key: string, name: string, description: string|null, icon: string, fields: array<int, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'name' => $this->name(),
            'description' => $this->description(),
            'icon' => $this->icon(),
            'fields' => $this->fields(),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>
     */
    protected function optionValues(array $field): array
    {
        return array_map(
            fn ($option): string => (string) (is_array($option) ? ($option['value'] ?? '') : $option),
            (array) ($field['options'] ?? []),
        );
    }
}
