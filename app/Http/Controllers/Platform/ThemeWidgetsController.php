<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ThemeWidget;
use Frnkln\Themes\Theme;
use Frnkln\Themes\Widgets\AbstractWidget;
use Frnkln\Themes\Widgets\WidgetManager;
use Frnkln\Themes\Widgets\WidgetRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Appearance → Widgets: place, configure, order and remove the widgets of the active theme's widget areas.
 */
class ThemeWidgetsController extends Controller
{
    public function __construct(
        protected Theme $theme,
        protected WidgetRegistry $registry,
        protected WidgetManager $widgets,
    ) {}

    public function index(): View
    {
        $this->authorizeWidgets();

        $themeId = $this->theme->id();
        $sidebars = [];

        foreach ($this->theme->sidebars() as $id => $sidebar) {
            $sidebars[] = [
                'id' => $id,
                'name' => $sidebar['name'],
                'description' => $sidebar['description'],
                'widgets' => $this->widgets->forSidebar($themeId, $id)->map(function (ThemeWidget $placed): array {
                    $widget = $this->registry->get($placed->widget);

                    return [
                        'model' => $placed,
                        'name' => $widget?->name() ?? $placed->widget,
                        'icon' => $widget?->icon() ?? 'package',
                        'available' => (bool) $widget?->isAvailable(),
                        'fields' => $widget?->fields() ?? [],
                        'settings' => $widget ? $widget->settings((array) $placed->settings) : (array) $placed->settings,
                    ];
                })->all(),
            ];
        }

        return view('dashboard::pages.themes.widgets', [
            'themeName' => $this->theme->name(),
            'sidebars' => $sidebars,
            'availableWidgets' => array_map(fn (AbstractWidget $widget): array => $widget->toArray(), array_values($this->registry->available())),
        ]);
    }

    /**
     * Place a widget at the end of an area (button "+") or where it was dropped (drag and drop sends the
     * position and expects JSON, then the page saves the new order).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeWidgets();

        $validated = $request->validate([
            'sidebar' => ['required', 'string', Rule::in(array_keys($this->theme->sidebars()))],
            'widget' => ['required', 'string', Rule::in(array_keys($this->registry->available()))],
        ]);

        $themeId = $this->theme->id();
        $widget = $this->registry->get($validated['widget']);

        $placed = ThemeWidget::query()->create([
            'theme' => $themeId,
            'sidebar' => $validated['sidebar'],
            'widget' => $validated['widget'],
            'position' => (int) ThemeWidget::query()->where('theme', $themeId)->where('sidebar', $validated['sidebar'])->max('position') + 1,
            'settings' => $widget?->settings([]) ?? [],
        ]);

        $message = __('themes.widgets.flash_added', ['name' => $widget?->name()]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'uuid' => $placed->uuid], 201);
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, ThemeWidget $widget): RedirectResponse
    {
        $this->authorizeWidgets();
        $this->ensureActiveTheme($widget);

        $definition = $this->registry->get($widget->widget);
        abort_if($definition === null, 404);

        $settings = $request->validate($definition->rules());

        foreach ($definition->fields() as $field) {
            if (in_array($field['type'] ?? 'text', ['toggle', 'checkbox'], true)) {
                $settings[$field['name']] = $request->boolean($field['name']);
            }
        }

        $widget->update(['settings' => $settings]);

        return back()->with('success', __('themes.widgets.flash_saved'));
    }

    /**
     * New order (and area) of the widgets after a drag and drop: `{sidebars: {sidebar_id: [uuid, …]}}`.
     */
    public function reorder(Request $request): JsonResponse
    {
        $this->authorizeWidgets();

        $sidebarIds = array_keys($this->theme->sidebars());
        $validated = $request->validate([
            'sidebars' => ['required', 'array'],
            'sidebars.*' => ['array'],
            'sidebars.*.*' => ['string', 'uuid'],
        ]);

        $themeId = $this->theme->id();

        DB::transaction(function () use ($validated, $sidebarIds, $themeId): void {
            foreach ($validated['sidebars'] as $sidebarId => $uuids) {
                if (! in_array($sidebarId, $sidebarIds, true)) {
                    continue;
                }

                foreach (array_values($uuids) as $position => $uuid) {
                    ThemeWidget::query()
                        ->where('theme', $themeId)
                        ->where('uuid', $uuid)
                        ->update(['sidebar' => $sidebarId, 'position' => $position]);
                }
            }
        });

        $this->widgets->flush();

        return response()->json(['message' => __('themes.widgets.flash_reordered')]);
    }

    public function destroy(ThemeWidget $widget): RedirectResponse
    {
        $this->authorizeWidgets();
        $this->ensureActiveTheme($widget);

        $widget->delete();

        return back()->with('success', __('themes.widgets.flash_removed'));
    }

    /**
     * Widgets belong to the theme that was active when they were placed; only the active theme's are editable.
     */
    protected function ensureActiveTheme(ThemeWidget $widget): void
    {
        abort_if($widget->theme !== $this->theme->id(), 404);
    }

    protected function authorizeWidgets(): void
    {
        $user = Auth::user();
        abort_unless($user, 401);

        if ($user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('themes.manage') || $user->can('settings.theme')) {
            return;
        }

        abort(403);
    }
}
