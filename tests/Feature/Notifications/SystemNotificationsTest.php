<?php

use App\Models\Menu;
use App\Models\Notification;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'maintenance.manage', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Artisan::call('up');
});

afterEach(function () {
    Artisan::call('up');
});

test('activating maintenance mode sends system notification to admins', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('maintenance.manage');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $regularUser = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('maintenance.activate'))
        ->assertRedirect();

    expect(Notification::where('type', 'system.maintenance.activated')->count())->toBeGreaterThanOrEqual(1);

    // Both admins should receive notification
    expect(Notification::where('user_id', $admin->id)->where('type', 'system.maintenance.activated')->exists())->toBeTrue();
    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'system.maintenance.activated')->exists())->toBeTrue();
    expect(Notification::where('user_id', $regularUser->id)->where('type', 'system.maintenance.activated')->exists())->toBeFalse();
});

test('deactivating maintenance mode sends system notification to admins', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('maintenance.manage');

    $this->actingAs($admin)
        ->post(route('maintenance.deactivate'))
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'system.maintenance.deactivated')->exists())->toBeTrue();
});

test('maintenance notifications respect user system category preferences', function () {
    $admin = User::factory()->create([
        'notification_preferences' => [
            'enabled' => true,
            'categories' => [
                'security' => true,
                'system' => false,
                'content' => true,
            ],
        ],
    ]);
    $admin->assignRole('Admin');
    $admin->givePermissionTo('maintenance.manage');

    $this->actingAs($admin)
        ->post(route('maintenance.deactivate'))
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'system.maintenance.deactivated')->exists())->toBeFalse();
});

test('system broadcast command sends notifications to all active users', function () {
    $activeUser1 = User::factory()->create(['is_active' => true]);
    $activeUser2 = User::factory()->create(['is_active' => true]);
    $inactiveUser = User::factory()->create(['is_active' => false]);

    $this->artisan('system:broadcast', [
        'title' => 'Comunicado Importante',
        'message' => 'O sistema será atualizado em breve.',
    ])->assertSuccessful();

    expect(Notification::where('user_id', $activeUser1->id)->where('type', 'system.broadcast')->exists())->toBeTrue();
    expect(Notification::where('user_id', $activeUser2->id)->where('type', 'system.broadcast')->exists())->toBeTrue();
    expect(Notification::where('user_id', $inactiveUser->id)->where('type', 'system.broadcast')->exists())->toBeFalse();
});

test('system broadcast command respects user system category preference', function () {
    $userWithoutSystem = User::factory()->create([
        'is_active' => true,
        'notification_preferences' => [
            'enabled' => true,
            'categories' => [
                'security' => true,
                'system' => false,
                'content' => true,
            ],
        ],
    ]);

    $this->artisan('system:broadcast', [
        'title' => 'Aviso',
        'message' => 'Novidade no painel',
    ])->assertSuccessful();

    expect(Notification::where('user_id', $userWithoutSystem->id)->where('type', 'system.broadcast')->exists())->toBeFalse();
});

test('updating and deleting a user sends system notifications to admins', function () {
    Permission::firstOrCreate(['name' => 'users.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'users.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['users.edit', 'users.delete']);

    $targetUser = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);

    // Update
    $this->actingAs($admin)
        ->put(route('users.update', $targetUser), [
            'name' => 'Johnathan Doe',
            'email' => 'john@example.com',
            'is_active' => true,
        ])
        ->assertRedirect(route('users.index'));

    expect(Notification::where('type', 'system.user.updated')->exists())->toBeTrue();

    // Delete
    $this->actingAs($admin)
        ->delete(route('users.destroy', $targetUser))
        ->assertRedirect(route('users.index'));

    expect(Notification::where('type', 'system.user.deleted')->exists())->toBeTrue();
});

test('role operations send system notifications to admins', function () {
    Permission::firstOrCreate(['name' => 'roles.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'roles.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'roles.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['roles.create', 'roles.edit', 'roles.delete']);

    // Create
    $this->actingAs($admin)
        ->post(route('roles.store'), [
            'name' => 'Editor Role',
        ])
        ->assertRedirect(route('roles.index'));

    expect(Notification::where('type', 'system.role.created')->exists())->toBeTrue();
    $role = Role::where('name', 'Editor Role')->first();

    // Update
    $this->actingAs($admin)
        ->put(route('roles.update', $role), [
            'name' => 'Senior Editor Role',
        ])
        ->assertRedirect(route('roles.index'));

    expect(Notification::where('type', 'system.role.updated')->exists())->toBeTrue();

    // Delete
    $this->actingAs($admin)
        ->delete(route('roles.destroy', $role))
        ->assertRedirect(route('roles.index'));

    expect(Notification::where('type', 'system.role.deleted')->exists())->toBeTrue();
});

test('menu operations send system notifications to admins', function () {
    Permission::firstOrCreate(['name' => 'menus.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'menus.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'menus.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['menus.create', 'menus.edit', 'menus.delete']);

    // Create
    $this->actingAs($admin)
        ->post(route('menus.store'), [
            'name' => 'Footer Menu',
            'location' => 'footer',
        ])
        ->assertRedirect(route('menus.index'));

    expect(Notification::where('type', 'system.menu.created')->exists())->toBeTrue();
    $menu = Menu::where('name', 'Footer Menu')->first();

    // Update
    $this->actingAs($admin)
        ->put(route('menus.update', $menu), [
            'name' => 'Main Footer Menu',
            'location' => 'footer',
        ])
        ->assertRedirect(route('menus.index'));

    expect(Notification::where('type', 'system.menu.updated')->exists())->toBeTrue();

    // Delete
    $this->actingAs($admin)
        ->delete(route('menus.destroy', $menu))
        ->assertRedirect(route('menus.index'));

    expect(Notification::where('type', 'system.menu.deleted')->exists())->toBeTrue();
});
