<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'cleanup.manage']);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('cleanup.manage');

    $this->user = User::factory()->create();
});

test('guests are redirected to login when accessing cleanup', function () {
    $this->get(route('cleanup.index'))->assertRedirect(route('login'));
});

test('unauthorized users without cleanup.manage permission receive 403', function () {
    $this->actingAs($this->user)->get(route('cleanup.index'))->assertForbidden();
    $this->actingAs($this->user)->post(route('cleanup.clear'), ['type' => 'cache'])->assertForbidden();
    $this->actingAs($this->user)->post(route('cleanup.clear-all'))->assertForbidden();
});

test('authorized users can access cleanup index and view cache items', function () {
    $response = $this->actingAs($this->admin)->get(route('cleanup.index'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.platform.cleanup.index')
        ->assertViewHas('items');
});

test('user can clear individual caches', function (string $type) {
    $response = $this->actingAs($this->admin)->post(route('cleanup.clear'), [
        'type' => $type,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->admin->id,
        'event' => 'system_cleanup_executed',
    ]);
})->with(['cache', 'views', 'config', 'routes', 'logs', 'events']);

test('user can clear all system caches and logs at once', function () {
    $response = $this->actingAs($this->admin)->post(route('cleanup.clear-all'));

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->admin->id,
        'event' => 'system_cleanup_all_executed',
    ]);
});

test('validation rejects invalid cleanup type', function () {
    $response = $this->actingAs($this->admin)->post(route('cleanup.clear'), [
        'type' => 'invalid_type',
    ]);

    $response->assertSessionHasErrors(['type']);
});
