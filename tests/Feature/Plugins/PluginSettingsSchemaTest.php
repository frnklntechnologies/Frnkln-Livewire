<?php

use App\Models\Setting;
use App\Models\User;
use Frnkln\Plugins\Forms\PluginSettingsForm;
use Frnkln\Plugins\PluginManager;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $this->pluginManager = app(PluginManager::class);
    $this->pluginManager->enable('slider');

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'plugins.manage', 'guard_name' => 'web']);

    Setting::where('key', 'like', 'slider.%')->delete();
    Setting::clearRuntimeCache();

    $this->admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->admin->assignRole('Admin');
    $this->admin->givePermissionTo(['plugins.view', 'plugins.manage']);
});

test('PluginSettingsForm parses json schema into form sections and flat fields', function () {
    expect(PluginSettingsForm::hasSchema('slider'))->toBeTrue();

    $form = new PluginSettingsForm('slider');
    expect($form->getSchemaTitle())->toBe('Slider');

    $sections = $form->sections();
    expect($sections)->toHaveCount(2);

    $flat = $form->getFields();
    expect($flat)->toHaveCount(6);

    $names = array_map(fn ($f) => $f->getName(), $flat);
    expect($names)->toContain('autoplay', 'speed', 'animation_effect', 'pause_on_hover', 'show_arrows', 'show_dots');
});

test('plugin settings edit page renders schema form', function () {
    $response = $this->actingAs($this->admin)->get(route('plugins.settings.edit', 'slider'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.plugins.settings');
    $response->assertViewHas('form');

    $formProp = $response->viewData('form');
    expect($formProp)->toHaveKey('schema');
    expect($formProp)->toHaveKey('values');
    expect($formProp['values']['speed'])->toBe(4000);
});

test('plugin settings update saves values to settings table', function () {
    $payload = [
        'autoplay' => false,
        'speed' => 5500,
        'animation_effect' => 'fade',
        'pause_on_hover' => true,
        'show_arrows' => false,
        'show_dots' => true,
    ];

    $response = $this->actingAs($this->admin)->put(route('plugins.settings.update', 'slider'), $payload);
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    expect(filter_var(Setting::getValue('slider.autoplay'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    expect((int) Setting::getValue('slider.speed'))->toBe(5500);
    expect(Setting::getValue('slider.animation_effect'))->toBe('fade');
    expect(filter_var(Setting::getValue('slider.show_arrows'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
});

test('password fields do not overwrite stored value when submitted as masked placeholder', function () {
    // Custom temporary schema with password field
    $dummySchema = [
        'title' => 'API Credentials',
        'fields' => [
            ['name' => 'api_token', 'type' => 'password', 'default' => ''],
            ['name' => 'endpoint', 'type' => 'text', 'default' => 'https://api.example.com'],
        ],
    ];

    Setting::setValue('dummy.api_token', 'super-secret-token-12345');

    $form = new PluginSettingsForm('dummy', $dummySchema);
    expect($form->getValues()['api_token'])->toBe('********');

    // Simulate update with masked value
    $request = Request::create('/test', 'PUT', [
        'api_token' => '********',
        'endpoint' => 'https://new-api.example.com',
    ]);

    $form->saveFromRequest($request);

    // Existing secret remains intact
    expect(Setting::getValue('dummy.api_token'))->toBe('super-secret-token-12345');
    expect(Setting::getValue('dummy.endpoint'))->toBe('https://new-api.example.com');
});

test('disabled plugin settings route returns 404', function () {
    $this->pluginManager->disable('slider');

    $response = $this->actingAs($this->admin)->get(route('plugins.settings.edit', 'slider'));
    $response->assertNotFound();
});

test('plugin index auto-discovers settings_url for plugins', function () {
    $this->pluginManager->enable('slider');

    $response = $this->actingAs($this->admin)->get(route('plugins.index', ['per_page' => 100]));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.plugins.index');

    $pluginsData = $response->viewData('plugins')->items();
    $slider = collect($pluginsData)->firstWhere('manifest.id', 'slider');

    expect($slider)->not->toBeNull();
    expect($slider['settings_url'])->toBe(route('settings.slider'));
});

test('PluginManager getSettingsItems includes slider settings', function () {
    $this->pluginManager->enable('slider');

    $settingsItems = $this->actingAs($this->admin)->pluginManager->getSettingsItems();
    $sliderItem = collect($settingsItems)->firstWhere('href', '/'.config('frnkln.admin_dir', 'dashboard').'/settings/slider');

    expect($sliderItem)->not->toBeNull();
    expect($sliderItem['title'])->toBe('slider::slider.settings.title');
});
