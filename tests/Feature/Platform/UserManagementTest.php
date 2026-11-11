<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'users.view']);
    Permission::firstOrCreate(['name' => 'users.create']);
    Permission::firstOrCreate(['name' => 'users.edit']);

    $this->user->givePermissionTo(['users.view', 'users.create', 'users.edit']);
});

test('can create a user with a phone number', function () {
    $response = $this->actingAs($this->user)->post(route('users.store'), [
        'name' => 'Test User Phone',
        'email' => 'testphone@example.com',
        'phone' => '(83) 99999-8888',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('users.index'));
    $createdUser = User::where('email', 'testphone@example.com')->first();
    expect($createdUser)->not->toBeNull()
        ->and($createdUser->phone)->toBe('(83) 99999-8888');
});

test('can update a user phone number', function () {
    $targetUser = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'johndoe@example.com',
        'phone' => '111111111',
    ]);

    $response = $this->actingAs($this->user)->put(route('users.update', $targetUser), [
        'name' => 'John Doe Updated',
        'email' => 'johndoe@example.com',
        'phone' => '(83) 98765-4321',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('users.index'));
    expect($targetUser->fresh()->phone)->toBe('(83) 98765-4321');
});

test('users index includes avatar in table data', function () {
    User::factory()->create([
        'name' => 'Avatar User',
        'email' => 'avatar@example.com',
        'avatar' => 'https://example.com/avatar.jpg',
    ]);

    $response = $this->actingAs($this->user)->get(route('users.index'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.platform.users.index');
    $response->assertViewHas('table');

    $tableRows = $response->viewData('table')['rows'];
    $userRow = collect($tableRows)->firstWhere('email', 'avatar@example.com');
    expect($userRow)->not->toBeNull()
        ->and($userRow['avatar'])->toBe('https://example.com/avatar.jpg');
});

test('non-admin user with users.create cannot assign Admin or Super Admin role', function () {
    Role::firstOrCreate(['name' => 'Admin']);
    Role::firstOrCreate(['name' => 'Super Admin']);

    $response = $this->actingAs($this->user)->post(route('users.store'), [
        'name' => 'Escalated User',
        'email' => 'escalated@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'Admin',
        'is_active' => true,
    ]);

    $response->assertSessionHas('error');
    expect(User::where('email', 'escalated@example.com')->exists())->toBeFalse();
});
