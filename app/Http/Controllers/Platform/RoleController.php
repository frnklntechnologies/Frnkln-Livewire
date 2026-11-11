<?php

namespace App\Http\Controllers\Platform;

use App\Auth\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreRoleRequest;
use App\Http\Requests\Platform\UpdateRoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use App\Tables\RolesTable;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RoleController extends Controller
{
    use RedirectsAfterSave;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('roles.view');

        return view('dashboard::pages.platform.roles.index', [
            'table' => (new RolesTable($request))->toArray(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('roles.create');

        return view('dashboard::pages.platform.roles.create', [
            'availablePermissions' => $this->getAvailablePermissions(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        try {
            app(PluginManager::class)->syncPermissions();
        } catch (\Throwable $e) {
            Log::warning('Could not sync plugin permissions in RoleController: '.$e->getMessage());
        }

        $validated = $request->validated();

        if (in_array($validated['name'], ['Super Admin', 'Admin'], true) && ! $request->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            return back()->withInput()->with('error', __('platform.flash_role_protected'));
        }

        if (! empty($validated['permissions']) && ! $request->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            $validated['permissions'] = array_values(array_filter(
                $validated['permissions'],
                fn (string $perm) => $request->user()->can($perm)
            ));
        }

        // Administrative roles can never be the default role granted on self sign-up.
        if (in_array($validated['name'], CreateNewUser::ADMIN_ROLES, true)) {
            $validated['is_default'] = false;
        }

        try {
            $role = DB::transaction(function () use ($validated): Role {
                // If this role is set as default, unset all other default roles
                if ($validated['is_default'] ?? false) {
                    Role::where('is_default', true)->update(['is_default' => false]);
                }

                $role = Role::create([
                    'name' => $validated['name'],
                    'guard_name' => 'web',
                    'description' => $validated['description'] ?? null,
                    'is_default' => $validated['is_default'] ?? false,
                ]);

                if (! empty($validated['permissions'])) {
                    $role->syncPermissions($validated['permissions']);
                }

                return $role;
            });

            $this->notifyRoleEvent($request->user(), 'system.role.created', $role, 'notifications.events.role_created');

            return $this->redirectAfterSave($request, route('roles.index'), route('roles.edit', $role))
                ->with('success', __('platform.flash_role_created'));
        } catch (\Throwable $e) {
            Log::error('Error creating role: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()
                ->withInput()
                ->with('error', __('platform.flash_role_create_error'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): View
    {
        $this->authorize('roles.edit');

        $role->load('permissions');

        return view('dashboard::pages.platform.roles.edit', [
            'role' => [
                'id' => $role->uuid ?: $role->id,
                'uuid' => $role->uuid,
                'name' => $role->name,
                'description' => $role->description,
                'is_default' => $role->is_default,
                'permissions' => $role->permissions->pluck('name'),
            ],
            'availablePermissions' => $this->getAvailablePermissions(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        try {
            app(PluginManager::class)->syncPermissions();
        } catch (\Throwable $e) {
            Log::warning('Could not sync plugin permissions in RoleController: '.$e->getMessage());
        }

        $validated = $request->validated();

        // Prevent non-admins from editing role 1 / system admin roles, and prevent renaming root role
        if ($role->id === 1 || in_array($role->name, ['Super Admin', 'Admin'], true)) {
            if (! $request->user()->hasAnyRole(['Super Admin', 'Admin'])) {
                return back()->with('error', __('platform.flash_role_protected'));
            }

            if ($validated['name'] !== $role->name) {
                return back()->with('error', __('platform.flash_role_cannot_rename_root'));
            }
        } elseif (in_array($validated['name'], ['Super Admin', 'Admin'], true) && ! $request->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            return back()->withInput()->with('error', __('platform.flash_role_protected'));
        }

        if (! empty($validated['permissions']) && ! $request->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            $existingRolePerms = $role->permissions()->pluck('name')->all();
            $validated['permissions'] = array_values(array_filter(
                $validated['permissions'],
                fn (string $perm) => in_array($perm, $existingRolePerms, true) || $request->user()->can($perm)
            ));
        }

        // Administrative roles can never be the default role granted on self sign-up.
        if (in_array($validated['name'], CreateNewUser::ADMIN_ROLES, true) || in_array($role->name, CreateNewUser::ADMIN_ROLES, true)) {
            $validated['is_default'] = false;
        }

        try {
            DB::transaction(function () use ($validated, $role): void {
                // If this role is set as default, unset all other default roles
                if ($validated['is_default'] ?? false) {
                    Role::where('id', '!=', $role->id)
                        ->where('is_default', true)
                        ->update(['is_default' => false]);
                }

                $role->update([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'is_default' => $validated['is_default'] ?? false,
                ]);

                // Only update permissions if the permissions field is present in the request
                if (array_key_exists('permissions', $validated)) {
                    $role->syncPermissions($validated['permissions'] ?? []);
                }
            });

            $this->notifyRoleEvent($request->user(), 'system.role.updated', $role, 'notifications.events.role_updated');

            return $this->redirectAfterSave($request, route('roles.index'), route('roles.edit', $role))
                ->with('success', __('platform.flash_role_updated'));
        } catch (\Throwable $e) {
            Log::error('Error updating role: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()
                ->withInput()
                ->with('error', __('platform.flash_role_update_error'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('roles.delete');

        if ($role->id === 1 || in_array($role->name, ['Super Admin', 'Admin'], true)) {
            return back()->with('error', __('platform.flash_role_delete_protected'));
        }

        // Prevent deletion of default role if it has users and no other default exists
        if ($role->is_default && $role->users()->exists()) {
            return back()->with('error', __('platform.flash_role_delete_default'));
        }

        $roleName = $role->name;
        $roleId = $role->id;

        try {
            DB::transaction(function () use ($role): void {
                // Check if role has users
                if ($role->users()->exists()) {
                    $defaultRole = $this->getDefaultRole();

                    if (! $defaultRole || $defaultRole->id === $role->id) {
                        throw new \RuntimeException(__('platform.flash_role_delete_default'));
                    }

                    // Reassign users to default role
                    $this->reassignUsersToRole($role->users, $defaultRole);
                }

                $role->delete();
            });

            $this->notifyRoleDeleted(request()->user(), $roleId, $roleName);

            return redirect()
                ->route('roles.index')
                ->with('success', __('platform.flash_role_deleted'));
        } catch (\Throwable $e) {
            Log::error('Error deleting role: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', $e instanceof \RuntimeException ? $e->getMessage() : __('platform.flash_role_delete_error'));
        }
    }

    /**
     * Remove the specified resources from storage.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->authorize('roles.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        try {
            $defaultRole = $this->getDefaultRole();
            $result = DB::transaction(fn (): array => $this->processBulkDeletion($validated['ids'], $defaultRole));

            $message = __('platform.flash_roles_deleted', ['count' => $result['success']]);
            if ($result['errors'] > 0) {
                $message .= ' '.__('platform.flash_roles_delete_skipped', ['count' => $result['errors']]);
            }

            return redirect()
                ->route('roles.index')
                ->with($result['errors'] > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            Log::error('Error bulk deleting roles: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', __('platform.flash_roles_delete_error'));
        }
    }

    /**
     * Get the default role
     */
    protected function getDefaultRole(): ?Role
    {
        return Role::where('is_default', true)->first();
    }

    /**
     * Reassign users from one role to another
     */
    protected function reassignUsersToRole($users, Role $targetRole): void
    {
        foreach ($users as $user) {
            $user->syncRoles([$targetRole]);
        }
    }

    /**
     * Check if a role can be deleted
     */
    protected function canDeleteRole(Role $role, ?Role $defaultRole): bool
    {
        // Cannot delete role ID 1 or root administrative roles (Super Admin / Admin)
        if ($role->id === 1 || in_array($role->name, ['Super Admin', 'Admin'], true)) {
            return false;
        }

        // Cannot delete default role if it has users
        if ($role->is_default && $role->users()->exists()) {
            return false;
        }

        // Cannot delete role with users if no default role exists for reassignment
        if ($role->users()->exists() && ! $defaultRole) {
            return false;
        }

        // Cannot delete role if it IS the default role being used for reassignment
        if ($defaultRole && $defaultRole->id === $role->id) {
            return false;
        }

        return true;
    }

    /**
     * Process bulk deletion of roles
     */
    protected function processBulkDeletion(array $ids, ?Role $defaultRole): array
    {
        $successCount = 0;
        $errorCount = 0;

        foreach ($ids as $id) {
            $role = Role::findByIdentifier($id);

            if (! $role) {
                continue;
            }

            if (! $this->canDeleteRole($role, $defaultRole)) {
                $errorCount++;

                continue;
            }

            // Reassign users if needed
            if ($role->users()->exists() && $defaultRole) {
                $this->reassignUsersToRole($role->users, $defaultRole);
            }

            $role->delete();
            $successCount++;
        }

        return [
            'success' => $successCount,
            'errors' => $errorCount,
        ];
    }

    /**
     * Get available permissions from plugin manager
     */
    protected function getAvailablePermissions(): array
    {
        try {
            $pluginManager = app(PluginManager::class);
            $pluginManager->syncPermissions();

            return $pluginManager->getPermissions();
        } catch (\Throwable $e) {
            Log::error('Error getting available permissions: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return [];
        }
    }

    /**
     * Dispatches notification for role lifecycle events.
     */
    private function notifyRoleEvent(?User $actor, string $type, Role $role, string $langKey): void
    {
        try {
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $actor,
                NotificationData::make(
                    userId: 0,
                    type: $type,
                    title: __("{$langKey}.title"),
                    message: __("{$langKey}.message", ['name' => $role->name, 'user' => $actor?->name ?? 'Usuário']),
                    icon: $type === 'system.role.created' ? 'IconShieldPlus' : 'IconShieldCheck',
                    level: 'info',
                    actionUrl: "/{$adminDir}/platform/roles/{$role->id}/edit",
                    plugin: 'core',
                    entityType: Role::class,
                    entityId: $role->id,
                    data: ['role_id' => $role->id, 'role_name' => $role->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }

    /**
     * Dispatches notification for role deletion.
     */
    private function notifyRoleDeleted(?User $actor, int $roleId, string $roleName): void
    {
        try {
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $actor,
                NotificationData::make(
                    userId: 0,
                    type: 'system.role.deleted',
                    title: __('notifications.events.role_deleted.title'),
                    message: __('notifications.events.role_deleted.message', ['name' => $roleName, 'user' => $actor?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/platform/roles",
                    plugin: 'core',
                    entityType: Role::class,
                    entityId: $roleId,
                    data: ['role_id' => $roleId, 'role_name' => $roleName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }
    }
}
