<?php

use App\Models\User;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Tables\CategoriesTable;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blog.categories.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.categories.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.categories.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.categories.delete', 'guard_name' => 'web']);

    $this->user->givePermissionTo(['blog.categories.view', 'blog.categories.create', 'blog.categories.edit', 'blog.categories.delete']);
});

test('categories table transformRows outputs uuid as row id', function () {
    $category = Category::create([
        'name' => 'Technology',
        'slug' => 'technology',
        'status' => 'published',
    ]);

    expect($category->uuid)->not->toBeNull();
    expect(Str::isUuid($category->uuid))->toBeTrue();

    $table = (new CategoriesTable(request()))->toArray();
    $firstRow = $table['rows'][0] ?? null;

    expect($firstRow)->not->toBeNull();
    expect($firstRow['id'])->toBe($category->uuid);
    expect($firstRow['uuid'])->toBe($category->uuid);
    expect($firstRow['_id'])->toBe($category->id);
});

test('category edit route resolves via uuid', function () {
    $category = Category::create([
        'name' => 'Design',
        'slug' => 'design',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->user)->get(route('blog.categories.edit', $category->uuid));

    $response->assertOk();
    $response->assertViewIs('blog::categories.edit');
    $response->assertViewHas('category');
    expect($response->viewData('category')->name)->toBe('Design')
        ->and($response->viewData('category')->uuid)->toBe($category->uuid);
});

test('category edit route returns 404 when accessed via numeric id', function () {
    $category = Category::create([
        'name' => 'Architecture',
        'slug' => 'architecture',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->user)->get(route('blog.categories.edit', $category->id));

    $response->assertNotFound();
});

test('category route returns 404 cleanly for invalid uuid or non-existent record', function () {
    $response = $this->actingAs($this->user)->get(route('blog.categories.edit', 'invalid-uuid-format'));

    $response->assertNotFound();
});
