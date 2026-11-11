<?php

namespace Plugins\Blueprints\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Blueprints\Http\Requests\SaveBlueprintRequest;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Registries\LocationRuleRegistry;
use Plugins\Blueprints\Services\BlueprintPersistenceService;
use Plugins\Blueprints\Services\BlueprintsManager;
use Plugins\Blueprints\Tables\BlueprintsTable;

class BlueprintController extends Controller
{
    use RedirectsAfterSave;

    public function __construct(
        protected BlueprintPersistenceService $persistenceService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('blueprints.view');

        return view('blueprints::index', [
            'table' => (new BlueprintsTable($request))->toArray(),
        ]);
    }

    public function create(LocationRuleRegistry $ruleRegistry, FieldTypeRegistry $typeRegistry): View
    {
        Gate::authorize('blueprints.create');

        return view('blueprints::create', [
            'locationSchema' => $ruleRegistry->exportSchema(),
            'fieldTypes' => $typeRegistry->grouped(),
        ]);
    }

    public function store(SaveBlueprintRequest $request): RedirectResponse
    {
        Gate::authorize('blueprints.create');

        $blueprint = $this->persistenceService->create($request->validated());
        $adminDir = Helpers::adminPrefix();

        try {
            $user = $request->user();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.created',
                    title: __('blueprints::blueprints.notifications.created_title'),
                    message: __('blueprints::blueprints.notifications.created_message', ['name' => $blueprint->title, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'CustomFieldIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blueprints/{$blueprint->uuid}/edit",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    entityId: $blueprint->id,
                    data: ['blueprint_id' => $blueprint->id, 'blueprint_title' => $blueprint->title]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return $this->redirectAfterSave($request, route('blueprints.index'), route('blueprints.edit', $blueprint))->with('success', __('blueprints::blueprints.messages.created'));
    }

    public function edit(Blueprint $blueprint, LocationRuleRegistry $ruleRegistry, FieldTypeRegistry $typeRegistry): View
    {
        Gate::authorize('blueprints.edit');

        return view('blueprints::edit', [
            'blueprint' => $this->persistenceService->formatForEdit($blueprint),
            'locationSchema' => $ruleRegistry->exportSchema(),
            'fieldTypes' => $typeRegistry->grouped(),
        ]);
    }

    public function update(SaveBlueprintRequest $request, Blueprint $blueprint): RedirectResponse
    {
        Gate::authorize('blueprints.edit');

        $this->persistenceService->update($blueprint, $request->validated());
        $adminDir = Helpers::adminPrefix();

        try {
            $user = $request->user();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.updated',
                    title: __('blueprints::blueprints.notifications.updated_title'),
                    message: __('blueprints::blueprints.notifications.updated_message', ['name' => $blueprint->title, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'CustomFieldIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blueprints/{$blueprint->uuid}/edit",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    entityId: $blueprint->id,
                    data: ['blueprint_id' => $blueprint->id, 'blueprint_title' => $blueprint->title]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return $this->redirectAfterSave($request, route('blueprints.index'), route('blueprints.edit', $blueprint))->with('success', __('blueprints::blueprints.messages.updated'));
    }

    public function destroy(Blueprint $blueprint): RedirectResponse
    {
        Gate::authorize('blueprints.delete');

        $blueprintTitle = $blueprint->title;
        $blueprintId = $blueprint->id;

        $this->persistenceService->deleteMany([$blueprint]);

        $adminDir = Helpers::adminPrefix();

        try {
            $user = request()->user();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.deleted',
                    title: __('blueprints::blueprints.notifications.deleted_title'),
                    message: __('blueprints::blueprints.notifications.deleted_message', ['name' => $blueprintTitle, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/blueprints",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    entityId: $blueprintId,
                    data: ['blueprint_id' => $blueprintId, 'blueprint_title' => $blueprintTitle]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect("/{$adminDir}/blueprints")->with('success', __('blueprints::blueprints.messages.deleted'));
    }

    public function toggleActive(Blueprint $blueprint): RedirectResponse
    {
        Gate::authorize('blueprints.edit');

        $blueprint->status = $blueprint->status === 'active' ? 'draft' : 'active';
        $blueprint->save();

        app(BlueprintsManager::class)->clearCache();

        $adminDir = Helpers::adminPrefix();

        try {
            $user = request()->user();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.status_updated',
                    title: __('blueprints::blueprints.notifications.status_updated_title'),
                    message: __('blueprints::blueprints.notifications.status_updated_message', [
                        'name' => $blueprint->title,
                        'status' => $blueprint->status === 'active' ? __('blueprints::blueprints.status.active') : __('blueprints::blueprints.status.draft'),
                        'user' => $user?->name ?? 'Usuário',
                    ]),
                    icon: 'CustomFieldIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blueprints",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    entityId: $blueprint->id,
                    data: ['blueprint_id' => $blueprint->id, 'blueprint_title' => $blueprint->title, 'status' => $blueprint->status]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return back()->with('success', __('blueprints::blueprints.messages.status_updated'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('blueprints.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        $ids = (array) $validated['ids'];
        if (empty($ids)) {
            return redirect()->back();
        }

        $blueprints = Blueprint::byIdentifiers($ids)->get();
        $count = $blueprints->count();

        if ($count === 0) {
            return redirect()->back();
        }

        $this->persistenceService->deleteMany($blueprints);

        $adminDir = Helpers::adminPrefix();

        try {
            $user = $request->user();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.bulk_deleted',
                    title: __('blueprints::blueprints.notifications.bulk_deleted_title') ?: 'Blueprints excluídos',
                    message: __('blueprints::blueprints.notifications.bulk_deleted_message', [
                        'count' => $count,
                        'user' => $user?->name ?? 'Usuário',
                    ]) ?: "{$count} blueprint(s) excluído(s) por ".($user?->name ?? 'Usuário').'.',
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/blueprints",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect("/{$adminDir}/blueprints")->with('success', __('blueprints::blueprints.messages.bulk_deleted', ['count' => $count]));
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('blueprints.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'status' => 'required|in:active,draft',
        ]);

        $ids = (array) $validated['ids'];
        if (empty($ids)) {
            return redirect()->back();
        }

        $blueprints = Blueprint::byIdentifiers($ids)->get();
        $count = $blueprints->count();

        if ($count === 0) {
            return redirect()->back();
        }

        foreach ($blueprints as $blueprint) {
            $blueprint->status = $validated['status'];
            $blueprint->save();
        }

        app(BlueprintsManager::class)->clearCache();

        $adminDir = Helpers::adminPrefix();

        try {
            $user = $request->user();
            $statusLabel = $validated['status'] === 'active'
                ? __('blueprints::blueprints.status.active')
                : __('blueprints::blueprints.status.draft');

            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blueprints.bulk_status',
                    title: __('blueprints::blueprints.notifications.bulk_status_title') ?: 'Status de blueprints atualizado',
                    message: __('blueprints::blueprints.notifications.bulk_status_message', [
                        'count' => $count,
                        'status' => $statusLabel,
                        'user' => $user?->name ?? 'Usuário',
                    ]) ?: "Status de {$count} blueprint(s) alterado para {$statusLabel} por ".($user?->name ?? 'Usuário').'.',
                    icon: 'IconCheck',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blueprints",
                    plugin: 'blueprints',
                    entityType: Blueprint::class,
                    data: ['count' => $count, 'status' => $validated['status']]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect("/{$adminDir}/blueprints")->with('success', __('blueprints::blueprints.messages.bulk_status_updated', ['count' => $count]));
    }
}
