<?php

namespace Plugins\Slider;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SliderPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'slider';
    }

    public function getName(): string
    {
        return 'Slider';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Create and manage image sliders for your website.';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('slider_settings')
                    ->setTitle('slider::slider.settings_title')
                    ->setDescription('slider::slider.settings_description')
                    ->setIcon('IconSlideshow')
                    ->setRoute('settings.slider')
                    ->setPermission('slider.edit')
                    ->setPriority(80)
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
        $configPath = __DIR__.'/../config/permissions.php';
        if (file_exists($configPath)) {
            $permissions = require $configPath;
            if (is_array($permissions) && ! empty($permissions)) {
                return $permissions;
            }
        }

        return config('slider.permissions', ['view', 'create', 'edit', 'delete']);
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
        return 'slider';
    }
}
