<?php

use App\Models\User;
use App\Services\DashboardNavigationService;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    app(PluginManager::class)->enable('slider');

    $this->admin = User::factory()->create(['email_verified_at' => now()]);
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));
});

test('settings are grouped as core and plugins', function () {
    // Plugin settings items are filtered for the authenticated user.
    $this->actingAs($this->admin);
    $groups = app(DashboardNavigationService::class)->settingsGroups($this->admin);

    expect(array_column($groups, 'key'))->toBe(['core', 'plugins'])
        ->and(array_column($groups[0]['items'], 'title'))->toContain(__('settings.general'), __('settings.mail_settings'))
        ->and(array_column($groups[1]['items'], 'href'))->toContain(route('settings.slider', absolute: false));
});

test('groups only list what the user may open and drop empty groups', function () {
    Permission::firstOrCreate(['name' => 'settings.mail', 'guard_name' => 'web']);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->givePermissionTo('settings.mail');

    $this->actingAs($user);
    $groups = app(DashboardNavigationService::class)->settingsGroups($user);

    expect(array_column($groups, 'key'))->toBe(['core'])
        ->and(array_column($groups[0]['items'], 'title'))->toBe([__('settings.mail_settings')]);
});

test('settings hub and settings sidebar render both groups', function () {
    $hub = $this->actingAs($this->admin)->get(route('settings.index'))->assertOk();
    $hub->assertSeeInOrder([__('settings.groups.core'), __('settings.general'), __('settings.groups.plugins')]);

    $page = $this->actingAs($this->admin)->get(route('settings.general'))->assertOk();
    $page->assertSee('id="settings-nav-core"', false)
        ->assertSee('id="settings-nav-plugins"', false)
        ->assertSee('href="'.route('settings.slider', absolute: false).'"', false)
        ->assertSee('aria-current="page"', false);
});

test('every settings page listed for an admin opens without errors', function () {
    foreach (['blog', 'blueprints', 'contacts', 'faq', 'media-manager', 'members', 'slider'] as $plugin) {
        app(PluginManager::class)->enable($plugin);
    }

    $this->actingAs($this->admin);
    $groups = app(DashboardNavigationService::class)->settingsGroups($this->admin);
    $hrefs = array_merge(...array_map(fn (array $group): array => array_column($group['items'], 'href'), $groups));

    expect($hrefs)->toContain(route('settings.members', absolute: false));

    foreach ($hrefs as $href) {
        $this->get($href)->assertOk();
    }
});

test('the faq plugin has no settings page', function () {
    app(PluginManager::class)->enable('faq');
    $this->actingAs($this->admin);

    $titles = array_merge(...array_map(
        fn (array $group): array => array_column($group['items'], 'title'),
        app(DashboardNavigationService::class)->settingsGroups($this->admin),
    ));

    expect(Route::has('settings.faq'))->toBeFalse()
        ->and($titles)->not->toContain('Faq');
});
