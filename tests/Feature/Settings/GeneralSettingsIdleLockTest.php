<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

test('general settings can update enable_idle_timeout and idle_timeout_minutes', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->get(route('settings.general'));

    $response->assertOk();

    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Test Admin',
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
            'error_reporting' => false,
            'enable_idle_timeout' => true,
            'idle_timeout_minutes' => 30,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(filter_var(Setting::getValue('general.enable_idle_timeout'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
    expect((int) Setting::getValue('general.idle_timeout_minutes'))->toBe(30);
});

test('general settings can update admin appearance auth_layout and login_backgrounds', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->get(route('settings.general'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.settings.general')
        ->assertViewHas('settings')
        ->assertViewHas('settings.admin_title')
        ->assertViewHas('settings.layout_style')
        ->assertViewHas('settings.auth_layout')
        ->assertViewHas('settings.login_backgrounds');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Custom App Title',
            'timezone' => 'America/Sao_Paulo',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'header',
            'auth_layout' => 'card',
            'login_backgrounds' => ['/storage/bg1.webp', '/storage/bg2.webp'],
            'error_reporting' => true,
            'enable_idle_timeout' => false,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(Setting::getValue('general.admin_title'))->toBe('Custom App Title');
    expect(Setting::getValue('general.layout_style'))->toBe('header');
    expect(Setting::getValue('general.auth_layout'))->toBe('card');
    expect(json_decode((string) Setting::getValue('general.login_backgrounds'), true))->toBe(['/storage/bg1.webp', '/storage/bg2.webp']);
});

test('user can unlock session with correct password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret-password-123'),
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson(route('user.unlock'), [
            'password' => 'secret-password-123',
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    expect(session('auth.password_confirmed_at'))->not->toBeNull();
});

test('user cannot unlock session with incorrect password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret-password-123'),
    ]);

    $response = $this
        ->actingAs($user)
        ->postJson(route('user.unlock'), [
            'password' => 'wrong-password',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('state modifying requests are blocked by server with 423 when session is locked', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    Setting::setValue('general.enable_idle_timeout', true);
    Setting::setValue('general.idle_timeout_minutes', 15);

    // Simulate idle session expired (16 minutes ago)
    $response = $this
        ->actingAs($user)
        ->withSession([
            'dashboard_last_activity' => time() - (16 * 60),
        ])
        ->putJson(route('settings.general.update'), [
            'admin_title' => 'Hacked Admin Title',
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
        ]);

    $response->assertStatus(423)
        ->assertJson([
            'locked' => true,
        ]);
});

test('session can be unlocked via user.unlock even when server marked session as locked', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret-password-123'),
    ]);

    Setting::setValue('general.enable_idle_timeout', true);
    Setting::setValue('general.idle_timeout_minutes', 15);

    // Locked session
    $response = $this
        ->actingAs($user)
        ->withSession([
            'dashboard_is_locked' => true,
            'dashboard_last_activity' => time() - (30 * 60),
        ])
        ->postJson(route('user.unlock'), [
            'password' => 'secret-password-123',
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    expect(session('dashboard_is_locked'))->toBeNull();
});

test('requests are gracefully redirected to lock screen when session is locked', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    Setting::setValue('general.enable_idle_timeout', true);
    Setting::setValue('general.idle_timeout_minutes', 15);

    $response = $this
        ->actingAs($user)
        ->withSession([
            'dashboard_last_activity' => time() - (16 * 60),
        ])
        ->put(route('settings.general.update'), [
            'admin_title' => 'Hacked Admin Title',
            'timezone' => 'UTC',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
        ]);

    $response->assertRedirect(route('user.lock-screen'));
    expect(session('dashboard_is_locked'))->toBeTrue();
});
