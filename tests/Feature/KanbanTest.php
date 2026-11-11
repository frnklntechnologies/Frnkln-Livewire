<?php

use App\Models\KanbanColumn;
use App\Models\KanbanTask;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    foreach (['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

test('unauthenticated user cannot view kanban board', function () {
    $response = $this->get(route('kanban.index'));
    $response->assertRedirect(route('login'));
});

test('user without kanban.view permission cannot view kanban board', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('kanban.index'));
    $response->assertForbidden();
});

test('authenticated user with permissions can view the kanban board', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $response = $this->get(route('kanban.index'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.kanban.index')
        ->assertViewHas('columns')
        ->assertViewHas('users')
        ->assertViewHas('filters');
});

test('authenticated user can create a kanban column', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $response = $this->post(route('kanban.columns.store'), [
        'name' => 'Review',
        'color' => '#8b5cf6',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('kanban_columns', [
        'name' => 'Review',
        'color' => '#8b5cf6',
    ]);
});

test('authenticated user can create and update a kanban task', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $column = KanbanColumn::firstOrCreate(
        ['name' => 'Backlog'],
        ['color' => '#64748b', 'order' => 1]
    );

    $response = $this->post(route('kanban.tasks.store'), [
        'column_id' => $column->id,
        'title' => 'Test Stripe Integration',
        'description' => 'Test description for stripe integration',
        'priority' => 'high',
        'due_date' => '2026-09-20',
        'assignee_ids' => [$user->uuid],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('kanban_tasks', [
        'title' => 'Test Stripe Integration',
        'priority' => 'high',
        'progress' => 0,
    ]);

    $task = KanbanTask::where('title', 'Test Stripe Integration')->first();
    expect($task)->not->toBeNull();

    $updateResponse = $this->put(route('kanban.tasks.update', $task), [
        'column_id' => $column->id,
        'title' => 'Updated Stripe Task',
        'priority' => 'urgent',
    ]);

    $updateResponse->assertRedirect();
    $this->assertDatabaseHas('kanban_tasks', [
        'id' => $task->id,
        'title' => 'Updated Stripe Task',
        'priority' => 'urgent',
        'progress' => 0,
    ]);
});

test('authenticated user can reorder tasks', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $col1 = KanbanColumn::create(['name' => 'Col1', 'order' => 1]);
    $col2 = KanbanColumn::create(['name' => 'Col2', 'order' => 2]);

    $task1 = KanbanTask::create([
        'column_id' => $col1->id,
        'title' => 'Task 1',
        'priority' => 'low',
        'order' => 1,
        'created_by' => $user->id,
    ]);

    $task2 = KanbanTask::create([
        'column_id' => $col1->id,
        'title' => 'Task 2',
        'priority' => 'low',
        'order' => 2,
        'created_by' => $user->id,
    ]);

    $response = $this->post(route('kanban.tasks.reorder'), [
        'tasks' => [
            ['id' => $task1->uuid, 'column_id' => $col2->uuid, 'order' => 1],
            ['id' => $task2->uuid, 'column_id' => $col1->uuid, 'order' => 1],
        ],
    ]);

    $response->assertRedirect();
    expect($task1->fresh()->column_id)->toBe($col2->id);
    expect($task2->fresh()->column_id)->toBe($col1->id);
});

test('authenticated user can reorder tasks via json ajax', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $col1 = KanbanColumn::create(['name' => 'Col1', 'order' => 1]);
    $col2 = KanbanColumn::create(['name' => 'Col2', 'order' => 2]);

    $task1 = KanbanTask::create([
        'column_id' => $col1->id,
        'title' => 'Task 1',
        'priority' => 'low',
        'order' => 1,
        'created_by' => $user->id,
    ]);

    $response = $this->postJson(route('kanban.tasks.reorder'), [
        'tasks' => [
            ['id' => $task1->uuid, 'column_id' => $col2->uuid, 'order' => 1],
        ],
    ]);

    $response->assertOk();
    $response->assertJson(['success' => true]);
    expect($task1->fresh()->column_id)->toBe($col2->id);
});

test('authenticated user can add comment and manage checklist with progress calculation', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view', 'kanban.create', 'kanban.edit', 'kanban.delete']);
    $this->actingAs($user);

    $col = KanbanColumn::create(['name' => 'Col', 'order' => 1]);
    $task = KanbanTask::create([
        'column_id' => $col->id,
        'title' => 'Task with checklist',
        'priority' => 'low',
        'order' => 1,
        'created_by' => $user->id,
    ]);

    $commentResponse = $this->post(route('kanban.tasks.comments.store', $task), [
        'content' => 'First test comment',
    ]);
    $commentResponse->assertSessionHasNoErrors();
    $commentResponse->assertRedirect();
    $this->assertDatabaseHas('kanban_task_comments', [
        'task_id' => $task->id,
        'content' => 'First test comment',
    ]);

    $checklistResponse1 = $this->post(route('kanban.tasks.checklists.store', $task), [
        'title' => 'Subtask 1',
    ]);
    $checklistResponse1->assertRedirect();
    expect($task->fresh()->progress)->toBe(0);

    $checklistResponse2 = $this->post(route('kanban.tasks.checklists.store', $task), [
        'title' => 'Subtask 2',
    ]);
    $checklistResponse2->assertRedirect();
    expect($task->fresh()->progress)->toBe(0);

    $item1 = $task->checklists()->where('title', 'Subtask 1')->first();
    $this->patch(route('kanban.checklists.toggle', $item1));
    expect($item1->fresh()->is_completed)->toBeTrue();
    expect($task->fresh()->progress)->toBe(50);

    // Delete item2 and verify progress becomes 100% (1/1 completed)
    $item2 = $task->checklists()->where('title', 'Subtask 2')->first();
    $deleteResponse = $this->delete(route('kanban.checklists.destroy', $item2));
    $deleteResponse->assertRedirect();
    expect($task->fresh()->progress)->toBe(100);
});

