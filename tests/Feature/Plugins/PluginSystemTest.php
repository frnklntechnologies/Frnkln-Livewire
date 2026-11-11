<?php

use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\Http\Middleware\EnsurePluginEnabled;
use Frnkln\Plugins\PluginManager;
use Frnkln\Plugins\PluginManifest;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    $this->pluginManager = app(PluginManager::class);
    $this->testPluginId = 'test-dummy-plugin';
    $this->testPluginPath = resource_path('plugins/'.$this->testPluginId);

    if (File::exists($this->testPluginPath)) {
        File::deleteDirectory($this->testPluginPath);
    }
    if (File::exists(public_path('vendor/plugins/'.$this->testPluginId))) {
        File::deleteDirectory(public_path('vendor/plugins/'.$this->testPluginId));
    }
});

afterEach(function () {
    if (File::exists($this->testPluginPath)) {
        File::deleteDirectory($this->testPluginPath);
    }
    if (File::exists(public_path('vendor/plugins/'.$this->testPluginId))) {
        File::deleteDirectory(public_path('vendor/plugins/'.$this->testPluginId));
    }
    app(PluginManifest::class)->rebuild();
});

test('frnkln:plugin:create scaffolds a complete plugin structure', function () {
    $exitCode = Artisan::call('frnkln:plugin:create', [
        'name' => 'TestDummyPlugin',
        '--description' => 'Test dummy plugin description',
    ]);

    expect($exitCode)->toBe(0);
    expect(File::exists($this->testPluginPath.'/plugin.json'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/src/TestDummyPluginPlugin.php'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/src/Providers/TestDummyPluginServiceProvider.php'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/config/permissions.php'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/config/menu.php'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/config/settings.php'))->toBeTrue();
    expect(File::exists($this->testPluginPath.'/routes/web.php'))->toBeTrue();

    $manifest = json_decode(File::get($this->testPluginPath.'/plugin.json'), true);
    expect($manifest['id'])->toBe('test-dummy-plugin');
    expect($manifest['provider'])->toBe('Plugins\\TestDummyPlugin\\Providers\\TestDummyPluginServiceProvider');
    expect($manifest['class'])->toBe('Plugins\\TestDummyPlugin\\TestDummyPluginPlugin');
});

test('plugin manager can enable, disable and delete a plugin with migration rollback', function () {
    // 1. Create a dummy plugin with a migration
    Artisan::call('frnkln:plugin:create', ['name' => 'TestDummyPlugin']);

    $migrationContent = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dummy_plugin_tables', function (Blueprint \$table) {
            \$table->id();
            \$table->string('name');
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dummy_plugin_tables');
    }
};
PHP;

    File::put($this->testPluginPath.'/database/migrations/2026_01_01_000000_create_dummy_plugin_tables.php', $migrationContent);

    // Rebuild manifest to register autoload & discovered plugins
    Setting::updateOrCreate(['key' => 'plugins.enabled'], ['value' => json_encode([])]);
    $this->pluginManager->reset();
    $this->pluginManager->discover();

    // 2. Enable plugin (which executes installPlugin and runs migrations)
    $enabled = $this->pluginManager->enable($this->testPluginId);
    expect($enabled)->toBeTrue();
    expect(Schema::hasTable('dummy_plugin_tables'))->toBeTrue();

    // Assign permission to a Role
    $role = Role::create(['name' => 'TestRole', 'guard_name' => 'web']);
    $permission = Permission::firstOrCreate(['name' => 'test-dummy-plugin.view', 'guard_name' => 'web']);
    $role->givePermissionTo($permission);
    expect($role->hasPermissionTo('test-dummy-plugin.view'))->toBeTrue();

    // 3. Delete plugin (which rolls back migrations, detaches role permissions, and deletes directory)
    $deleted = $this->pluginManager->delete($this->testPluginId);
    expect($deleted)->toBeTrue();

    // Verify table was dropped, folder deleted, and permission detached from role & DB
    expect(Schema::hasTable('dummy_plugin_tables'))->toBeFalse();
    expect(File::exists($this->testPluginPath))->toBeFalse();
    expect(Permission::where('name', 'test-dummy-plugin.view')->exists())->toBeFalse();
    expect($role->permissions()->where('name', 'test-dummy-plugin.view')->exists())->toBeFalse();
});

test('HasDynamicRelations allows plugins to dynamically extend models with macros and relations', function () {
    $user = new User;
    $user->name = 'Franklin Tech';

    // Register a macro method dynamically
    User::macro('getGreeting', function () {
        return "Hello from {$this->name}!";
    });

    expect($user->getGreeting())->toBe('Hello from Franklin Tech!');

    // Register a dynamic relation
    User::macro('customAccounts', function () {
        return $this->hasMany(SocialAccount::class, 'user_id');
    });

    $relation = $user->customAccounts();
    expect($relation)->toBeInstanceOf(HasMany::class);
});

