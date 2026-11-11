<?php

namespace Plugins\MediaManager;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class MediaManagerPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'media-manager';
    }

    public function getName(): string
    {
        return 'Media Manager';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Complete media management system with folder organization, upload, and file management';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('media', PanelSectionItem::make('media_settings')
                    ->setTitle('media::media.settings_title')
                    ->setDescription('media::media.settings_description')
                    ->setIcon('IconPhoto')
                    ->setRoute('settings.media')
                    ->setPermission('media.settings.edit')
                    ->setPriority(10)
                );
            }
        } catch (\Throwable) {
            // Failsafe
        }
    }

    public function register(): void
    {
        // Register additional services if needed
    }

    public function install(): void
    {
        $this->registerPermissions();
    }

    public function uninstall(): void
    {
        // Remove permissions and detach from roles/users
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
        return config('media-manager.permissions', []);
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
        return 'media';
    }
}
