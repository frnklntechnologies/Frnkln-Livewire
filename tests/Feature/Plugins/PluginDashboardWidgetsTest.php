<?php

use App\Models\User;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Plugins\Slider\Dashboard\SliderDashboardStats;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $this->pluginManager = app(PluginManager::class);
    $this->pluginManager->enable('slider');

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.view', 'guard_name' => 'web']);

    $this->admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->admin->assignRole('Admin');
    $this->admin->givePermissionTo(['slider.view']);
});

test('SliderDashboardStats returns valid stats, cards, and pluginData structure', function () {
    $provider = new SliderDashboardStats;

    $stats = $provider->stats();
    expect($stats)->toHaveKey('slider_stats');

    $cards = $provider->cards();
    expect($cards)->toHaveCount(1);
    expect($cards[0]['component'])->toBe('SliderDashboardCard');
    expect($cards[0]['data_key'])->toBe('slider');

    $pluginData = $provider->pluginData();
    expect($pluginData)->toHaveKey('slider');
});

test('DashboardController aggregates plugin cards and pluginData on dashboard page', function () {
    $response = $this->actingAs($this->admin)->get(route('dashboard'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.dashboard');

    $cards = $response->viewData('pluginCards');
    $data = $response->viewData('pluginData');

    $sliderCard = collect($cards)->firstWhere('component', 'SliderDashboardCard');

    expect($sliderCard)->not->toBeNull();
    expect($data)->toHaveKey('slider');
});

test('plugin:create scaffolds settings_schema and no react files', function () {
    $testPlugin = 'DashboardTestPlugin';
    $testPluginSlug = 'dashboard-test-plugin';
    $pluginPath = resource_path('plugins/'.$testPluginSlug);

    if (File::exists($pluginPath)) {
        File::deleteDirectory($pluginPath);
    }

    Artisan::call('frnkln:plugin:create', ['name' => $testPlugin]);

    expect(File::exists($pluginPath.'/config/settings_schema.json'))->toBeTrue();
    expect(File::isDirectory($pluginPath.'/resources/js'))->toBeFalse();

    // Clean up
    File::deleteDirectory($pluginPath);
});
