<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('guests are redirected to login when accessing settings or platform', function () {
    $this->get(route('settings.index'))->assertRedirect(route('login'));
    $this->get(route('platform.index'))->assertRedirect(route('login'));
});

test('unauthorized user without platform permissions receives 403 on platform index', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertForbidden();
});

test('user with users.view permission can access platform index', function () {
    Permission::firstOrCreate(['name' => 'users.view']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.view');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('user with roles.view permission can access platform index', function () {
    Permission::firstOrCreate(['name' => 'roles.view']);
    $user = User::factory()->create();
    $user->givePermissionTo('roles.view');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('user with audit_logs.view permission can access platform index', function () {
    Permission::firstOrCreate(['name' => 'audit_logs.view']);
    $user = User::factory()->create();
    $user->givePermissionTo('audit_logs.view');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('user with maintenance.manage permission can access platform index', function () {
    Permission::firstOrCreate(['name' => 'maintenance.manage']);
    $user = User::factory()->create();
    $user->givePermissionTo('maintenance.manage');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('user with cronjob.manage permission can access platform index', function () {
    Permission::firstOrCreate(['name' => 'cronjob.manage']);
    $user = User::factory()->create();
    $user->givePermissionTo('cronjob.manage');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('admin user can access platform index', function () {
    Role::firstOrCreate(['name' => 'Admin']);
    $user = User::factory()->create();
    $user->assignRole('Admin');

    $response = $this->actingAs($user)->get(route('platform.index'));

    $response->assertOk();
});

test('unauthorized user without settings permissions receives 403 on settings index', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('settings.index'));

    $response->assertForbidden();
});

test('user with settings.general permission can access settings index', function () {
    Permission::firstOrCreate(['name' => 'settings.general']);
    $user = User::factory()->create();
    $user->givePermissionTo('settings.general');

    $response = $this->actingAs($user)->get(route('settings.index'));

    $response->assertOk();
});

test('user with settings.mail permission can access settings index', function () {
    Permission::firstOrCreate(['name' => 'settings.mail']);
    $user = User::factory()->create();
    $user->givePermissionTo('settings.mail');

    $response = $this->actingAs($user)->get(route('settings.index'));

    $response->assertOk();
});

test('admin user can access settings index', function () {
    Role::firstOrCreate(['name' => 'Admin']);
    $user = User::factory()->create();
    $user->assignRole('Admin');

    $response = $this->actingAs($user)->get(route('settings.index'));

    $response->assertOk();
});

test('unauthorized user receives 403 on settings appearance index', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('settings.appearance'));

    $response->assertForbidden();
});

test('user with settings.custom_code permission can access settings appearance index', function () {
    Permission::firstOrCreate(['name' => 'settings.custom_code']);
    $user = User::factory()->create();
    $user->givePermissionTo('settings.custom_code');

    $response = $this->actingAs($user)->get(route('settings.appearance'));

    $response->assertOk();
});
