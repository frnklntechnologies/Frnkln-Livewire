<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('authenticated request to admin pages returns Blade view instead of Inertia SPA', function () {
    Gate::before(fn () => true);
    $user = User::first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/app/pages');

    $response->assertOk();
    expect($response->getContent())
        ->toContain('data-table-id="PagesTable"')
        ->not->toContain('data-page="');
});

test('request to admin pages returns Blade view directly', function () {
    Gate::before(fn () => true);
    $user = User::first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/app/pages');

    $response->assertOk();
    expect($response->getContent())
        ->toContain('data-table-id="PagesTable"')
        ->not->toContain('data-page="');
});

test('authenticated request to admin dashboard returns Blade dashboard view', function () {
    Gate::before(fn () => true);
    $user = User::first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/app');

    $response->assertOk();
    expect($response->getContent())
        ->toContain('Painel')
        ->not->toContain('data-page="');
});

test('authenticated request to smart tables settings returns Blade settings view', function () {
    Gate::before(fn () => true);
    $user = User::first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/app/settings/smart-tables');

    $response->assertOk();
    expect($response->getContent())
        ->toContain('SmartTables')
        ->not->toContain('data-page="');
});

test('authenticated request to active plugin returns Blade view', function () {
    Gate::before(fn () => true);
    $user = User::first() ?? User::factory()->create();

    $response = $this->actingAs($user)->get('/app/faq/items');

    $response->assertOk();
    expect($response->getContent())
        ->not->toContain('data-page="');
});
