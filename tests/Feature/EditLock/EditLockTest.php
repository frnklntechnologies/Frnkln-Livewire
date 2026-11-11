<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Tables\PagesTable;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('user can acquire and refresh edit lock', function () {
    $user1 = User::factory()->create(['name' => 'Alice', 'email_verified_at' => now()]);
    $user2 = User::factory()->create(['name' => 'Bob', 'email_verified_at' => now()]);

    $manager = app(EditLockManager::class);

    // User 1 acquires lock
    $result1 = $manager->acquire('pages', 10, $user1);
    expect($result1['acquired'])->toBeTrue()
        ->and($result1['is_locked'])->toBeTrue()
        ->and($result1['lock']['user_name'])->toBe('Alice')
        ->and($result1['lock']['is_current_user'])->toBeTrue();

    // User 2 tries to acquire same lock
    $result2 = $manager->acquire('pages', 10, $user2);
    expect($result2['acquired'])->toBeFalse()
        ->and($result2['is_locked'])->toBeTrue()
        ->and($result2['lock']['user_name'])->toBe('Alice')
        ->and($result2['lock']['is_current_user'])->toBeFalse();

    // User 1 refreshes lock
    $refreshResult = $manager->refresh('pages', 10, $user1);
    expect($refreshResult['refreshed'] ?? false)->toBeTrue();

    // User 2 tries to refresh lock (should fail)
    $refreshResult2 = $manager->refresh('pages', 10, $user2);
    expect($refreshResult2['refreshed'])->toBeFalse();

    // User 1 releases lock
    expect($manager->release('pages', 10, $user1))->toBeTrue();

    // Now User 2 can acquire lock
    $result3 = $manager->acquire('pages', 10, $user2);
    expect($result3['acquired'])->toBeTrue()
        ->and($result3['lock']['user_name'])->toBe('Bob');
});

test('user can force takeover a lock', function () {
    $user1 = User::factory()->create(['name' => 'Alice', 'email_verified_at' => now()]);
    $user2 = User::factory()->create(['name' => 'Bob', 'email_verified_at' => now()]);

    $manager = app(EditLockManager::class);
    $manager->acquire('pages', 15, $user1);

    // Bob forces takeover
    $takeover = $manager->forceTakeover('pages', 15, $user2);
    expect($takeover['acquired'])->toBeTrue()
        ->and($takeover['lock']['user_name'])->toBe('Bob')
        ->and($takeover['lock']['is_current_user'])->toBeTrue();
});

test('edit lock API endpoints reject unauthorized users and work with authorized users', function () {
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);

    $unauthorizedUser = User::factory()->create(['email_verified_at' => now()]);
    $authorizedUser = User::factory()->create(['email_verified_at' => now()]);
    $authorizedUser->givePermissionTo('pages.edit');

    // Unauthorized heartbeat
    $this->actingAs($unauthorizedUser)->postJson(route('edit-lock.heartbeat'), [
        'type' => 'pages',
        'id' => '101',
    ])->assertForbidden();

    // Unauthorized takeover
    $this->actingAs($unauthorizedUser)->postJson(route('edit-lock.takeover'), [
        'type' => 'pages',
        'id' => '101',
    ])->assertForbidden();

    // Authorized Heartbeat
    $response = $this->actingAs($authorizedUser)->postJson(route('edit-lock.heartbeat'), [
        'type' => 'pages',
        'id' => '101',
    ]);
    $response->assertOk()
        ->assertJsonPath('refreshed', true);

    // Authorized Release
    $releaseResponse = $this->actingAs($authorizedUser)->postJson(route('edit-lock.release'), [
        'type' => 'pages',
        'id' => '101',
    ]);
    $releaseResponse->assertOk()
        ->assertJsonPath('released', true);
});

