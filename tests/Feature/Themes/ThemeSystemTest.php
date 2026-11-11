<?php

use App\Models\Setting;
use App\Models\User;
use Frnkln\Themes\ThemeManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    // Always the configured default theme: it is protected from deletion, so the "cannot delete"
    // checks can never remove a real theme directory, whatever the active theme is.
    $this->defaultThemeId = config('frnkln.themes.default');
    $this->testThemeId = 'test-modern-theme';
    $this->testThemePath = resource_path('themes/'.$this->testThemeId);
    if (! File::isDirectory($this->testThemePath)) {
        File::makeDirectory($this->testThemePath, 0755, true);
    }
    File::put($this->testThemePath.'/theme.json', json_encode([
        'id' => $this->testThemeId,
        'name' => 'Modern Clean',
        'version' => '1.0.0',
        'author' => 'Frnkln Technologies',
        'description' => 'Tema moderno com tipografia Outfit.',
    ]));

    $this->themeManager = app(ThemeManager::class);
    $this->themeManager->reset();

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.theme', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);

    $this->admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->admin->assignRole('Admin');
    $this->admin->givePermissionTo(['settings.theme', 'settings.general']);
});

afterEach(function () {
    if (isset($this->testThemePath) && File::exists($this->testThemePath)) {
        File::deleteDirectory($this->testThemePath);
    }
    app(ThemeManager::class)->reset();
});

test('themes index page renders installed themes', function () {
    $response = $this->actingAs($this->admin)->get(route('themes.index'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.themes.index');

    $themes = $response->viewData('themes');
    expect($themes)->not->toBeEmpty();

    $themeIds = collect($themes)->pluck('id')->all();
    expect($themeIds)->toContain($this->defaultThemeId, $this->testThemeId);
});

test('theme screenshot endpoint returns valid image response', function () {
    $response = $this->actingAs($this->admin)->get(route('themes.screenshot', $this->defaultThemeId));
    $response->assertOk();
    expect(in_array($response->headers->get('Content-Type'), ['image/png', 'image/svg+xml', 'image/jpeg', 'image/webp']))->toBeTrue();
});

test('theme activation updates active theme setting and publishes assets', function () {
    $response = $this->actingAs($this->admin)->post(route('themes.activate', $this->testThemeId));
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    expect(Setting::getValue('theme.active'))->toBe($this->testThemeId);

    // Switch back to the default theme
    $response = $this->actingAs($this->admin)->post(route('themes.activate', $this->defaultThemeId));
    $response->assertRedirect();
    expect(Setting::getValue('theme.active'))->toBe($this->defaultThemeId);
});

test('theme asset build and publish endpoints no longer exist', function () {
    expect(Route::has('themes.publish-assets'))->toBeFalse()
        ->and(Route::has('themes.build'))->toBeFalse();
});

test('theme CLI commands work correctly', function () {
    $this->artisan('frnkln:theme:list')
        ->expectsOutputToContain('Installed Themes')
        ->assertSuccessful();

    $this->artisan('frnkln:theme:activate', ['name' => $this->testThemeId])
        ->expectsOutputToContain('Theme [Modern Clean] activated successfully!')
        ->assertSuccessful();

    expect(Setting::getValue('theme.active'))->toBe($this->testThemeId);

    $this->artisan('frnkln:theme:publish', ['name' => $this->testThemeId])
        ->assertSuccessful();

    // Reset to the default theme
    $this->artisan('frnkln:theme:activate', ['name' => $this->defaultThemeId])
        ->assertSuccessful();
});

test('unauthorized user cannot access or activate themes', function () {
    $guest = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($guest)->get(route('themes.index'));
    $response->assertForbidden();

    $response = $this->actingAs($guest)->post(route('themes.activate', $this->testThemeId));
    $response->assertForbidden();
});

test('cannot delete active theme or default theme', function () {
    // Try deleting active theme
    $response = $this->actingAs($this->admin)->delete(route('themes.destroy', $this->defaultThemeId));
    $response->assertRedirect();
    $response->assertSessionHas('error');

    // Activate test theme and try deleting while active
    $this->themeManager->activate($this->testThemeId);
    $response = $this->actingAs($this->admin)->delete(route('themes.destroy', $this->testThemeId));
    $response->assertRedirect();
    $response->assertSessionHas('error');

    // Reset back to the default theme
    $this->themeManager->activate($this->defaultThemeId);
});

test('admin can delete inactive custom theme', function () {
    // Create a temporary theme for deletion testing
    $tempThemePath = resource_path('themes/temp-test-theme');
    File::ensureDirectoryExists($tempThemePath);
    File::put($tempThemePath.'/theme.json', json_encode([
        'id' => 'temp-test-theme',
        'name' => 'Temp Test Theme',
        'version' => '1.0.0',
        'author' => 'Test',
    ]));

    $this->themeManager->reset();
    expect($this->themeManager->has('temp-test-theme'))->toBeTrue();

    $response = $this->actingAs($this->admin)->delete(route('themes.destroy', 'temp-test-theme'));
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $this->themeManager->reset();
    expect($this->themeManager->has('temp-test-theme'))->toBeFalse();
});

test('invalid theme identifiers and path traversal attempts are rejected', function () {
    $traversalId = '..%2f..%2fetc';

    $response = $this->actingAs($this->admin)->get(route('themes.screenshot', $traversalId));
    $response->assertNotFound();

    $response = $this->actingAs($this->admin)->post(route('themes.activate', $traversalId));
    $response->assertNotFound();

    $response = $this->actingAs($this->admin)->delete(route('themes.destroy', $traversalId));
    $response->assertNotFound();
});

test('switching themes in production succeeds without 500 error', function () {
    config(['app.env' => 'production']);

    $response = $this->actingAs($this->admin)->post(route('themes.activate', $this->testThemeId));
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    expect(Setting::getValue('theme.active'))->toBe($this->testThemeId);

    // Switch back
    $response = $this->actingAs($this->admin)->post(route('themes.activate', $this->defaultThemeId));
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    expect(Setting::getValue('theme.active'))->toBe($this->defaultThemeId);
});

test('users with only settings.general cannot activate or delete themes', function () {
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('settings.general');

    $this->actingAs($user)->post(route('themes.activate', 'consora'))->assertForbidden();
    $this->actingAs($user)->delete(route('themes.destroy', 'consora'))->assertForbidden();
});
