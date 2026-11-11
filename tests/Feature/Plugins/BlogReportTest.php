<?php

use App\Models\User;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blog.reports.view', 'guard_name' => 'web']);
    $this->user->givePermissionTo('blog.reports.view');
});

test('blog reports page renders successfully and passes array data to view', function () {
    $category = Category::create([
        'name' => 'Tecnologia',
        'slug' => 'tecnologia',
        'status' => 'published',
    ]);

    $post = Post::create([
        'title' => 'Post de Teste',
        'slug' => 'post-de-teste',
        'status' => 'published',
        'views' => 150,
        'author_id' => $this->user->id,
    ]);

    $post->categories()->attach($category->id);

    $response = $this->actingAs($this->user)->get('/app/blog/reports');

    $response->assertOk();
    $response->assertViewIs('blog::reports.index');
    $response->assertViewHas('viewsByCategory');
    $response->assertViewHas('postsByCategory');
});

test('blog report metric cards use the standard card head', function () {
    $html = $this->actingAs($this->user)->get('/app/blog/reports')->assertOk()->getContent();

    expect($html)
        ->not->toContain('flex flex-row items-center justify-between space-y-0 pb-2')
        ->toContain(__('blog::reports.metrics.total_posts'))
        ->toContain(__('blog::reports.metrics.top_category'))
        ->toContain('rounded-lg bg-primary/10 text-primary');
});
