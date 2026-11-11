<?php

namespace Frnkln\Facades;

use Frnkln\Dashboard\DashboardWidgetManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Frnkln\Dashboard\DashboardWidgetManager registerWidget(\Frnkln\Dashboard\Contracts\DashboardWidgetInterface|string $widget)
 * @method static \Frnkln\Dashboard\DashboardWidgetManager removeWidget(string $widgetId)
 * @method static array getWidgets()
 *
 * @see DashboardWidgetManager
 */
class DashboardWidget extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DashboardWidgetManager::class;
    }
}
