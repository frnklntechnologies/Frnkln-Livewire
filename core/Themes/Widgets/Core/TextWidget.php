<?php

namespace Frnkln\Themes\Widgets\Core;

use Frnkln\Themes\Widgets\AbstractWidget;

/**
 * Title and plain text (line breaks kept, no HTML).
 */
class TextWidget extends AbstractWidget
{
    public function key(): string
    {
        return 'text';
    }

    public function name(): string
    {
        return __('themes.widgets.types.text.name');
    }

    public function description(): ?string
    {
        return __('themes.widgets.types.text.description');
    }

    public function fields(): array
    {
        return [
            ...parent::fields(),
            ['name' => 'text', 'label' => __('themes.widgets.fields.text'), 'type' => 'textarea'],
        ];
    }

    public function data(array $settings): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim((string) ($settings['text'] ?? ''))) ?: [];

        return ['lines' => array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''))];
    }

    public function defaultView(): string
    {
        return 'theme-widgets::text';
    }

    public function icon(): string
    {
        return 'text';
    }
}
