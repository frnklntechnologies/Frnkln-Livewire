<?php

namespace Plugins\Contacts;

use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class ContactsPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'contacts';
    }

    public function getName(): string
    {
        return 'Contacts';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Sistema completo de formulario de contato com shortcode, gestao de mensagens, respostas e notas privadas.';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        try {
            if (class_exists(PanelSection::class) && class_exists(PanelSectionItem::class)) {
                PanelSection::registerItem('system', PanelSectionItem::make('contacts_settings')
                    ->setTitle('contacts::contacts.settings_title')
                    ->setDescription('contacts::contacts.settings_description')
                    ->setIcon('IconMail')
                    ->setRoute('settings.contacts')
                    ->setPermission('contacts.settings.edit')
                    ->setPriority(70)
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
        return 'contacts';
    }
}
