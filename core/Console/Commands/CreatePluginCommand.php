<?php

namespace Frnkln\Console\Commands;

use Frnkln\Plugins\PluginManifest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CreatePluginCommand extends Command
{
    protected $signature = 'frnkln:plugin:create {name} {--description=} {--author=}';

    protected $aliases = ['plugin:create', 'cms:plugin:create'];

    protected $description = 'Create a new CMS plugin with complete architecture scaffolding';

    public function handle(PluginManifest $pluginManifest)
    {
        $name = $this->argument('name');
        $studlyName = Str::studly($name);
        $kebabName = Str::kebab($name);

        $pluginPath = resource_path('plugins/'.$kebabName);

        if (File::exists($pluginPath)) {
            $this->error("Plugin [{$name}] already exists at {$pluginPath}.");

            return 1;
        }

        $description = $this->option('description') ?: "{$studlyName} plugin";
        $author = $this->option('author') ?: 'Frnkln Technologies';

        // Create directory structure
        File::makeDirectory($pluginPath, 0755, true);
        File::makeDirectory($pluginPath.'/config', 0755, true);
        File::makeDirectory($pluginPath.'/database/migrations', 0755, true);
        File::makeDirectory($pluginPath.'/database/seeders', 0755, true);
        File::makeDirectory($pluginPath.'/public', 0755, true);
        File::makeDirectory($pluginPath.'/resources/lang/en', 0755, true);
        File::makeDirectory($pluginPath.'/resources/lang/pt_BR', 0755, true);
        File::makeDirectory($pluginPath.'/resources/views', 0755, true);
        File::makeDirectory($pluginPath.'/routes', 0755, true);
        File::makeDirectory($pluginPath.'/src', 0755, true);
        File::makeDirectory($pluginPath.'/src/Http/Controllers', 0755, true);
        File::makeDirectory($pluginPath.'/src/Models', 0755, true);
        File::makeDirectory($pluginPath.'/src/Providers', 0755, true);
        File::makeDirectory($pluginPath.'/src/Tables', 0755, true);
        File::makeDirectory($pluginPath.'/src/Forms', 0755, true);

        File::put($pluginPath.'/public/.gitkeep', '');

        // 1. plugin.json
        $manifest = [
            'id' => $kebabName,
            'name' => $studlyName,
            'icon' => 'IconPuzzle',
            'description' => $description,
            'version' => '1.0.0',
            'author' => $author,
            'provider' => "Plugins\\{$studlyName}\\Providers\\{$studlyName}ServiceProvider",
            'class' => "Plugins\\{$studlyName}\\{$studlyName}Plugin",
            'dependencies' => [],
            'permissions_namespace' => $kebabName,
        ];
        File::put($pluginPath.'/plugin.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // 2. Main Plugin Class (src/{StudlyName}Plugin.php)
        $pluginClassContent = <<<PHP
<?php

namespace Plugins\\{$studlyName};

use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Spatie\Permission\Models\Permission;

class {$studlyName}Plugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return '{$kebabName}';
    }

    public function getName(): string
    {
        return '{$studlyName}';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return '{$description}';
    }

    public function getDependencies(): array
    {
        return [];
    }

    public function boot(): void
    {
        // Plugin boot logic
    }

    public function register(): void
    {
        // Plugin register logic
    }

    public function install(): void
    {
        \$this->registerPermissions();
    }

    public function uninstall(): void
    {
        \$namespace = \$this->getPermissionNamespace();
        \$permissions = Permission::where('name', 'like', "{\$namespace}.%")->get();
        foreach (\$permissions as \$permission) {
            \$permission->roles()->detach();
            \$permission->users()->detach();
            \$permission->delete();
        }
        app(\\Spatie\\Permission\\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function getPermissions(): array
    {
        \$configPath = __DIR__.'/../config/permissions.php';
        if (file_exists(\$configPath)) {
            return require \$configPath;
        }

        return ['view', 'create', 'edit', 'delete'];
    }

    public function registerPermissions(): void
    {
        \$namespace = \$this->getPermissionNamespace();
        \$permissions = \$this->getPermissions();

        foreach (\$permissions as \$permission) {
            Permission::firstOrCreate([
                'name' => "{\$namespace}.{\$permission}",
                'guard_name' => 'web',
            ]);
        }
    }

    public function getPermissionNamespace(): string
    {
        return '{$kebabName}';
    }
}
PHP;
        File::put($pluginPath."/src/{$studlyName}Plugin.php", $pluginClassContent);

        // 3. Service Provider (src/Providers/{StudlyName}ServiceProvider.php)
        $providerContent = <<<PHP
<?php

namespace Plugins\\{$studlyName}\\Providers;

use Illuminate\Support\ServiceProvider;

class {$studlyName}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \$this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        \$this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        \$this->loadViewsFrom(__DIR__.'/../../resources/views', '{$kebabName}');
        \$this->loadTranslationsFrom(__DIR__.'/../../resources/lang', '{$kebabName}');
    }
}
PHP;
        File::put($pluginPath."/src/Providers/{$studlyName}ServiceProvider.php", $providerContent);

        // 4. config/permissions.php
        $permissionsContent = <<<'PHP'
<?php

return [
    'view',
    'create',
    'edit',
    'delete',
];
PHP;
        File::put($pluginPath.'/config/permissions.php', $permissionsContent);

        // 5. config/menu.php
        $menuContent = <<<PHP
<?php

return [
    'id' => '{$kebabName}',
    'name' => '{$studlyName}',
    'icon' => 'Puzzle',
    'route' => '{$kebabName}.index',
    'permission' => '{$kebabName}.view',
    'order' => 50,
];
PHP;
        File::put($pluginPath.'/config/menu.php', $menuContent);

        // 6. config/settings.php
        $settingsContent = <<<PHP
<?php

return [
    [
        'title' => '{$studlyName}',
        'description' => 'Configurações do plugin {$studlyName}',
        'route' => 'settings.{$kebabName}',
        'icon' => 'Puzzle',
        'permission' => '{$kebabName}.settings.view',
    ],
];
PHP;
        File::put($pluginPath.'/config/settings.php', $settingsContent);

        // 7. routes/web.php
        $routesContent = <<<PHP
<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])
    ->prefix(Helpers::adminPrefix().'/{$kebabName}')
    ->name('{$kebabName}.')
    ->group(function () {
        // Define plugin routes here
    });