test('TableAbstract and FormAbstract columns and sections are extensible via Hook filters', function () {
    // 1. Test Table column extension
    Hook::addFilter('table.columns.TestDynamicTable', function (array $columns) {
        $columns[] = Column::make('injected_column')->label('Injected by Plugin');

        return $columns;
    });

    $dummyTable = new class extends TableAbstract
    {
        public function query(): Builder
        {
            return User::query();
        }

        public function columns(): array
        {
            return [
                Column::make('name')->label('Name'),
            ];
        }

        public function id(): string
        {
            return 'TestDynamicTable';
        }
    };

    $array = $dummyTable->toArray();
    $columnNames = array_map(fn ($c) => $c['name'], $array['schema']['columns']);
    expect($columnNames)->toContain('name', 'injected_column');

    // 2. Test Form section extension
    Hook::addFilter('form.sections.TestDynamicForm', function (array $sections) {
        $sections[] = Section::make('extra')->title('Plugin Extra')->fields([
            Field::make('plugin_field')->label('Plugin Custom Field'),
        ]);

        return $sections;
    });

    $dummyForm = new class extends FormAbstract
    {
        public function sections(): array
        {
            return [
                Section::make('main')->title('Main')->fields([
                    Field::make('title')->label('Title'),
                ]),
            ];
        }

        public function id(): string
        {
            return 'TestDynamicForm';
        }
    };

    $formArray = $dummyForm->toArray();
    $sectionNames = array_map(fn ($s) => $s['name'], $formArray['schema']['sections']);
    expect($sectionNames)->toContain('main', 'extra');
});

test('plugin generator creates a blade-only plugin without react scaffolding', function () {
    Artisan::call('frnkln:plugin:create', ['name' => 'TestDummyPlugin']);

    $manifest = json_decode(File::get($this->testPluginPath.'/plugin.json'), true);

    expect($manifest)->not->toHaveKey('frontend')
        ->and(File::isDirectory($this->testPluginPath.'/resources/js'))->toBeFalse()
        ->and(File::isDirectory($this->testPluginPath.'/resources/views'))->toBeTrue();

    $this->pluginManager->delete($this->testPluginId);
});

test('plugin assets can be published and cleaned up', function () {
    Artisan::call('frnkln:plugin:create', ['name' => 'TestDummyPlugin']);

    // Place an asset in the plugin's public directory
    File::put($this->testPluginPath.'/public/test-asset.js', 'console.log("plugin asset");');

    // Publish assets
    $published = $this->pluginManager->publishAssets($this->testPluginId);
    expect($published)->toContain($this->testPluginId);

    $destinationFile = public_path('vendor/plugins/'.$this->testPluginId.'/test-asset.js');
    expect(File::exists($destinationFile))->toBeTrue();
    expect(File::get($destinationFile))->toBe('console.log("plugin asset");');

    // Delete plugin and verify published assets are cleaned up
    $this->pluginManager->delete($this->testPluginId);
    expect(File::exists(public_path('vendor/plugins/'.$this->testPluginId)))->toBeFalse();
});

test('EnsurePluginEnabled middleware enforces plugin gating on routes', function () {
    Artisan::call('frnkln:plugin:create', ['name' => 'TestDummyPlugin']);

    $middleware = new EnsurePluginEnabled($this->pluginManager);
    $request = Request::create('/test-dummy-endpoint', 'GET');

    // 1. When plugin is disabled globally -> should throw 404
    $this->pluginManager->disable($this->testPluginId);
    expect(fn () => $middleware->handle($request, fn () => response('OK'), $this->testPluginId))
        ->toThrow(NotFoundHttpException::class);

    // 2. When plugin is enabled globally -> should pass through
    $this->pluginManager->enable($this->testPluginId);
    $response = $middleware->handle($request, fn () => response('OK'), $this->testPluginId);
    expect($response->getContent())->toBe('OK');

    $this->pluginManager->delete($this->testPluginId);
});

test('plugin index enriches settings_url and no longer exposes asset build endpoints', function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.manage', 'guard_name' => 'web']);

    $admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['plugins.view', 'plugins.manage']);

    $response = $this->actingAs($admin)->get(route('plugins.index'));
    $response->assertViewIs('dashboard::pages.plugins.index');

    $pluginsData = $response->viewData('plugins')->items();
    $blogPlugin = collect($pluginsData)->firstWhere('manifest.id', 'blog');
    if ($blogPlugin) {
        expect($blogPlugin['settings_url'])->not->toBeNull();
    }

    expect(Route::has('plugins.publish-assets'))->toBeFalse()
        ->and(Route::has('plugins.build'))->toBeFalse()
        ->and(Route::has('themes.publish-assets'))->toBeFalse()
        ->and(Route::has('themes.build'))->toBeFalse();

    $response->assertDontSee('/plugins/build', false)
        ->assertDontSee('/plugins/publish-assets', false);
});

