<?php

use App\Models\User;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blog.posts.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.delete', 'guard_name' => 'web']);

    $this->user->givePermissionTo(['blog.posts.view', 'blog.posts.create', 'blog.posts.edit', 'blog.posts.delete']);
});

test('updating a post with numeric category IDs succeeds without postgresql uuid errors', function () {
    $category = Category::create([
        'name' => 'Tech Updates',
        'slug' => 'tech-updates',
        'status' => 'published',
    ]);

    $post = Post::create([
        'title' => 'Sample Post',
        'slug' => 'sample-post',
        'status' => 'draft',
        'author_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->put(route('blog.posts.update', $post->uuid ?: $post->id), [
        'title' => 'Updated Post Title',
        'status' => 'published',
        'categories' => [$category->id], // Numeric category ID
        'tags' => ['laravel', 'php'],
    ]);

    $response->assertRedirect(route('blog.posts.index'));
    expect($post->fresh()->title)->toBe('Updated Post Title');
    expect($post->categories->pluck('id')->toArray())->toContain($category->id);
});

test('updating a post with uuid category strings succeeds', function () {
    $category = Category::create([
        'name' => 'Science',
        'slug' => 'science',
        'status' => 'published',
    ]);

    $post = Post::create([
        'title' => 'Science Article',
        'slug' => 'science-article',
        'status' => 'draft',
        'author_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->put(route('blog.posts.update', $post->uuid ?: $post->id), [
        'title' => 'Updated Science Article',
        'status' => 'published',
        'categories' => [$category->uuid], // UUID string
    ]);

    $response->assertRedirect(route('blog.posts.index'));
    expect($post->fresh()->title)->toBe('Updated Science Article');
    expect($post->categories->pluck('id')->toArray())->toContain($category->id);
});
