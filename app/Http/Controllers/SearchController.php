<?php

namespace App\Http\Controllers;

use App\Models\KanbanTask;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\IconService;
use Carbon\Carbon;
use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Frnkln\Plugins\PluginManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Throwable;

class SearchController extends Controller
{
    public function __construct(
        protected PluginManager $pluginManager,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $user = Auth::user();
        if (! $user) {
            return response()->json([]);
        }

        $results = array_merge(
            $this->searchUsers($user, $query),
            $this->searchRoles($user, $query),
            $this->searchPages($user, $query),
            $this->searchMenus($user, $query),
            $this->searchKanban($user, $query),
            $this->searchPlugins($user, $query),
        );

        $results = array_map(function ($item) {
            if (empty($item['svg']) && ! empty($item['icon'])) {
                $item['svg'] = IconService::render($item['icon'], 16, 2, 'class="size-4 shrink-0 text-primary"');
            }

            return $item;
        }, $results);

        return response()->json($results);
    }

    /**
     * Search core users if authorized.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchUsers(User $user, string $query): array
    {
        if (! $this->canAccess($user, 'users.view')) {
            return [];
        }

        $canEdit = $this->canAccess($user, 'users.edit');
        $trimmedQuery = trim($query);
        $driver = User::getConnectionResolver()->connection()->getDriverName();
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';

        return User::with('roles')
            ->where(function ($q) use ($trimmedQuery, $operator) {
                $q->where('name', $operator, "%{$trimmedQuery}%")
                    ->orWhere('email', $operator, "%{$trimmedQuery}%");
            })
            ->limit(5)
            ->get()
            ->map(fn (User $u) => [
                'type' => __('search.types.user'),
                'title' => $u->name,
                'subtitle' => $u->email,
                'url' => $canEdit ? route('users.edit', $u->uuid ?: $u->id) : route('users.index'),
                'icon' => 'UserIcon',
                'badge' => $u->roles->first()?->name ?? __('search.types.user'),
                'badge_variant' => 'secondary',
                'category' => 'core',
            ])
            ->toArray();
    }

    /**
     * Search roles if authorized.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchRoles(User $user, string $query): array
    {
        if (! $this->canAccess($user, 'roles.view')) {
            return [];
        }

        $canEdit = $this->canAccess($user, 'roles.edit');

        return Role::where('name', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(fn (Role $r) => [
                'type' => __('search.types.role'),
                'title' => $r->name,
                'subtitle' => __('search.roles_subtitle'),
                'url' => $canEdit ? route('roles.edit', $r->uuid ?: $r->id) : route('roles.index'),
                'icon' => 'ShieldKeyIcon',
                'badge' => __('search.types.role'),
                'badge_variant' => 'info',
                'category' => 'core',
            ])
            ->toArray();
    }

    /**
     * Search core pages if authorized.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchPages(User $user, string $query): array
    {
        if (! $this->canAccess($user, 'pages.view')) {
            return [];
        }

        $canEdit = $this->canAccess($user, 'pages.edit');
        $isVisualBuilderDefault = filter_var(Setting::getValue('general.enable_visual_builder', true), FILTER_VALIDATE_BOOLEAN)
            && filter_var(Setting::getValue('general.default_visual_builder', false), FILTER_VALIDATE_BOOLEAN);

        return Page::where(function ($q) use ($query) {
            $q->where('title', 'like', "%{$query}%")
                ->orWhere('slug', 'like', "%{$query}%");
        })
            ->limit(5)
            ->get()
            ->map(fn (Page $p) => [
                'type' => __('search.types.page'),
                'title' => $p->title,
                'subtitle' => "/{$p->slug}",
                'url' => $canEdit ? ($isVisualBuilderDefault ? route('pages.builder', $p->uuid ?: $p->id) : route('pages.edit', $p->uuid ?: $p->id)) : route('pages.index'),
                'icon' => 'BookOpen01Icon',
                'badge' => $p->status === 'published' ? __('common.published') : __('common.draft'),
                'badge_variant' => $p->status === 'published' ? 'success' : 'secondary',
                'category' => 'core',
            ])
            ->toArray();
    }

    /**
     * Search navigation menus if authorized.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchMenus(User $user, string $query): array
    {
        if (! $this->canAccess($user, 'menus.view')) {
            return [];
        }

        $canEdit = $this->canAccess($user, 'menus.edit');

        return Menu::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
                ->orWhere('location', 'like', "%{$query}%");
        })
            ->limit(3)
            ->get()
            ->map(fn (Menu $m) => [
                'type' => __('search.types.menu'),
                'title' => $m->name,
                'subtitle' => __('search.location', ['location' => $m->location]),
                'url' => $canEdit ? route('menus.edit', $m->uuid ?: $m->id) : route('menus.index'),
                'icon' => 'Menu01Icon',
                'badge' => __('search.types.menu'),
                'badge_variant' => 'info',
                'category' => 'core',
            ])
            ->toArray();
    }

    /**
     * Search Kanban tasks if authorized.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchKanban(User $user, string $query): array
    {
        if (! $this->canAccess($user, 'kanban.view')) {
            return [];
        }

        return KanbanTask::with(['column', 'assignees'])
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(function (KanbanTask $task) {
                $columnName = $task->column?->name ?? __('search.no_column');
                $assigneeNames = $task->assignees->pluck('name')->join(', ');

                $subtitleParts = array_filter([
                    __('search.column', ['column' => $columnName]),
                    $assigneeNames ? __('search.assignee', ['names' => $assigneeNames]) : null,
                    $task->due_date ? __('search.due_date', ['date' => Carbon::parse($task->due_date)->format('d/m/Y')]) : null,
                ]);

                $priorityMap = [
                    'urgent' => ['label' => __('kanban.priority.urgent'), 'variant' => 'destructive'],
                    'high' => ['label' => __('kanban.priority.high'), 'variant' => 'warning'],
                    'medium' => ['label' => __('kanban.priority.medium'), 'variant' => 'info'],
                    'low' => ['label' => __('kanban.priority.low'), 'variant' => 'secondary'],
                ];

                $priorityInfo = $priorityMap[$task->priority] ?? ['label' => __('kanban.priority.'.($task->priority ?? 'medium')), 'variant' => 'secondary'];

                return [
                    'type' => __('search.types.kanban'),
                    'title' => $task->title,
                    'subtitle' => implode(' • ', $subtitleParts),
                    'url' => route('kanban.index', ['task' => $task->uuid]),
                    'icon' => 'KanbanIcon',
                    'badge' => $priorityInfo['label'],
                    'badge_variant' => $priorityInfo['variant'],
                    'category' => 'kanban',
                ];
            })
            ->toArray();
    }

    /**
     * Discover dynamic search providers registered by plugins.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function searchPlugins(User $user, string $query): array
    {
        $results = [];

        try {
            $pluginsProviders = $this->pluginManager->getSearchProviders();

            foreach ($pluginsProviders as $providerClass) {
                try {
                    /** @var SearchProviderInterface $provider */
                    $provider = app($providerClass);

                    $permission = $provider->getPermission();
                    if (! $permission || $this->canAccess($user, $permission)) {
                        $providerResults = $provider->search($query);
                        if (is_array($providerResults) && ! empty($providerResults)) {
                            $results = array_merge($results, $providerResults);
                        }
                    }
                } catch (Throwable $e) {
                    Log::warning("SearchProvider [{$providerClass}] failed: ".$e->getMessage());
                }
            }
        } catch (Throwable $e) {
            Log::error('PluginManager search discovery failed: '.$e->getMessage());
        }

        return $results;
    }

    /**
     * Helper to verify if user has permission or is Admin.
     */
    protected function canAccess(User $user, string $permission): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can($permission);
    }
}
