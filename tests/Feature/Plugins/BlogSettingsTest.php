<?php

use App\Models\AuditLog;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'blog.manage', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('blog.manage');
});

test('saving blog settings stores the values and records an audit event', function () {
    $page = Page::create(['title' => 'Blog', 'slug' => 'blog-settings-test', 'status' => 'published', 'user_id' => $this->admin->id]);

    $this->actingAs($this->admin)->put(route('settings.blog.update'), [
        'blog_page' => $page->id,
        'posts_per_page' => 8,
        'enable_schema' => '1',
        'schema_type' => 'NewsArticle',
    ])->assertRedirect()->assertSessionHas('success');

    expect(Setting::getValue('blog.posts_per_page'))->toBe('8')
        ->and(Setting::getValue('blog.schema_type'))->toBe('NewsArticle');

    $log = AuditLog::query()->where('event', 'blog.settings.updated')->first();
    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->auditable_type)->toBe(Setting::class);
});

test('the blog settings save button is aligned to the left like the other settings pages', function () {
    $this->actingAs($this->admin)->get(route('settings.blog'))
        ->assertOk()
        ->assertSee('flex items-center justify-start gap-3 pt-4 border-t', false);
});
