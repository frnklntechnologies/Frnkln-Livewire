<?php

use App\Models\User;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Plugins\Faq\Models\FaqItem;
use Plugins\MediaManager\Models\Media;
use Plugins\Members\Models\Member;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create(['name' => 'Admin Tester']);
    $this->admin->assignRole($role);
});

function searchTitles(array $results): array
{
    return array_column($results, 'title');
}

test('global search ignores case and accents', function (string $query) {
    User::factory()->create(['name' => 'André Franklin', 'email' => 'andre@example.com']);

    $titles = searchTitles($this->actingAs($this->admin)->getJson(route('search', ['q' => $query]))->assertOk()->json());

    expect($titles)->toContain('André Franklin');
})->with(['andre', 'Andre', 'ANDRE', 'André', 'ndré fr']);

test('global search finds items from plugins', function () {
    $post = Post::create(['title' => 'Promoção de Verão', 'slug' => 'promocao-de-verao', 'status' => 'published', 'author_id' => $this->admin->id]);
    $category = Category::create(['name' => 'Finanças', 'slug' => 'financas', 'status' => 'published']);
    $post->categories()->attach($category->id);
    Member::create(['name' => 'Joana Conceição', 'email' => 'joana@example.com', 'password' => 'secret-pass', 'is_active' => true]);
    FaqItem::create(['question' => 'Como funciona a promoção?', 'answer' => 'Explicação', 'status' => 'published', 'order' => 1]);
    Media::create(['user_id' => $this->admin->id, 'name' => 'banner-promocao.jpg', 'path' => 'media/banner.jpg', 'mime_type' => 'image/jpeg', 'size' => 2048, 'type' => 'image']);

    $titles = searchTitles($this->actingAs($this->admin)->getJson(route('search', ['q' => 'promocao']))->assertOk()->json());

    expect($titles)->toContain('Promoção de Verão')
        ->toContain('Como funciona a promoção?')
        ->toContain('banner-promocao.jpg');

    $titles = searchTitles($this->actingAs($this->admin)->getJson(route('search', ['q' => 'conceicao']))->assertOk()->json());
    expect($titles)->toContain('Joana Conceição');

    $titles = searchTitles($this->actingAs($this->admin)->getJson(route('search', ['q' => 'FINANCAS']))->assertOk()->json());
    expect($titles)->toContain('Finanças');
});

test('plugin search results still respect permissions', function () {
    Post::create(['title' => 'Post Restrito', 'slug' => 'post-restrito', 'status' => 'published', 'author_id' => $this->admin->id]);

    $results = $this->actingAs(User::factory()->create())->getJson(route('search', ['q' => 'restrito']))->assertOk()->json();

    expect($results)->toBeEmpty();
});
