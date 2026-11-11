<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Traits\HasUuid;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Generic revisions endpoint. Resolves the model from a whitelisted
 * `type` param so we don't expose arbitrary morph resolution to clients.
 */
class RevisionController extends Controller
{
    /**
     * Whitelist of core revisionable resources.
     */
    protected array $resources = [
        'page' => ['class' => Page::class, 'ability' => 'pages.edit'],
        'pages' => ['class' => Page::class, 'ability' => 'pages.edit'],
    ];

    public function index(Request $request, string $type, string|int $id): JsonResponse
    {
        [$class, $ability] = $this->resolve($type);
        Gate::authorize($ability);

        $model = $this->findModel($class, $id);

        $revisions = $model->revisions()
            ->with('user:id,name,avatar')
            ->get(['id', 'revisionable_type', 'revisionable_id', 'user_id', 'summary', 'data', 'created_at']);

        return response()->json(['revisions' => $revisions]);
    }

    public function restore(Request $request, string $type, string|int $id, string|int $revisionId)
    {
        [$class, $ability] = $this->resolve($type);
        Gate::authorize($ability);

        $model = $this->findModel($class, $id);
        Gate::authorize('update', $model);
        $this->ensureNotLocked($type, $id, $request->user());

        if (! $model->revertToRevision((int) $revisionId)) {
            return back()->with('error', __('revisions.flash_restore_failed'));
        }

        return back()->with('success', __('revisions.flash_restored'));
    }

    public function destroy(Request $request, string $type, string|int $id, string|int $revisionId)
    {
        [$class, $ability] = $this->resolve($type);
        Gate::authorize($ability);

        $model = $this->findModel($class, $id);
        Gate::authorize('update', $model);
        $this->ensureNotLocked($type, $id, $request->user());

        $model->revisions()->whereKey($revisionId)->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => __('revisions.flash_deleted')]);
        }

        return back()->with('success', __('revisions.flash_deleted'));
    }

    public function bulkDestroy(Request $request, string $type, string|int $id)
    {
        [$class, $ability] = $this->resolve($type);
        Gate::authorize($ability);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer'],
        ]);

        $model = $this->findModel($class, $id);
        Gate::authorize('update', $model);
        $this->ensureNotLocked($type, $id, $request->user());

        $count = $model->revisions()->whereIn('id', $validated['ids'])->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('revisions.flash_bulk_deleted', ['count' => $count]),
                'deleted' => $count,
            ]);
        }

        return back()->with('success', __('revisions.flash_bulk_deleted', ['count' => $count]));
    }

    public function clear(Request $request, string $type, string|int $id)
    {
        [$class, $ability] = $this->resolve($type);
        Gate::authorize($ability);

        $model = $this->findModel($class, $id);
        Gate::authorize('update', $model);
        $this->ensureNotLocked($type, $id, $request->user());

        $count = $model->revisions()->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('revisions.flash_cleared'),
                'deleted' => $count,
            ]);
        }

        return back()->with('success', __('revisions.flash_cleared'));
    }

    /**
     * Ensure the resource does not have an active edit lock held by another user.
     */
    protected function ensureNotLocked(string $type, string|int $id, $user): void
    {
        $lockManager = app(EditLockManager::class);
        $lockType = ($type === 'page') ? 'pages' : $type;
        $lock = $lockManager->check($lockType, $id, $user) ?: $lockManager->check($type, $id, $user);

        if ($lock && ! ($lock['is_current_user'] ?? false)) {
            $message = __('pages.locked_by_user', ['user' => $lock['user_name'] ?? 'outro usuário']);

            abort(423, $message);
        }
    }

    /**
     * Find the model instance by uuid or id.
     */
    protected function findModel(string $class, string|int $id)
    {
        if (in_array(HasUuid::class, class_uses_recursive($class))) {
            if (is_string($id) && Str::isUuid($id)) {
                return $class::where('uuid', $id)->firstOrFail();
            }

            abort(404);
        }

        if (is_numeric($id)) {
            return $class::where('id', (int) $id)->firstOrFail();
        }

        abort(404);
    }

    /**
     * Resolve the short `type` key to [modelClass, ability]. Aborts 404
     * on anything not in the whitelist so attackers can't fish.
     */
    protected function resolve(string $type): array
    {
        $resources = Hook::filter('revisions.resources', $this->resources);

        if (! isset($resources[$type])) {
            abort(404);
        }

        $resource = $resources[$type];

        return [$resource['class'], $resource['ability']];
    }
}
