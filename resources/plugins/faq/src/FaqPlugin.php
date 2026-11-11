<?php

namespace Plugins\Faq;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class FaqPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'faq';
    }

    public function getName(): string
    {
        return 'FAQs';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Frequently Asked Questions with categories and builder block';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('faq_settings')
                    ->setTitle('FAQs')
                    ->setDescription('Manage questions, answers, and categories')
                    ->setIcon('HelpSquareIcon')
                    ->setRoute('faq.items.index')
                    ->setPermission('faq.items.view')
                    ->setPriority(75)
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

        return ['categories.view', 'categories.create', 'categories.edit', 'categories.delete', 'items.view', 'items.create', 'items.edit', 'items.delete'];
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
        return 'faq';
    }
}
