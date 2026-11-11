<?php

namespace Frnkln\Dashboard;

use Frnkln\Dashboard\Contracts\DashboardWidgetInterface;
use Frnkln\Plugins\Facades\Hook;

class DashboardWidgetManager
{
    /** @var array<string, DashboardWidgetInterface> */
    protected array $widgets = [];

    /**
     * Register a dashboard widget.
     */
    public function registerWidget(DashboardWidgetInterface|string $widget): static
    {
        if (is_string($widget) && class_exists($widget)) {
            $widget = app($widget);
        }

        if ($widget instanceof DashboardWidgetInterface) {
            $this->widgets[$widget->getId()] = $widget;
        }

        return $this;
    }

    /**
     * Remove a registered widget.
     */
    public function removeWidget(string $widgetId): static
    {
        unset($this->widgets[$widgetId]);

        return $this;
    }

    /**
     * Get all authorized widgets, sorted by priority.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getWidgets(): array
    {
        $authorized = array_filter(
            $this->widgets,
            fn (DashboardWidgetInterface $w) => $w->isAuthorized()
        );

        usort($authorized, fn (DashboardWidgetInterface $a, DashboardWidgetInterface $b) => $a->getPriority() <=> $b->getPriority());

        $result = array_map(fn (DashboardWidgetInterface $w) => $w->toArray(), $authorized);

        return Hook::filter('dashboard_widgets', $result);
    }
}
