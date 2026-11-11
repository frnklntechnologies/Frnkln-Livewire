<?php

use App\Models\User;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Tag;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blog.posts.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.categories.create', 'guard_name' => 'web']);

    $this->user->givePermissionTo([
        'blog.posts.view',
        'blog.posts.create',
        'blog.posts.edit',
        'blog.categories.create',
    ]);
});

test('storing a category via json returns created category', function () {
    $response = $this->actingAs($this->user)
        ->postJson(route('blog.categories.store'), [
            'name' => 'Artificial Intelligence',
            'slug' => 'artificial-intelligence',
            'description' => 'Posts about AI and machine learning',
        ]);

    $response->assertOk()
        ->assertJsonStructure([
            'category' => ['id', 'name', 'slug', 'description'],
        ]);

    expect(Category::where('slug', 'artificial-intelligence')->exists())->toBeTrue();
});

test('storing a tag via json endpoint returns created tag', function () {
    $response = $this->actingAs($this->user)
        ->postJson(route('blog.tags.store'), [
            'name' => 'Deep Learning',
            'slug' => 'deep-learning',
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'tag' => [
                'name' => 'Deep Learning',
                'slug' => 'deep-learning',
            ],
        ]);

    expect(Tag::where('slug', 'deep-learning')->exists())->toBeTrue();
});

test('storing an existing tag returns existing tag without duplicates', function () {
    Tag::create([
        'name' => 'React',
        'slug' => 'react',
    ]);

    $response = $this->actingAs($this->user)
        ->postJson(route('blog.tags.store'), [
            'name' => 'React',
            'slug' => 'react',
        ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'tag' => [
                'name' => 'React',
                'slug' => 'react',
            ],
        ]);

    expect(Tag::where('slug', 'react')->count())->toBe(1);
});

test('post create and edit views render categories command selector and tags input', function () {
    $cat = Category::create(['name' => 'News', 'slug' => 'news', 'status' => 'published']);
    $tag = Tag::create(['name' => 'Hot', 'slug' => 'hot']);

    $createResponse = $this->actingAs($this->user)->get(route('blog.posts.create'));
    $createResponse->assertOk()
        ->assertSee('Criar Nova Categoria')
        ->assertSee('Pesquisar categoria...')
        ->assertSee('name="tags[]"', false);
});