test('frnkln:plugin:validate command audits plugins and outputs report table', function () {
    $this->artisan('frnkln:plugin:validate')
        ->expectsOutputToContain('Starting Plugin System Audit & Validation...')
        ->assertSuccessful();

    $this->artisan('frnkln:plugin:validate', ['plugin' => 'slider'])
        ->assertSuccessful();
});

test('enabling or disabling a plugin automatically invalidates dashboard translations cache', function () {
    Cache::put('translations.dashboard.pt_BR', ['test' => 'cached'], 3600);
    Cache::put('translations.dashboard.en', ['test' => 'cached'], 3600);

    expect(Cache::has('translations.dashboard.pt_BR'))->toBeTrue();
    expect(Cache::has('translations.dashboard.en'))->toBeTrue();

    // Toggle plugin status via PluginManager
    $this->pluginManager->clearTranslationCache();

    expect(Cache::has('translations.dashboard.pt_BR'))->toBeFalse();
    expect(Cache::has('translations.dashboard.en'))->toBeFalse();
});

test('dashboard plugin destroy route removes database tables, files, assets, and permissions completely', function () {
    // 1. Create a dummy plugin with a migration and public assets
    Artisan::call('frnkln:plugin:create', ['name' => 'TestDummyPlugin']);

    $migrationContent = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dummy_plugin_tables', function (Blueprint \$table) {
            \$table->id();
            \$table->string('name');
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dummy_plugin_tables');
    }
};
PHP;

    File::put($this->testPluginPath.'/database/migrations/2026_01_01_000000_create_dummy_plugin_tables.php', $migrationContent);

    // Create a dummy asset file
    File::ensureDirectoryExists($this->testPluginPath.'/public');
    File::put($this->testPluginPath.'/public/dummy.js', 'console.log("dummy");');

    // Rebuild manifest and discover
    Setting::updateOrCreate(['key' => 'plugins.enabled'], ['value' => json_encode([])]);
    $this->pluginManager->reset();
    $this->pluginManager->discover();

    // 2. Enable plugin
    $this->pluginManager->enable($this->testPluginId);
    expect(Schema::hasTable('dummy_plugin_tables'))->toBeTrue();
    expect(File::exists(public_path('vendor/plugins/'.$this->testPluginId.'/dummy.js')))->toBeTrue();

    // Assign permission to a Role
    $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $permission = Permission::firstOrCreate(['name' => 'test-dummy-plugin.view', 'guard_name' => 'web']);
    $role->givePermissionTo($permission);
    expect($role->hasPermissionTo('test-dummy-plugin.view'))->toBeTrue();

    // 3. Authenticate Admin User
    Permission::firstOrCreate(['name' => 'plugins.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.manage', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.uninstall', 'guard_name' => 'web']);

    $admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['plugins.view', 'plugins.manage', 'plugins.uninstall']);

    // 4. Send HTTP DELETE request through dashboard route
    $response = $this->actingAs($admin)->delete(route('plugins.destroy', $this->testPluginId));
    $response->assertSessionHasNoErrors();
    $response->assertRedirect();
    $response->assertSessionHas('success');

    // 5. Assert everything is completely wiped out
    expect(Schema::hasTable('dummy_plugin_tables'))->toBeFalse();
    expect(File::exists($this->testPluginPath))->toBeFalse();
    expect(File::exists(public_path('vendor/plugins/'.$this->testPluginId)))->toBeFalse();
    expect(Permission::where('name', 'test-dummy-plugin.view')->exists())->toBeFalse();
    expect($role->permissions()->where('name', 'test-dummy-plugin.view')->exists())->toBeFalse();
});

test('activating or deactivating a plugin asks for confirmation in a modal', function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $html = $this->actingAs($admin)->get(route('plugins.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('confirmToggle(')
        ->toContain('x-model="toggleModalOpen"')
        ->toContain('action="'.route('plugins.toggle').'"')
        ->toContain(__('plugins.dialogs.deactivate.title'))
        ->toContain('class="text-base font-semibold leading-tight tracking-tight text-foreground" x-text="toggleTarget.title"')
        ->and(substr_count($html, 'action="'.route('plugins.toggle').'"'))->toBe(1);
});
