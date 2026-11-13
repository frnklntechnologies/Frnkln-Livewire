<?php

namespace Frnkln\Themes\Widgets\Core;

use App\Services\HtmlSanitizerService;
use Frnkln\Themes\Widgets\AbstractWidget;
use Illuminate\Support\HtmlString;

/**
 * Title and rich HTML, sanitized before rendering (no scripts, event handlers or unsafe links).
 */
class HtmlWidget extends AbstractWidget
{
    public function __construct(protected HtmlSanitizerService $sanitizer) {}

    public function key(): string
    {
        return 'html';
    }

    public function name(): string
    {
        return __('themes.widgets.types.html.name');
    }

    public function description(): ?string
    {
        return __('themes.widgets.types.html.description');
    }

    public function fields(): array
    {
        return [
            ...parent::fields(),
            ['name' => 'html', 'label' => __('themes.widgets.fields.html'), 'type' => 'textarea', 'help' => __('themes.widgets.fields.html_help')],
        ];
    }

    public function data(array $settings): array
    {
        return ['html' => new HtmlString($this->sanitizer->sanitize((string) ($settings['html'] ?? '')))];
    }

    public function defaultView(): string
    {
        return 'theme-widgets::html';
    }

    public function icon(): string
    {
        return 'source-code';
    }
}
