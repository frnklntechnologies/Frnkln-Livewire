<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
});

test('guests are redirected to login when accessing smart tables settings', function () {
    $this->get(route('settings.smart-tables'))->assertRedirect(route('login'));
});

test('unauthorized user without settings permissions receives 403 on smart tables settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('settings.smart-tables'));

    $response->assertForbidden();
});

test('user with settings.general permission can access smart tables settings', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.general');

    $response = $this->actingAs($user)->get(route('settings.smart-tables'));

    $response->assertOk();
});

test('admin user with permission can access smart tables settings', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin');
    $user->givePermissionTo('settings.general');

    $response = $this->actingAs($user)->get(route('settings.smart-tables'));

    $response->assertOk();
});

test('smart tables settings can be updated successfully', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.smart-tables.update'), [
            'pagination_type' => 'numbers',
            'show_column_visibility' => true,
            'show_export_button' => true,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(Setting::getValue('tables.pagination_type'))->toBe('numbers');
    expect(filter_var(Setting::getValue('tables.show_column_visibility'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
    expect(filter_var(Setting::getValue('tables.show_export_button'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
});

test('smart tables settings validation fails for invalid values', function () {
    $user = User::factory()->create();
    $user->assignRole('Admin');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.smart-tables.update'), [
            'pagination_type' => 'invalid-type',
            'show_column_visibility' => 'not-a-bool',
            'show_export_button' => 'not-a-bool',
        ]);

    $response->assertSessionHasErrors([
        'pagination_type',
        'show_column_visibility',
        'show_export_button',
    ]);
});