test('authenticated user can filter kanban by assignee uuid', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.view']);
    $this->actingAs($user);

    // Test with UUID string
    $responseWithUuid = $this->get(route('kanban.index', ['assignee_id' => $user->uuid]));
    $responseWithUuid->assertOk();
});

test('server-side validation rejects invalid task creation payload', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['kanban.create']);
    $this->actingAs($user);

    $response = $this->post(route('kanban.tasks.store'), [
        'column_id' => 'non-existent-column',
        'title' => '',
        'priority' => 'invalid-priority',
    ]);

    $response->assertSessionHasErrors(['column_id', 'title', 'priority']);
});

test('unauthorized user cannot delete another user comment', function () {
    $author = User::factory()->create();
    $author->givePermissionTo(['kanban.view', 'kanban.create']);
    $otherUser = User::factory()->create();
    $otherUser->givePermissionTo(['kanban.view']);

    $col = KanbanColumn::create(['name' => 'Col', 'order' => 1]);
    $task = KanbanTask::create([
        'column_id' => $col->id,
        'title' => 'Task',
        'priority' => 'low',
        'order' => 1,
        'created_by' => $author->id,
    ]);

    $comment = $task->comments()->create([
        'user_id' => $author->id,
        'content' => 'Author comment',
    ]);

    // Other user attempts to delete comment without kanban.delete permission
    $this->actingAs($otherUser);
    $response = $this->delete(route('kanban.comments.destroy', $comment));
    $response->assertForbidden();

    // Author can delete comment
    $this->actingAs($author);
    $deleteResponse = $this->delete(route('kanban.comments.destroy', $comment));
    $deleteResponse->assertRedirect();
    $this->assertDatabaseMissing('kanban_task_comments', ['id' => $comment->id]);
});

test('task assignee who is not author or task creator cannot delete other user comment or attachment', function () {
    $creator = User::factory()->create();
    $creator->givePermissionTo(['kanban.view', 'kanban.create']);

    $commentAuthor = User::factory()->create();
    $commentAuthor->givePermissionTo(['kanban.view', 'kanban.create']);

    $assignee = User::factory()->create();
    $assignee->givePermissionTo(['kanban.view', 'kanban.create']);

    $col = KanbanColumn::create(['name' => 'Review', 'order' => 1]);
    $task = KanbanTask::create([
        'column_id' => $col->id,
        'title' => 'Assigned Task',
        'priority' => 'medium',
        'order' => 1,
        'created_by' => $creator->id,
    ]);

    // Assign $assignee to task
    $task->assignees()->attach($assignee->id);

    $comment = $task->comments()->create([
        'user_id' => $commentAuthor->id,
        'content' => 'Colleague comment',
    ]);

    $attachment = $task->attachments()->create([
        'user_id' => $commentAuthor->id,
        'file_name' => 'doc.pdf',
        'file_path' => '/storage/kanban-attachments/doc.pdf',
        'file_size' => 1024,
        'file_type' => 'application/pdf',
    ]);

    // Assignee tries to delete comment -> 403 Forbidden
    $this->actingAs($assignee);
    $this->delete(route('kanban.comments.destroy', $comment))->assertForbidden();
    $this->assertDatabaseHas('kanban_task_comments', ['id' => $comment->id]);

    // Assignee tries to delete attachment -> 403 Forbidden
    $this->delete(route('kanban.attachments.destroy', $attachment))->assertForbidden();
    $this->assertDatabaseHas('kanban_task_attachments', ['id' => $attachment->id]);

    // Task creator CAN delete comment and attachment
    $this->actingAs($creator);
    $this->delete(route('kanban.comments.destroy', $comment))->assertRedirect();
    $this->assertDatabaseMissing('kanban_task_comments', ['id' => $comment->id]);
});
