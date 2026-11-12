<?php

namespace Frnkln\Themes\Widgets;

use Frnkln\Themes\Widgets\Core\HtmlWidget;
use Frnkln\Themes\Widgets\Core\MenuWidget;
use Frnkln\Themes\Widgets\Core\SocialLinksWidget;
use Frnkln\Themes\Widgets\Core\TextWidget;
use InvalidArgumentException;

/**
 * Widget types available in Appearance → Widgets: the core ones, plus those registered by plugins and by the
 * active theme (`app(WidgetRegistry::class)->register(MyWidget::class)` in their boot()).
 */
class WidgetRegistry
{
    /**
     * @var array<string, AbstractWidget>
     */
    protected array $widgets = [];

    /**
     * @param  class-string<AbstractWidget>  $class
     */
    public function register(string $class): void
    {
        if (! is_subclass_of($class, AbstractWidget::class)) {
            throw new InvalidArgumentException("[{$class}] must extend ".AbstractWidget::class.'.');
        }

        $widget = app($class);
        $key = $widget->key();

        if (! preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
            throw new InvalidArgumentException("Invalid widget key [{$key}].");
        }

        $this->widgets[$key] = $widget;
    }

    public function registerCoreWidgets(): void
    {
        foreach ([TextWidget::class, HtmlWidget::class, MenuWidget::class, SocialLinksWidget::class] as $class) {
            $this->register($class);
        }
    }

    public function has(string $key): bool
    {
        return isset($this->widgets[$key]);
    }

    public function get(string $key): ?AbstractWidget
    {
        return $this->widgets[$key] ?? null;
    }

    /**
     * Widgets that can currently be used, by key.
     *
     * @return array<string, AbstractWidget>
     */
    public function available(): array
    {
        return array_filter($this->widgets, fn (AbstractWidget $widget): bool => $widget->isAvailable());
    }
}
