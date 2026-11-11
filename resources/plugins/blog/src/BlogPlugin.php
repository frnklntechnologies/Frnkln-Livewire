<?php

namespace Plugins\Blog;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class BlogPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'blog';
    }

    public function getName(): string
    {
        return 'Blog';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Featured blog system with posts, networking, categories and tags.';
    }

    public function getDependencies(): array
    {
        return ['media-manager'];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('blog_settings')
                    ->setTitle('blog::blog.settings_title')
                    ->setDescription('blog::blog.settings_description')
                    ->setIcon('IconNews')
                    ->setRoute('settings.blog')
                    ->setPermission('blog.settings.edit')
                    ->setPriority(50)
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
        return config('blog.permissions', []);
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
        return 'blog';
    }
}
