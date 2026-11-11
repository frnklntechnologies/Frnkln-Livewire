<?php

namespace Frnkln\Plugins\Services;

use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PluginPermissionManager
{
    /**
     * Get core system permission groups.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCorePermissions(): array
    {
        return [
            [
                'id' => 'cms',
                'label' => 'Plugins',
                'permissions' => [],
            ],
            [
                'id' => 'system',
                'label' => 'Platform',
                'permissions' => [
                    ['id' => 'pages', 'label' => 'Pages', 'items' => ['pages.view', 'pages.create', 'pages.edit', 'pages.delete']],
                    ['id' => 'kanban', 'label' => 'Kanban', 'items' => ['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']],
                    ['id' => 'menus', 'label' => 'Menus', 'items' => ['menus.view', 'menus.create', 'menus.edit', 'menus.delete']],
                    ['id' => 'analytics', 'label' => 'Analytics', 'items' => ['analytics.view']],
                    ['id' => 'users', 'label' => 'Users', 'items' => ['users.view', 'users.create', 'users.edit', 'users.delete']],
                    ['id' => 'roles', 'label' => 'Roles', 'items' => ['roles.view', 'roles.create', 'roles.edit', 'roles.delete']],
                    ['id' => 'audit_logs', 'label' => 'Audit Logs', 'items' => ['audit_logs.view', 'audit_logs.manage']],
                    ['id' => 'maintenance', 'label' => 'Maintenance Mode', 'items' => ['maintenance.manage']],
                    ['id' => 'cronjob', 'label' => 'Cronjob', 'items' => ['cronjob.manage']],
                    ['id' => 'cleanup', 'label' => 'Cleanup System', 'items' => ['cleanup.manage']],
                ],
            ],
            [
                'id' => 'settings',
                'label' => 'Settings',
                'permissions' => [
                    [
                        'id' => 'general_settings',
                        'label' => 'General Settings',
                        'items' => ['settings.general', 'settings.dashboard_customize', 'settings.mail', 'settings.theme', 'settings.website_tracking', 'settings.google_analytics', 'settings.captcha', 'settings.social_login', 'settings.custom_code', 'settings.api_key'],
                    ],
                    [
                        'id' => 'plugins',
                        'label' => 'Plugins',
                        'items' => ['plugins.view', 'plugins.manage', 'plugins.uninstall'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Sync permissions for a single plugin or all enabled plugins (and core).
     *
     * @param  array<string, array<string, mixed>>  $plugins
     */
    public function syncPermissions(?string $pluginId, array $plugins, bool $syncCore = true): void
    {
        if ($pluginId === null && $syncCore) {
            $coreGroups = $this->getCorePermissions();
            foreach ($coreGroups as $group) {
                if (isset($group['permissions'])) {
                    foreach ($group['permissions'] as $subGroup) {
                        if (isset($subGroup['items'])) {
                            foreach ($subGroup['items'] as $permission) {
                                Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
                            }
                        }
                    }
                }
            }
        }

        foreach ($plugins as $plugin) {
            if (! $plugin) {
                continue;
            }

            $manifest = $plugin['manifest'];
            $configPath = $plugin['path'].'/config/permissions.php';

            if (File::exists($configPath)) {
                $permissions = require $configPath;

                if (is_array($permissions) && ! empty($permissions)) {
                    $namespace = $manifest['permissions_namespace'] ?? $manifest['id'];
                    $permissionList = array_is_list($permissions) ? $permissions : array_keys($permissions);

                    foreach ($permissionList as $permission) {
                        $clean = str_starts_with($permission, $namespace.'.')
                            ? substr($permission, strlen($namespace) + 1)
                            : $permission;
                        $name = $namespace.'.'.$clean;
                        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                    }
                }
            }
        }
    }

    /**
     * Delete all permissions belonging to a plugin namespace, detaching from all roles and users.
     *
     * Called during plugin deletion to clean up Spatie permission records.
     */
    public function deletePermissions(string $namespace): void
    {
        $permissions = Permission::where('name', 'like', $namespace.'.%')->get();

        foreach ($permissions as $permission) {
            $permission->roles()->detach();
            $permission->users()->detach();
            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Aggregate all core and plugin permissions for role management UI.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<int, array<string, mixed>>
     */
    public function getPermissions(array $enabledPlugins): array
    {
        $groups = $this->getCorePermissions();

        foreach ($enabledPlugins as $plugin) {
            $manifest = $plugin['manifest'];
            $configPath = $plugin['path'].'/config/permissions.php';

            if (File::exists($configPath)) {
                $permissions = require $configPath;

                if (is_array($permissions) && ! empty($permissions)) {
                    $namespace = $manifest['permissions_namespace'] ?? $manifest['id'];
                    $permissionList = array_is_list($permissions) ? $permissions : array_keys($permissions);
                    $cleanedPermissions = array_map(function ($perm) use ($namespace) {
                        return str_starts_with($perm, $namespace.'.') ? substr($perm, strlen($namespace) + 1) : $perm;
                    }, $permissionList);

                    $groupedPermissions = $this->groupPluginPermissions($manifest['id'], $cleanedPermissions, $namespace);

                    if ($groupedPermissions) {
                        $groups[0]['permissions'][] = [
                            'id' => $manifest['id'],
                            'label' => $manifest['name'] ?? ucfirst($manifest['id']),
                            'subgroups' => array_values($groupedPermissions),
                        ];
                    } else {
                        $items = array_values(array_map(fn ($perm) => $namespace.'.'.$perm, $cleanedPermissions));
                        $groups[0]['permissions'][] = [
                            'id' => $manifest['id'],
                            'label' => $manifest['name'] ?? ucfirst($manifest['id']),
                            'items' => $items,
                        ];
                    }
                }
            }
        }

        return $groups;
    }

    /**
     * Group plugin permissions into structured subgroups if dot-notation is detected.
     *
     * @param  array<int, string>  $permissions
     * @return array<int, array<string, mixed>>|null
     */
    public function groupPluginPermissions(string $pluginId, array $permissions, string $namespace): ?array
    {
        $resourceGroups = [];
        $ungrouped = [];

        foreach ($permissions as $permission) {
            if (preg_match('/^([a-z_]+)\./', $permission, $matches)) {
                $resource = $matches[1];
                if (! isset($resourceGroups[$resource])) {
                    $resourceGroups[$resource] = [];
                }
                $resourceGroups[$resource][] = $namespace.'.'.$permission;
            } else {
                $ungrouped[] = $namespace.'.'.$permission;
            }
        }

        if (empty($resourceGroups)) {
            return null;
        }

        $subgroups = [];

        if (! empty($ungrouped)) {
            $subgroups[] = [
                'id' => $pluginId.'-general',
                'label' => 'General',
                'items' => array_values($ungrouped),
            ];
        }

        foreach ($resourceGroups as $resource => $items) {
            $subgroups[] = [
                'id' => $pluginId.'-'.$resource,
                'label' => ucfirst($resource),
                'items' => array_values($items),
            ];
        }

        return array_values($subgroups);
    }
}