PHP;
        File::put($pluginPath.'/routes/web.php', $routesContent);

        // 8. Lang files
        $langPtContent = <<<PHP
<?php

return [
    'name' => '{$studlyName}',
    'title' => 'Plugin {$studlyName}',
];
PHP;
        File::put($pluginPath."/resources/lang/pt_BR/{$kebabName}.php", $langPtContent);

        $langEnContent = <<<PHP
<?php

return [
    'name' => '{$studlyName}',
    'title' => '{$studlyName} Plugin',
];
PHP;
        File::put($pluginPath."/resources/lang/en/{$kebabName}.php", $langEnContent);

        // 9. database/seeders/{StudlyName}DatabaseSeeder.php
        $seederContent = <<<PHP
<?php

namespace Plugins\\{$studlyName}\\Database\\Seeders;

use Illuminate\Database\Seeder;

class {$studlyName}DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed default data for {$studlyName}
    }
}
PHP;
        File::put($pluginPath."/database/seeders/{$studlyName}DatabaseSeeder.php", $seederContent);

        // 10. config/settings_schema.json
        $schemaContent = <<<JSON
{
    "title": "Configurações do {$studlyName}",
    "description": "Gerencie as configurações e preferências do plugin {$studlyName}.",
    "sections": [
        {
            "name": "general",
            "title": "Geral",
            "description": "Configurações principais do plugin",
            "fields": [
                {
                    "name": "enabled",
                    "label": "Ativo",
                    "type": "toggle",
                    "default": true
                }
            ]
        }
    ]
}
JSON;
        File::put($pluginPath.'/config/settings_schema.json', $schemaContent);

        // Rebuild manifest cache so the new plugin is recognized immediately
        $pluginManifest->rebuild();

        $this->info("Plugin [{$studlyName}] created successfully at {$pluginPath}");

        return 0;
    }
}
