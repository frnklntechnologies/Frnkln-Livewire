<?php

use App\Models\User;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole($role);

    $this->category = Category::create(['name' => 'Finanças', 'slug' => 'financas', 'status' => 'published']);
    $this->inCategory = Post::create(['title' => 'Post da Categoria', 'slug' => 'post-da-categoria', 'status' => 'published', 'author_id' => $this->admin->id]);
    $this->inCategory->categories()->attach($this->category->id);
    Post::create(['title' => 'Post de Outra Categoria', 'slug' => 'post-outra', 'status' => 'published', 'author_id' => $this->admin->id]);
});

test('category edit page lists only the posts of that category in a smart table', function () {
    $response = $this->actingAs($this->admin)->get(route('blog.categories.edit', $this->category->uuid))->assertOk();

    $table = $response->viewData('postsTable');

    expect($table['id'])->toBe('CategoryPostsTable')
        ->and(array_column($table['rows'], 'title'))->toBe(['Post da Categoria'])
        ->and($response->getContent())->toContain('Post da Categoria')
        ->not->toContain('Post de Outra Categoria');
});

test('category posts table is hidden without permission to view posts', function () {
    Permission::firstOrCreate(['name' => 'blog.categories.edit', 'guard_name' => 'web']);
    $editor = User::factory()->create();
    $editor->givePermissionTo('blog.categories.edit');

    $response = $this->actingAs($editor)->get(route('blog.categories.edit', $this->category->uuid))->assertOk();

    expect($response->viewData('postsTable'))->toBeNull();
});

test('deleting a post from the category page returns to the category page', function () {
    $categoryUrl = route('blog.categories.edit', $this->category->uuid);

    $this->actingAs($this->admin)
        ->from($categoryUrl)
        ->delete(route('blog.posts.destroy', $this->inCategory->uuid))
        ->assertRedirect($categoryUrl);

    $this->actingAs($this->admin)
        ->from(route('blog.posts.edit', $this->inCategory->uuid))
        ->delete(route('blog.posts.destroy', Post::where('slug', 'post-outra')->value('uuid')))
        ->assertRedirect(route('blog.posts.edit', $this->inCategory->uuid));
});

test('deleting a post from its own edit page goes to the posts index', function () {
    $editUrl = route('blog.posts.edit', $this->inCategory->uuid);

    $this->actingAs($this->admin)
        ->from($editUrl)
        ->delete(route('blog.posts.destroy', $this->inCategory->uuid))
        ->assertRedirect(route('blog.posts.index'));
});
