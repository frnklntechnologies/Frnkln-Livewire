<?php

namespace Plugins\Members;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class MembersPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'members';
    }

    public function getName(): string
    {
        return 'Members';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Member management and authentication system integrated with the active theme.';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('members_settings')
                    ->setTitle('members::members.settings.title')
                    ->setDescription('members::members.settings.description')
                    ->setIcon('UsersIcon')
                    ->setRoute('settings.members')
                    ->setPermission('members.edit')
                    ->setPriority(60)
                );
            }
        } catch (\Throwable) {
            // Failsafe
        }
    }

    public function register(): void
    {
        // Plugin register logic
    }

    public function install(): void
    {
        $this->registerPermissions();
    }

    public function uninstall(): void
    {
        $namespace = $this->getPermissionNamespace();
        $permissions = Permission::where('name', 'like', "{$namespace}.%")->get();
        foreach ($permissions as $permission) {
            $permission->roles()->detach();
            $permission->users()->detach();
            $permission->delete();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function getPermissions(): array
    {
        $configPath = __DIR__.'/../config/permissions.php';
        if (file_exists($configPath)) {
            return require $configPath;
        }

        return ['view', 'create', 'edit', 'delete'];
    }

    public function registerPermissions(): void
    {
        $namespace = $this->getPermissionNamespace();
        $permissions = $this->getPermissions();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => "{$namespace}.{$permission}",
                'guard_name' => 'web',
            ]);
        }
    }

    public function getPermissionNamespace(): string
    {
        return 'members';
    }
}
