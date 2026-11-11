<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\DispatchesCrudNotifications;
use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreUserRequest;
use App\Http\Requests\Platform\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use App\Tables\UsersTable;
use Frnkln\Plugins\Facades\Hook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use DispatchesCrudNotifications, RedirectsAfterSave;

    public function __construct(private readonly UserService $userService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('users.view');

        return view('dashboard::pages.platform.users.index', [
            'table' => (new UsersTable($request))->toArray(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('users.create');

        $rolesQuery = Role::query();
        if (! $this->userService->isAdministrator(auth()->user())) {
            $rolesQuery->whereNotIn('name', ['Super Admin', 'Admin']);
        }

        return view('dashboard::pages.platform.users.create', [
            'roles' => $rolesQuery->get(['id', 'name']),
            'defaultRole' => Role::where('name', 'Moderator')->first()?->name ?? Role::first()?->name,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['role']) && in_array($validated['role'], ['Super Admin', 'Admin'], true) && ! $this->userService->isAdministrator($request->user())) {
            return back()->withInput()->with('error', __('platform.flash_cannot_modify_superadmin'));
        }

        if (! empty($validated['role']) && ! $this->canAssignRole($request->user(), $validated['role'])) {
            return back()->withInput()->with('error', __('platform.flash_role_not_assignable'));
        }

        try {
            $user = DB::transaction(function () use ($validated): User {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'is_active' => $validated['is_active'] ?? true,
                ]);

                if (! empty($validated['role'])) {
                    $user->assignRole($validated['role']);
                }

                return $user;
            });

            $this->notifyUserEvent($request->user(), 'system.user.created', $user, 'notifications.events.user_created');
            Hook::action('entity.form.saved', $user, $request);

            return $this->redirectAfterSave($request, route('users.index'), route('users.edit', $user))
                ->with('success', __('platform.flash_user_created'));
        } catch (\Throwable $e) {
            Log::error('User creation failed: '.$e->getMessage());

            return back()
                ->withInput()
                ->with('error', __('platform.flash_user_create_error'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        $this->authorize('users.edit');

        $user->load('roles');

        $rolesQuery = Role::query();
        if (! $this->userService->isAdministrator(auth()->user())) {
            $rolesQuery->whereNotIn('name', ['Super Admin', 'Admin']);
        }

        return view('dashboard::pages.platform.users.edit', [
            'user' => [
                'id' => $user->uuid ?: $user->id,
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
            ],
            'userModel' => $user,
            'roles' => $rolesQuery->get(['id', 'name']),
            'currentRole' => $user->roles->first()?->name,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        // Only the super admin may edit themselves.
        if ($this->userService->isAdministrator($user) && auth()->id() !== $user->id) {
            return back()->with('error', __('platform.flash_cannot_modify_superadmin'));
        }

        $validated = $request->validated();

        if (array_key_exists('role', $validated) && in_array($validated['role'], ['Super Admin', 'Admin'], true) && ! $this->userService->isAdministrator($request->user())) {
            return back()->withInput()->with('error', __('platform.flash_cannot_modify_superadmin'));
        }

        if (array_key_exists('role', $validated) && ! $this->userService->isAdministrator($request->user())) {
            $currentRoles = $user->getRoleNames()->all();
            $roleChanges = ($validated['role'] ?? null) !== ($currentRoles[0] ?? null) || count($currentRoles) > 1;

            // Non-admins may not change their own role, nor grant a role with permissions they do not hold.
            if ($roleChanges && ($user->is($request->user()) || (! empty($validated['role']) && ! $this->canAssignRole($request->user(), $validated['role'])))) {
                return back()->withInput()->with('error', __('platform.flash_role_not_assignable'));
            }
        }

        try {
            DB::transaction(function () use ($validated, $user): void {
                $user->name = $validated['name'];
                $user->email = $validated['email'];
                $user->phone = $validated['phone'] ?? null;

                // Prevent deactivating Super Admin
                if ($this->userService->isAdministrator($user)) {
                    $user->is_active = true;
                } else {
                    $user->is_active = $validated['is_active'] ?? true;
                }

                if (! empty($validated['password'])) {
                    $user->password = Hash::make($validated['password']);
                }

                $user->save();

                // Only update roles if the role field is present in the request
                $roleChanged = false;
                if (array_key_exists('role', $validated)) {
                    $previousRoles = $user->getRoleNames()->toArray();
                    if (! empty($validated['role'])) {
                        $user->syncRoles([$validated['role']]);
                    } else {
                        // Only clear roles if explicitly sent as empty
                        $user->syncRoles([]);
                    }
                    $roleChanged = $previousRoles !== $user->fresh()->getRoleNames()->toArray();
                }

                // Invalidate sessions if user is deactivated or role changed
                if (! $user->is_active || $roleChanged) {
                    $this->invalidateUserSessions($user->id);
                }
            });

            $this->notifyUserEvent($request->user(), 'system.user.updated', $user, 'notifications.events.user_updated');
            Hook::action('entity.form.saved', $user, $request);

            return $this->redirectAfterSave($request, route('users.index'), route('users.edit', $user))
                ->with('success', __('platform.flash_user_updated'));
        } catch (\Throwable $e) {
            Log::error('User update failed: '.$e->getMessage());

            return back()
                ->withInput()
                ->with('error', __('platform.flash_user_update_error'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('users.delete');

        if (! $this->canModifyUser($user->id)) {
            return back()->with('error', $this->getModificationErrorMessage($user->id));
        }

        $userName = $user->name;
        $userId = $user->id;

        try {
            $user->delete();

            $this->notifyAdmins(
                user: request()->user(),
                type: 'system.user.deleted',
                titleKey: 'notifications.events.user_deleted.title',
                messageKey: 'notifications.events.user_deleted.message',
                messageParams: ['name' => $userName, 'user' => request()->user()?->name ?? 'Usuário'],
                icon: 'IconTrash',
                level: 'warning',
                actionUrl: 'platform/users',
                entityType: User::class,
                entityId: $userId,
                data: ['user_id' => $userId, 'user_name' => $userName],
            );

            return redirect()
                ->route('users.index')
                ->with('success', __('platform.flash_user_deleted'));
        } catch (\Throwable $e) {
            Log::error('User deletion failed: '.$e->getMessage());

            return back()->with('error', __('platform.flash_user_delete_error'));
        }
    }

    /**
     * Remove the specified resources from storage.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->authorize('users.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        try {
            $result = DB::transaction(fn (): array => $this->processBulkOperation(
                $validated['ids'],
                fn (User $user) => $user->delete()
            ));

            if ($result['success'] > 0) {
                $this->notifyAdmins(
                    user: $request->user(),
                    type: 'system.user.bulk_deleted',
                    titleKey: 'notifications.events.user_bulk_deleted.title',
                    messageKey: 'notifications.events.user_bulk_deleted.message',
                    messageParams: ['count' => $result['success'], 'user' => $request->user()?->name ?? 'Usuário'],
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: 'platform/users',
                    entityType: User::class,
                    data: ['count' => $result['success']],
                );
            }

            $message = __('platform.flash_users_deleted', ['count' => $result['success']]);
            if ($result['errors'] > 0) {
                $message .= ' '.__('platform.flash_users_delete_skipped', ['count' => $result['errors']]);
            }

            return redirect()
                ->route('users.index')
                ->with($result['errors'] > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            Log::error('Bulk delete users failed: '.$e->getMessage());

            return back()->with('error', __('platform.flash_users_delete_error'));
        }
    }

    /**
     * Update status of multiple users
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        $this->authorize('users.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'is_active' => 'required|boolean',
        ]);

        $isActive = $validated['is_active'];

        try {
            $result = DB::transaction(fn (): array => $this->processBulkOperation(
                $validated['ids'],
                function (User $user) use ($isActive): void {
                    $user->is_active = $isActive;
                    $user->save();

                    if (! $isActive) {
                        $this->invalidateUserSessions($user->id);
                    }
                }
            ));

            $key = $isActive ? 'platform.flash_users_activated' : 'platform.flash_users_deactivated';
            $message = __($key, ['count' => $result['success']]);

            if ($result['errors'] > 0) {
                $message .= ' '.__('platform.flash_users_status_skipped', ['count' => $result['errors']]);
            }

            return redirect()
                ->route('users.index')
                ->with($result['errors'] > 0 ? 'warning' : 'success', $message);
        } catch (\Throwable $e) {
            Log::error('Bulk update status users failed: '.$e->getMessage());

            return back()->with('error', __('platform.flash_users_status_error'));
        }
    }

    /**
     * Whether the actor may grant this role: admins may grant any role; everyone else only roles
     * whose permissions they already hold (same rule RoleController applies to permissions).
     */
    protected function canAssignRole(User $actor, string $roleName): bool
    {
        if ($this->userService->isAdministrator($actor)) {
            return true;
        }

        $role = Role::findByName($roleName, 'web');

        return $role->permissions->every(fn ($permission): bool => $actor->can($permission->name));
    }

    /**
     * Check if a user can be modified (not self, not super admin).
     */
    protected function canModifyUser($user): bool
    {
        $resolvedUser = $user instanceof User ? $user : User::findByIdentifier($user);

        if (! $resolvedUser) {
            return false;
        }

        if ($resolvedUser->id === 1 || $resolvedUser->id === auth()->id()) {
            return false;
        }

        return ! $this->userService->isAdministrator($resolvedUser);
    }

    /**
     * Get error message for users that cannot be modified.
     */
    protected function getModificationErrorMessage($user): string
    {
        $userId = $user instanceof User ? $user->id : $user;
        if ($userId === auth()->id() || (is_string($userId) && auth()->user()?->uuid === $userId)) {
            return __('platform.flash_cannot_modify_self');
        }

        return __('platform.flash_cannot_modify_superadmin');
    }

    /**
     * Process bulk operations on users
     */
    protected function processBulkOperation(array $ids, callable $operation): array
    {
        $successCount = 0;
        $errorCount = 0;

        foreach ($ids as $id) {
            $user = User::findByIdentifier($id);

            if (! $user) {
                continue;
            }

            if (! $this->canModifyUser($user)) {
                $errorCount++;

                continue;
            }

            $operation($user);
            $successCount++;
        }

        return [
            'success' => $successCount,
            'errors' => $errorCount,
        ];
    }

    /**
     * Invalidate all sessions for a user
     */
    protected function invalidateUserSessions(int $userId): void
    {
        $sessionTable = config('session.table', 'sessions');
        $connection = config('session.connection');

        if (Schema::connection($connection)->hasTable($sessionTable)) {
            DB::connection($connection)->table($sessionTable)->where('user_id', $userId)->delete();
        }
    }

    /**
     * Reset the user's password and send email.
     */
    public function resetPassword(User $user): RedirectResponse
    {
        $this->authorize('users.edit');

        if (! $this->canModifyUser($user->id)) {
            return back()->with('error', $this->getModificationErrorMessage($user->id));
        }

        try {
            $this->userService->resetPassword($user);
            $this->invalidateUserSessions($user->id);

            return back()->with('success', __('platform.flash_password_reset'));
        } catch (\Throwable $e) {
            Log::error('Password reset error: '.$e->getMessage());

            return back()->with('error', __('platform.flash_password_reset_error'));
        }
    }

    /**
     * Dispatches notification for user lifecycle events.
     */
    private function notifyUserEvent(?User $actor, string $type, User $user, string $langKey): void
    {
        $this->notifyAdmins(
            user: $actor,
            type: $type,
            titleKey: "{$langKey}.title",
            messageKey: "{$langKey}.message",
            messageParams: ['name' => $user->name, 'user' => $actor?->name ?? 'Usuário'],
            icon: $type === 'system.user.created' ? 'IconUserPlus' : 'IconUserCheck',
            actionUrl: "platform/users/{$user->id}/edit",
            entityType: User::class,
            entityId: $user->id,
            data: ['user_id' => $user->id, 'user_name' => $user->name],
        );
    }
}
