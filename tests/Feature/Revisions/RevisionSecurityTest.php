<?php

use App\Models\Page;
use App\Models\User;
use Frnkln\Support\Locks\EditLockManager;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);
});

test('non-author user with pages.edit permission cannot revert or delete revisions of another authors page', function () {
    $author = User::factory()->create();
    $author->givePermissionTo('pages.edit');

    $otherUser = User::factory()->create();
    $otherUser->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Author Original Title',
        'slug' => 'author-page',
        'template' => 'default',
        'status' => 'published',
        'user_id' => $author->id,
    ]);

    $page->update(['title' => 'Author Updated Title']);
    $revision = $page->revisions()->first();
    expect($revision)->not->toBeNull();

    // Other user attempts to restore revision -> 403 Forbidden
    $this->actingAs($otherUser)
        ->post(route('revisions.restore', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertForbidden();

    // Other user attempts to delete revision -> 403 Forbidden
    $this->actingAs($otherUser)
        ->deleteJson(route('revisions.destroy', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertForbidden();

    // Other user attempts to bulk delete -> 403 Forbidden
    $this->actingAs($otherUser)
        ->deleteJson(route('revisions.bulk-destroy', ['type' => 'page', 'id' => $page->uuid]), ['ids' => [$revision->id]])
        ->assertForbidden();

    // Other user attempts to clear -> 403 Forbidden
    $this->actingAs($otherUser)
        ->deleteJson(route('revisions.clear', ['type' => 'page', 'id' => $page->uuid]))
        ->assertForbidden();

    // Author CAN restore revision
    $this->actingAs($author)
        ->post(route('revisions.restore', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertRedirect();
});

test('revision operations are rejected with 423 when another user holds an active edit lock', function () {
    $author = User::factory()->create();
    $author->givePermissionTo('pages.edit');

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Locked Page',
        'slug' => 'locked-page',
        'template' => 'default',
        'status' => 'published',
        'user_id' => $author->id,
    ]);

    $page->update(['title' => 'Locked Page V2']);
    $revision = $page->revisions()->first();

    // Acquire lock as author
    $lockManager = app(EditLockManager::class);
    $lockManager->acquire('pages', $page->uuid, $author);

    // Admin attempts to delete revision while page is locked by author -> 423 Locked
    $this->actingAs($admin)
        ->deleteJson(route('revisions.destroy', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertStatus(423);

    // Admin attempts to clear revisions -> 423 Locked
    $this->actingAs($admin)
        ->deleteJson(route('revisions.clear', ['type' => 'page', 'id' => $page->uuid]))
        ->assertStatus(423);

    // Admin attempts to restore -> 423 Locked
    $this->actingAs($admin)
        ->post(route('revisions.restore', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertStatus(423);

    // Release lock
    $lockManager->release('pages', $page->uuid, null, true);

    // Now admin can restore
    $this->actingAs($admin)
        ->post(route('revisions.restore', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertRedirect();
});
