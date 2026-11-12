<?php

namespace Frnkln\Themes\Widgets;

use App\Models\ThemeWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Placed widgets of the theme widget areas: rendering on the public site (one query per theme and request)
 * and copying between themes on activation.
 */
class WidgetManager
{
    /**
     * @var array<string, Collection<int, ThemeWidget>> Placed widgets per theme id.
     */
    protected array $memo = [];

    public function __construct(protected WidgetRegistry $registry) {}

    /**
     * @return Collection<int, ThemeWidget>
     */
    public function forSidebar(string $themeId, string $sidebarId): Collection
    {
        return $this->forTheme($themeId)->where('sidebar', $sidebarId)->values();
    }

    public function has(string $themeId, string $sidebarId): bool
    {
        return $this->forSidebar($themeId, $sidebarId)
            ->contains(fn (ThemeWidget $widget): bool => $this->registry->get($widget->widget)?->isAvailable() ?? false);
    }

    public function render(string $themeId, string $sidebarId): HtmlString
    {
        $html = [];

        foreach ($this->forSidebar($themeId, $sidebarId) as $placed) {
            $widget = $this->registry->get($placed->widget);
            if (! $widget || ! $widget->isAvailable()) {
                continue;
            }

            try {
                $html[] = $widget->render((array) $placed->settings, $sidebarId);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return new HtmlString(implode("\n", $html));
    }

    /**
     * Copy the widgets of the sidebars both themes declare, leaving sidebars the target already filled alone.
     *
     * @param  array<int, string>  $targetSidebars
     * @return int Number of copied widgets.
     */
    public function copy(string $fromThemeId, string $toThemeId, array $targetSidebars): int
    {
        if ($fromThemeId === $toThemeId || $targetSidebars === []) {
            return 0;
        }

        $filled = ThemeWidget::query()->where('theme', $toThemeId)->distinct()->pluck('sidebar')->all();

        $source = ThemeWidget::query()
            ->where('theme', $fromThemeId)
            ->whereIn('sidebar', array_values(array_diff($targetSidebars, $filled)))
            ->orderBy('position')
            ->get();

        foreach ($source as $widget) {
            ThemeWidget::query()->create([
                'theme' => $toThemeId,
                'sidebar' => $widget->sidebar,
                'widget' => $widget->widget,
                'position' => $widget->position,
                'settings' => $widget->settings,
            ]);
        }

        $this->flush();

        return $source->count();
    }

    public function flush(): void
    {
        $this->memo = [];
    }

    /**
     * @return Collection<int, ThemeWidget>
     */
    protected function forTheme(string $themeId): Collection
    {
        if (! isset($this->memo[$themeId])) {
            try {
                $this->memo[$themeId] = ThemeWidget::query()->where('theme', $themeId)->orderBy('position')->orderBy('id')->get();
            } catch (Throwable) {
                $this->memo[$themeId] = new Collection;
            }
        }

        return $this->memo[$themeId];
    }
}
