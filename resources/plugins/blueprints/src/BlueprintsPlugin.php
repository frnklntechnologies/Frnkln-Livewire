<?php

namespace Plugins\Blueprints;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class BlueprintsPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'blueprints';
    }

    public function getName(): string
    {
        return 'Blueprints';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Blueprints plugin for Frnkln entities and modules.';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('blueprints_settings')
                    ->setTitle('blueprints::blueprints.settings.title')
                    ->setDescription('blueprints::blueprints.settings.description')
                    ->setIcon('IconLayoutCards')
                    ->setRoute('settings.blueprints')
                    ->setPermission('blueprints.edit')
                    ->setPriority(90)
                );
            }
        } catch (\Throwable) {
            // Failsafe
        }
    }

    public function register(): void
    {
        // Register services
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
        return config('blueprints.permissions', [
            'view',
            'create',
            'edit',
            'delete',
            'settings.view',
        ]);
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
        return 'blueprints';
    }
}
