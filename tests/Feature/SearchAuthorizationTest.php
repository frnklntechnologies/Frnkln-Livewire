<?php

use App\Models\KanbanColumn;
use App\Models\KanbanTask;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'users.view']);
    Permission::firstOrCreate(['name' => 'roles.view']);
    Permission::firstOrCreate(['name' => 'pages.view']);
    Permission::firstOrCreate(['name' => 'menus.view']);
    Permission::firstOrCreate(['name' => 'kanban.view']);

    $this->user = User::factory()->create();
});

test('unauthorized user cannot find restricted entities in search', function () {
    User::factory()->create(['name' => 'Secret User', 'email' => 'secret@example.com']);
    Role::create(['name' => 'Secret Role', 'guard_name' => 'web']);
    Page::create(['title' => 'Secret Page', 'slug' => 'secret-page', 'status' => 'published']);
    Menu::create(['name' => 'Secret Menu', 'slug' => 'secret-menu', 'location' => 'header', 'status' => 'active']);

    $column = KanbanColumn::create(['name' => 'Todo', 'order' => 0]);
    KanbanTask::create([
        'column_id' => $column->id,
        'title' => 'Secret Task',
        'order' => 0,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('search', ['q' => 'Secret']));

    $response->assertOk();
    $results = $response->json();
    expect($results)->toBeEmpty();
});

test('user with users.view can find users but not other restricted entities', function () {
    $this->user->givePermissionTo('users.view');

    User::factory()->create(['name' => 'Special Candidate', 'email' => 'candidate@example.com']);
    Page::create(['title' => 'Special Candidate Document', 'slug' => 'candidate-doc', 'status' => 'published']);

    $response = $this->actingAs($this->user)->getJson(route('search', ['q' => 'Special Candidate']));

    $response->assertOk();
    $results = $response->json();

    expect($results)->not->toBeEmpty();
    $types = collect($results)->pluck('type')->unique()->toArray();
    expect($types)->toBe([__('search.types.user')]);
});

test('user with roles.view can find roles', function () {
    $this->user->givePermissionTo('roles.view');

    Role::create(['name' => 'Special Coordinator', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)->getJson(route('search', ['q' => 'Special Coordinator']));

    $response->assertOk();
    $results = $response->json();

    expect($results)->not->toBeEmpty();
    expect(collect($results)->firstWhere('title', 'Special Coordinator')['type'])->toBe(__('search.types.role'));
});

test('user with kanban.view can find kanban tasks', function () {
    $this->user->givePermissionTo('kanban.view');

    $column = KanbanColumn::create(['name' => 'Backlog', 'order' => 0]);
    KanbanTask::create([
        'column_id' => $column->id,
        'title' => 'Deploy Kanban Feature',
        'order' => 0,
        'created_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('search', ['q' => 'Deploy Kanban']));

    $response->assertOk();
    $results = $response->json();

    expect($results)->not->toBeEmpty();
    expect(collect($results)->firstWhere('title', 'Deploy Kanban Feature')['type'])->toBe(__('search.types.kanban'));
});

test('search results respect current application locale', function () {
    $this->user->givePermissionTo('users.view');
    User::factory()->create(['name' => 'Bilingual Candidate', 'email' => 'bilingual@example.com']);

    $responsePt = $this->withSession(['locale' => 'pt_BR'])
        ->actingAs($this->user)
        ->getJson(route('search', ['q' => 'Bilingual Candidate']));
    $responsePt->assertOk();
    expect(collect($responsePt->json())->first()['type'])->toBe('Usuário');

    $responseEn = $this->withSession(['locale' => 'en'])
        ->actingAs($this->user)
        ->getJson(route('search', ['q' => 'Bilingual Candidate']));
    $responseEn->assertOk();
    expect(collect($responseEn->json())->first()['type'])->toBe('User');
});
