<?php

use App\Models\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'roles.view']);
    Permission::firstOrCreate(['name' => 'roles.create']);
    Permission::firstOrCreate(['name' => 'roles.edit']);
    Permission::firstOrCreate(['name' => 'roles.delete']);
    Permission::firstOrCreate(['name' => 'blog.view']);

    $adminRole = Role::firstOrCreate(['name' => 'Admin']);
    $adminRole->syncPermissions(Permission::all());
});

test('admin user can update permissions for admin role', function () {
    $adminRole = Role::firstOrCreate(['name' => 'Admin']);
    $adminUser = User::factory()->create();
    $adminUser->assignRole($adminRole);

    $response = $this->actingAs($adminUser)->put(route('roles.update', $adminRole), [
        'name' => 'Admin',
        'description' => 'Administrator with full access',
        'is_default' => false,
        'permissions' => ['roles.view', 'blog.view'],
    ]);

    $response->assertRedirect(route('roles.index'));
    $response->assertSessionHas('success');

    expect($adminRole->fresh()->hasPermissionTo('blog.view'))->toBeTrue();
});

test('non-admin user cannot modify admin role even with roles.edit permission', function () {
    $adminRole = Role::firstOrCreate(['name' => 'Admin']);
    $moderatorRole = Role::firstOrCreate(['name' => 'Moderator']);
    $moderatorRole->givePermissionTo('roles.edit');

    $moderatorUser = User::factory()->create();
    $moderatorUser->assignRole($moderatorRole);

    $response = $this->actingAs($moderatorUser)->put(route('roles.update', $adminRole), [
        'name' => 'Admin',
        'description' => 'Trying to hack admin',
        'permissions' => [],
    ]);

    $response->assertSessionHas('error');
});

test('cannot rename admin root role', function () {
    $adminRole = Role::firstOrCreate(['name' => 'Admin']);
    $adminUser = User::factory()->create();
    $adminUser->assignRole($adminRole);

    $response = $this->actingAs($adminUser)->put(route('roles.update', $adminRole), [
        'name' => 'Renamed Admin',
        'description' => 'Should fail',
        'permissions' => ['roles.view'],
    ]);

    $response->assertSessionHas('error');
    expect($adminRole->fresh()->name)->toBe('Admin');
});

test('cannot delete Admin root role even when its ID is not 1 and bulk delete works with UUID', function () {
    $superRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $customRole = Role::create(['name' => 'CustomTempRole', 'guard_name' => 'web']);

    $adminUser = User::factory()->create();
    $adminUser->assignRole($superRole);

    // Attempt to delete Admin role directly
    $this->actingAs($adminUser)
        ->delete(route('roles.destroy', $adminRole))
        ->assertSessionHas('error');

    expect(Role::where('name', 'Admin')->exists())->toBeTrue();

    // Bulk delete with UUIDs skips Admin and deletes CustomTempRole
    $this->actingAs($adminUser)
        ->delete(route('roles.bulk.destroy'), [
            'ids' => [$adminRole->uuid, $customRole->uuid],
        ])
        ->assertRedirect(route('roles.index'));

    expect(Role::where('name', 'Admin')->exists())->toBeTrue()
        ->and(Role::where('name', 'CustomTempRole')->exists())->toBeFalse();
});
