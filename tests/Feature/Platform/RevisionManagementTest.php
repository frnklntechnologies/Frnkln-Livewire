<?php

use App\Models\Page;
use App\Models\Revision;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);
});

test('admin can view revisions of a page via json', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Página Original',
        'slug' => 'pagina-original',
        'template' => 'default',
        'status' => 'published',
    ]);

    // Make an edit to generate revision
    $page->update(['title' => 'Página Modificada']);

    $response = $this->actingAs($admin)
        ->getJson(route('revisions.index', ['type' => 'page', 'id' => $page->uuid]));

    $response->assertOk()
        ->assertJsonStructure(['revisions']);

    expect($response->json('revisions'))->toHaveCount(1);
});

test('admin can delete a single revision', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Página Teste',
        'slug' => 'pagina-teste',
        'template' => 'default',
        'status' => 'published',
    ]);

    $page->update(['title' => 'Página Atualizada']);
    $revision = $page->revisions()->first();

    $response = $this->actingAs($admin)
        ->delete(route('revisions.destroy', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]));

    $response->assertRedirect();
    expect($page->revisions()->count())->toBe(0);
});

test('admin can bulk delete multiple revisions', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Página Multi',
        'slug' => 'pagina-multi',
        'template' => 'default',
        'status' => 'published',
    ]);

    $page->update(['title' => 'Versão 2']);
    $page->update(['title' => 'Versão 3']);
    $page->update(['title' => 'Versão 4']);

    expect($page->revisions()->count())->toBe(3);

    $idsToDelete = $page->revisions()->take(2)->pluck('id')->all();

    $response = $this->actingAs($admin)
        ->deleteJson(route('revisions.bulk-destroy', ['type' => 'page', 'id' => $page->uuid]), [
            'ids' => $idsToDelete,
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'deleted' => 2,
        ]);

    expect($page->revisions()->count())->toBe(1);
});

test('admin can clear all revisions for a model', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Página Clear',
        'slug' => 'pagina-clear',
        'template' => 'default',
        'status' => 'published',
    ]);

    $page->update(['title' => 'Versão 2']);
    $page->update(['title' => 'Versão 3']);

    expect($page->revisions()->count())->toBe(2);

    $response = $this->actingAs($admin)
        ->deleteJson(route('revisions.clear', ['type' => 'page', 'id' => $page->uuid]));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'deleted' => 2,
        ]);

    expect($page->revisions()->count())->toBe(0);
});

test('unauthorized user cannot delete or bulk delete revisions', function () {
    $user = User::factory()->create();

    $page = Page::create([
        'title' => 'Página Restrita',
        'slug' => 'pagina-restrita',
        'template' => 'default',
        'status' => 'published',
    ]);

    $page->update(['title' => 'Versão Nova']);
    $revision = $page->revisions()->first();

    $this->actingAs($user)
        ->deleteJson(route('revisions.destroy', ['type' => 'page', 'id' => $page->uuid, 'revision' => $revision->id]))
        ->assertForbidden();

    $this->actingAs($user)
        ->deleteJson(route('revisions.bulk-destroy', ['type' => 'page', 'id' => $page->uuid]), ['ids' => [$revision->id]])
        ->assertForbidden();

    $this->actingAs($user)
        ->deleteJson(route('revisions.clear', ['type' => 'page', 'id' => $page->uuid]))
        ->assertForbidden();
});

test('accessing revisions using numeric id for uuid model returns 404', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Página Teste ID',
        'slug' => 'pagina-teste-id',
        'template' => 'default',
        'status' => 'published',
    ]);

    $this->actingAs($admin)
        ->getJson(route('revisions.index', ['type' => 'page', 'id' => $page->id]))
        ->assertNotFound();
});
