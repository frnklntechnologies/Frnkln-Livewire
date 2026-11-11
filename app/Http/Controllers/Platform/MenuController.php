<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreMenuRequest;
use App\Http\Requests\Platform\UpdateMenuRequest;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ThemeContextService;
use App\Support\Notifications\NotificationData;
use App\Tables\MenusTable;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request): View
    {
        $this->authorize('menus.view');

        return view('dashboard::pages.menus.index', [
            'table' => (new MenusTable($request))->toArray(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('menus.create');

        return view('dashboard::pages.menus.form', [
            'availableItems' => $this->getAvailableItems(),
        ]);
    }

    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);

        $menu = DB::transaction(function () use ($validated, $request): Menu {
            $menu = Menu::create($validated);

            if ($request->has('items')) {
                $this->syncItems($menu, (array) $request->input('items'));
            }

            return $menu;
        });

        $this->clearMenuCache();
        $this->notifyMenuEvent($request->user(), 'system.menu.created', $menu, 'notifications.events.menu_created');

        return $this->redirectAfterSave($request, route('menus.index'), route('menus.edit', $menu))->with('success', __('platform.flash_menu_created'));
    }

    public function edit(Menu $menu): View
    {
        $this->authorize('menus.edit');

        $menu->load(['items' => function ($query): void {
            $query->orderBy('order');
        }]);

        return view('dashboard::pages.menus.form', [
            'menu' => [
                'id' => $menu->uuid ?: $menu->id,
                'uuid' => $menu->uuid,
                'name' => $menu->name,
                'slug' => $menu->slug,
                'location' => $menu->location,
                'is_active' => $menu->is_active,
                'items' => $menu->items->map(fn ($item) => [
                    'id' => (string) $item->id,
                    'raw_id' => $item->id,
                    'uuid' => $item->uuid,
                    'title' => $item->title,
                    'url' => $item->url,
                    'target' => $item->target,
                    'icon' => $item->icon,
                    'type' => $item->type,
                    'reference_type' => $item->reference_type,
                    'reference_id' => $item->reference_id,
                    'parent_id' => $item->parent_id ? (string) $item->parent_id : null,
                    'order' => $item->order,
                ])->toArray(),
            ],
            'availableItems' => $this->getAvailableItems(),
        ]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validated();

        if ($menu->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        DB::transaction(function () use ($menu, $validated, $request): void {
            $menu->update($validated);

            if ($request->has('items')) {
                $menu->items()->delete();
                $this->syncItems($menu, (array) $request->input('items'));
            }
        });

        $this->clearMenuCache();
        $this->notifyMenuEvent($request->user(), 'system.menu.updated', $menu, 'notifications.events.menu_updated');

        return $this->redirectAfterSave($request, route('menus.index'), route('menus.edit', $menu))->with('success', __('platform.flash_menu_updated'));
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $this->authorize('menus.delete');

        $menuName = $menu->name;
        $menuId = $menu->id;

        DB::transaction(function () use ($menu): void {
            $menu->items()->delete();
            $menu->delete();
        });

        $this->notifyMenuDeleted(request()->user(), $menuId, $menuName);
        $this->clearMenuCache();

        return redirect()->route('menus.index')->with('success', __('platform.flash_menu_deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->authorize('menus.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        DB::transaction(function () use ($validated): void {
            $menus = Menu::byIdentifiers($validated['ids'])->get();
            foreach ($menus as $menu) {
                $menu->items()->delete();
                $menu->delete();
            }
        });

        $this->clearMenuCache();

        return redirect()->route('menus.index')->with('success', __('platform.flash_menu_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function getAvailableItems(): array
    {
        // Get available pages
        $pages = Page::select('id', 'title', 'slug')->get()->map(function ($page): array {
            return [
                'id' => $page->id,
                'title' => $page->title,
                'type' => 'Page',
                'reference_type' => 'App\Models\Page',
                'reference_id' => $page->id,
                'url' => null, // resolved dynamically from slug
            ];
        });

        $items = [
            'pages' => $pages,
            'categories' => [],
        ];

        return Hook::filter('menus.available_items', $items);
    }

    private const ALLOWED_REFERENCE_TYPES = [
        'Page',
        'App\Models\Page',
        'Category',
        'Plugins\Blog\Models\Category',
        'Post',
        'Plugins\Blog\Models\Post',
    ];

    private function clearMenuCache(): void
    {
        ThemeContextService::clearMenuCaches();
    }

    private function syncItems(Menu $menu, array $items, ?int $parentId = null): void
    {
        foreach ($items as $index => $itemData) {
            if (! is_array($itemData) || empty($itemData['title'])) {
                continue;
            }

            $rawUrl = isset($itemData['url']) ? trim((string) $itemData['url']) : null;
            if ($rawUrl !== null && preg_match('/^\s*(javascript|vbscript|data):/i', $rawUrl)) {
                $rawUrl = '#';
            }

            $refType = isset($itemData['reference_type']) ? (string) $itemData['reference_type'] : null;
            if ($refType !== null && ! in_array($refType, self::ALLOWED_REFERENCE_TYPES, true)) {
                $refType = null;
            }

            $target = isset($itemData['target']) && in_array($itemData['target'], ['_self', '_blank'], true)
                ? $itemData['target']
                : '_self';

            $item = $menu->items()->create([
                'title' => (string) $itemData['title'],
                'url' => $rawUrl,
                'target' => $target,
                'type' => isset($itemData['type']) ? (string) $itemData['type'] : 'custom',
                'reference_type' => $refType,
                'reference_id' => $itemData['reference_id'] ?? null,
                'parent_id' => $parentId,
                'order' => $index,
            ]);

            if (! empty($itemData['children']) && is_array($itemData['children'])) {
                $this->syncItems($menu, $itemData['children'], $item->id);
            }
        }
    }

    /**
     * Dispatches notification for menu lifecycle events.
     */
    private function notifyMenuEvent(?User $actor, string $type, Menu $menu, string $langKey): void
    {
        try {
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $actor,
                NotificationData::make(
                    userId: 0,
                    type: $type,
                    title: __("{$langKey}.title"),
                    message: __("{$langKey}.message", ['name' => $menu->name, 'user' => $actor?->name ?? 'Usuário']),
                    icon: 'IconMenu2',
                    level: 'info',
                    actionUrl: "/{$adminDir}/platform/menus/{$menu->id}/edit",
                    plugin: 'core',
                    entityType: Menu::class,
                    entityId: $menu->id,
                    data: ['menu_id' => $menu->id, 'menu_name' => $menu->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Dispatches notification for menu deletion.
     */
    private function notifyMenuDeleted(?User $actor, int $menuId, string $menuName): void
    {
        try {
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $actor,
                NotificationData::make(
                    userId: 0,
                    type: 'system.menu.deleted',
                    title: __('notifications.events.menu_deleted.title'),
                    message: __('notifications.events.menu_deleted.message', ['name' => $menuName, 'user' => $actor?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/platform/menus",
                    plugin: 'core',
                    entityType: Menu::class,
                    entityId: $menuId,
                    data: ['menu_id' => $menuId, 'menu_name' => $menuName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }
}
