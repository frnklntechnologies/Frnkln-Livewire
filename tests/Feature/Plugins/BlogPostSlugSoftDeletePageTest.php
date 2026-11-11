<?php

use App\Models\Page;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blog.posts.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.delete', 'guard_name' => 'web']);

    $this->user->givePermissionTo(['blog.posts.view', 'blog.posts.create', 'blog.posts.edit', 'blog.posts.delete']);
});

test('creating a post with the same slug as a soft-deleted page succeeds', function () {
    // Create a page and soft delete it
    $page = Page::create([
        'title' => 'Teste',
        'slug' => 'teste',
        'status' => 'published',
    ]);
    $page->delete();

    expect(Page::withTrashed()->where('slug', 'teste')->exists())->toBeTrue();
    expect(Page::where('slug', 'teste')->exists())->toBeFalse();

    $response = $this->actingAs($this->user)->post(route('blog.posts.store'), [
        'title' => 'Teste',
        'slug' => 'teste',
        'status' => 'published',
        'content' => 'Conteúdo de teste',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('blog_posts', [
        'title' => 'Teste',
        'slug' => 'teste',
    ]);
});

test('creating a post with the same slug as an active page returns validation error', function () {
    Page::create([
        'title' => 'Página Ativa',
        'slug' => 'pagina-ativa',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->user)->post(route('blog.posts.store'), [
        'title' => 'Página Ativa',
        'slug' => 'pagina-ativa',
        'status' => 'published',
        'content' => 'Conteúdo de teste',
    ]);

    $response->assertSessionHasErrors('slug');
    $this->assertDatabaseMissing('blog_posts', [
        'slug' => 'pagina-ativa',
    ]);
});

test('creating a post without slug auto-generates slug and succeeds even if soft-deleted page exists', function () {
    $page = Page::create([
        'title' => 'Meu Artigo Especial',
        'slug' => 'meu-artigo-especial',
        'status' => 'published',
    ]);
    $page->delete();

    $response = $this->actingAs($this->user)->post(route('blog.posts.store'), [
        'title' => 'Meu Artigo Especial',
        'status' => 'published',
        'content' => 'Conteúdo automático',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('blog_posts', [
        'title' => 'Meu Artigo Especial',
        'slug' => 'meu-artigo-especial',
    ]);
});
