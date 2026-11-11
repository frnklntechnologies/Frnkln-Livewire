<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

test('all plugin admin index routes return successful responses without 500 errors', function (string $routeName) {
    if (! Route::has($routeName)) {
        test()->markTestSkipped("Route [{$routeName}] is not defined because plugin is not installed.");
    }

    /** @var TestCase $this */
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    $response = $this->actingAs($user)->get(route($routeName));

    expect($response->status())->toBeIn([200, 302])
        ->and($response->status())->not->toBe(500);
})->with([
    'blog.posts.index',
    'blueprints.index',
    'contacts.index',
    'faq.categories.index',
    'faq.items.index',
    'media.index',
    'media.api.index',
    'members.index',
    'slider.index',
]);
