<?php

use App\Models\Page;
use App\Models\User;
use Plugins\Blog\Models\Post;
use Plugins\MediaManager\Models\Folder;
use Plugins\Slider\Models\Slider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('findByIdentifier can find model by numeric id', function () {
    $user = User::factory()->create();

    $found = User::findByIdentifier($user->id);
    expect($found)->not->toBeNull();
    expect($found->id)->toBe($user->id);

    $foundByStringId = User::findByIdentifier((string) $user->id);
    expect($foundByStringId)->not->toBeNull();
    expect($foundByStringId->id)->toBe($user->id);
});

test('findByIdentifier can find model by uuid', function () {
    $user = User::factory()->create();

    $found = User::findByIdentifier($user->uuid);
    expect($found)->not->toBeNull();
    expect($found->id)->toBe($user->id);
});

test('findByIdentifier returns null for invalid identifier without query error', function () {
    $found = User::findByIdentifier('not-a-valid-uuid-or-id');
    expect($found)->toBeNull();
});

test('folder findByIdentifier works with numeric id and uuid', function () {
    $user = User::factory()->create();
    $folder = Folder::create([
        'user_id' => $user->id,
        'name' => 'Test Folder',
    ]);

    expect(Folder::findByIdentifier($folder->id)?->id)->toBe($folder->id);
    expect(Folder::findByIdentifier($folder->uuid)?->id)->toBe($folder->id);
    expect(Folder::findByIdentifier('invalid-id'))->toBeNull();
});

test('resolveRouteBinding strictly requires uuid and rejects numeric id', function () {
    $user = User::factory()->create();

    expect($user->resolveRouteBinding($user->uuid)?->id)->toBe($user->id);
    expect($user->resolveRouteBinding($user->id))->toBeNull();
    expect($user->resolveRouteBinding((string) $user->id))->toBeNull();
    expect($user->resolveRouteBinding('not-a-valid-uuid'))->toBeNull();
});

test('accessing page by uuid succeeds but by id returns 404', function () {
    $admin = User::factory()->create();
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'UUID Route Test Page',
        'slug' => 'uuid-route-test-page',
        'template' => 'default',
        'status' => 'published',
    ]);

    // Access via UUID succeeds
    $this->actingAs($admin)
        ->get(route('pages.edit', $page->uuid))
        ->assertOk();

    // Access via numeric ID returns 404
    $this->actingAs($admin)
        ->get(route('pages.edit', $page->id))
        ->assertNotFound();
});

test('accessing blog post by uuid succeeds but by id returns 404', function () {
    $admin = User::factory()->create();
    Permission::firstOrCreate(['name' => 'blog.posts.edit', 'guard_name' => 'web']);
    $admin->givePermissionTo('blog.posts.edit');

    $post = Post::create([
        'author_id' => $admin->id,
        'title' => 'UUID Blog Post Test',
        'slug' => 'uuid-blog-post-test',
        'status' => 'published',
    ]);

    // Access via UUID succeeds
    $this->actingAs($admin)
        ->get(route('blog.posts.edit', $post->uuid))
        ->assertOk();

    // Access via numeric ID returns 404
    $this->actingAs($admin)
        ->get(route('blog.posts.edit', $post->id))
        ->assertNotFound();
});

test('accessing slider by uuid succeeds but by id returns 404', function () {
    $admin = User::factory()->create();
    Permission::firstOrCreate(['name' => 'slider.edit', 'guard_name' => 'web']);
    $admin->givePermissionTo('slider.edit');

    $slider = Slider::create([
        'name' => 'UUID Slider Test',
        'key' => 'uuid-slider-test',
        'status' => 'published',
    ]);

    // Access via UUID succeeds
    $this->actingAs($admin)
        ->get(route('slider.edit', $slider->uuid))
        ->assertOk();

    // Access via numeric ID returns 404
    $this->actingAs($admin)
        ->get(route('slider.edit', $slider->id))
        ->assertNotFound();
});