test('table includes _lock metadata when row is locked', function () {
    $user1 = User::factory()->create(['name' => 'Editor User', 'email_verified_at' => now()]);
    $user2 = User::factory()->create(['name' => 'Viewer User', 'email_verified_at' => now()]);

    $page = Page::create([
        'title' => 'Sample Locked Page',
        'slug' => 'sample-locked-page',
        'template' => 'default',
        'status' => 'published',
    ]);

    $manager = app(EditLockManager::class);
    $manager->acquire('pages', $page->uuid ?: $page->id, $user1);

    $this->actingAs($user2);
    $table = (new PagesTable(request()))->toArray();

    $row = collect($table['rows'])->firstWhere('id', $page->uuid ?: $page->id);
    expect($row)->not->toBeNull()
        ->and($row)->toHaveKey('_lock')
        ->and($row['_lock']['is_locked'])->toBeTrue()
        ->and($row['_lock']['user_name'])->toBe('Editor User')
        ->and($row['_lock']['is_current_user'])->toBeFalse();
});

test('smart table settings can update enable_edit_lock', function () {
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->givePermissionTo('settings.general');

    $response = $this->actingAs($admin)->put(route('settings.smart-tables.update'), [
        'pagination_type' => 'compact',
        'show_column_visibility' => true,
        'show_export_button' => false,
        'enable_edit_lock' => false,
    ]);

    $response->assertRedirect();
    expect(filter_var(Setting::getValue('tables.enable_edit_lock'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();

    $manager = app(EditLockManager::class);
    expect($manager->isEnabled())->toBeFalse();
});

test('updating a page when locked by another user redirects back with error for web and returns 423 for json', function () {
    Setting::setValue('tables.enable_edit_lock', true);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);

    $user1 = User::factory()->create(['name' => 'Andre Franklin', 'email_verified_at' => now()]);
    $user2 = User::factory()->create(['name' => 'Other User', 'email_verified_at' => now()]);
    $user2->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Privacidade',
        'slug' => 'privacidade',
        'template' => 'default',
        'status' => 'draft',
    ]);

    $manager = app(EditLockManager::class);
    $manager->acquire('pages', $page->uuid ?: $page->id, $user1);

    // Standard Web Request (HTML form POST/PUT)
    $webResponse = $this->from(route('pages.edit', $page->uuid ?: $page->id))
        ->actingAs($user2)
        ->put(route('pages.update', $page->uuid ?: $page->id), [
            'title' => 'Privacidade Modificada',
            'slug' => 'privacidade',
            'template' => 'default',
            'status' => 'draft',
        ]);

    $webResponse->assertRedirect(route('pages.edit', $page->uuid ?: $page->id));
    $webResponse->assertSessionHas('error');

    // JSON / API Request
    $jsonResponse = $this->actingAs($user2)->putJson(route('pages.update', $page->uuid ?: $page->id), [
        'title' => 'Privacidade Modificada',
        'slug' => 'privacidade',
        'template' => 'default',
        'status' => 'draft',
    ]);

    $jsonResponse->assertStatus(423);
});

test('saving a page releases the edit lock and its revisions are reachable by uuid', function () {
    Setting::setValue('tables.enable_edit_lock', true);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->givePermissionTo('pages.edit');

    $page = Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'template' => 'default', 'status' => 'draft']);

    $manager = app(EditLockManager::class);
    $manager->acquire('pages', $page->uuid, $user);
    expect($manager->check('pages', $page->uuid, $user))->not->toBeNull();

    $this->actingAs($user)->getJson(route('revisions.index', ['type' => 'page', 'id' => $page->uuid]))
        ->assertOk()->assertJsonStructure(['revisions']);
    $this->actingAs($user)->getJson(route('revisions.index', ['type' => 'page', 'id' => $page->id]))
        ->assertNotFound();

    $this->actingAs($user)->put(route('pages.update', $page->uuid), [
        'title' => 'Sobre nós', 'slug' => 'sobre', 'template' => 'default', 'status' => 'draft',
    ])->assertRedirect();

    expect($manager->check('pages', $page->uuid, $user))->toBeNull();
});
