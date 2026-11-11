<?php

use App\Models\Notification;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Plugins\Blog\Models\Post;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'media.files.upload', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blog.posts.edit', 'guard_name' => 'web']);
});

test('creating a page sends content notification to admins including the author', function () {
    $author = User::factory()->create();
    $author->assignRole('Admin');
    $author->givePermissionTo('pages.create');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $this->actingAs($author)
        ->post(route('pages.store'), [
            'title' => 'Nova Página Institucional',
            'slug' => 'nova-pagina-institucional',
            'template' => 'default',
            'status' => 'published',
        ])
        ->assertRedirect(route('pages.index'));

    $notification = Notification::where('type', 'content.page.created')->first();
    expect($notification)->not->toBeNull();

    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'content.page.created')->exists())->toBeTrue();
    expect(Notification::where('user_id', $author->id)->where('type', 'content.page.created')->exists())->toBeTrue();
});

test('updating a page sends content notification to admins', function () {
    $editor = User::factory()->create();
    $editor->assignRole('Admin');
    $editor->givePermissionTo('pages.edit');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $page = Page::create([
        'title' => 'Página Original',
        'slug' => 'pagina-original',
        'template' => 'default',
        'status' => 'published',
    ]);

    $this->actingAs($editor)
        ->put(route('pages.update', $page), [
            'title' => 'Página Modificada',
            'slug' => 'pagina-modificada',
            'template' => 'default',
            'status' => 'published',
        ])
        ->assertRedirect(route('pages.index'));

    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'content.page.updated')->exists())->toBeTrue();
    expect(Notification::where('user_id', $editor->id)->where('type', 'content.page.updated')->exists())->toBeTrue();
});

test('content notifications respect user content category preference', function () {
    $author = User::factory()->create();
    $author->assignRole('Admin');
    $author->givePermissionTo('pages.create');

    $adminWithoutContent = User::factory()->create([
        'notification_preferences' => [
            'enabled' => true,
            'categories' => [
                'security' => true,
                'system' => true,
                'content' => false,
            ],
        ],
    ]);
    $adminWithoutContent->assignRole('Admin');

    $this->actingAs($author)
        ->post(route('pages.store'), [
            'title' => 'Página Teste',
            'slug' => 'pagina-teste',
            'template' => 'default',
            'status' => 'published',
        ])
        ->assertRedirect(route('pages.index'));

    expect(Notification::where('user_id', $adminWithoutContent->id)->where('type', 'content.page.created')->exists())->toBeFalse();
});

test('uploading media sends content notification to admins including uploader', function () {
    Storage::fake('public');

    $uploader = User::factory()->create();
    $uploader->assignRole('Admin');
    $uploader->givePermissionTo('media.files.upload');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $file = UploadedFile::fake()->image('banner.jpg', 600, 400);

    $this->actingAs($uploader)
        ->post(route('media.store'), [
            'files' => [$file],
        ])
        ->assertRedirect();

    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'content.media.uploaded')->exists())->toBeTrue();
    expect(Notification::where('user_id', $uploader->id)->where('type', 'content.media.uploaded')->exists())->toBeTrue();
});

test('publishing a blog post sends content notification to admins including writer with uuid actionUrl', function () {
    $writer = User::factory()->create();
    $writer->assignRole('Admin');
    $writer->givePermissionTo(['blog.posts.create', 'blog.posts.edit']);

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $this->actingAs($writer)
        ->post(route('blog.posts.store'), [
            'title' => 'Novo Artigo sobre Tecnologia',
            'status' => 'published',
        ])
        ->assertRedirect(route('blog.posts.index'));

    $notification = Notification::where('type', 'content.post.published')->first();
    expect($notification)->not->toBeNull();
    $post = Post::where('title', 'Novo Artigo sobre Tecnologia')->first();
    expect($notification->action_url)->toContain($post->uuid);
    expect($notification->action_url)->not->toContain("/{$post->id}/edit");

    $this->actingAs($writer)
        ->get($notification->action_url)
        ->assertOk();

    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'content.post.published')->exists())->toBeTrue();
    expect(Notification::where('user_id', $writer->id)->where('type', 'content.post.published')->exists())->toBeTrue();
});

test('updating an already published blog post sends post.updated notification with uuid actionUrl', function () {
    $writer = User::factory()->create();
    $writer->assignRole('Admin');
    $writer->givePermissionTo(['blog.posts.create', 'blog.posts.edit']);

    $post = Post::create([
        'title' => 'Original Published Post',
        'slug' => 'original-published-post',
        'status' => 'published',
        'author_id' => $writer->id,
    ]);

    $this->actingAs($writer)
        ->put(route('blog.posts.update', $post), [
            'title' => 'Updated Published Post',
            'status' => 'published',
        ])
        ->assertRedirect(route('blog.posts.index'));

    $notification = Notification::where('type', 'content.post.updated')->latest('id')->first();
    expect($notification)->not->toBeNull();
    expect($notification->action_url)->toContain($post->uuid);
    expect($notification->action_url)->not->toContain("/{$post->id}/edit");

    $this->actingAs($writer)
        ->get($notification->action_url)
        ->assertOk();
});

test('deleting a page sends content notification to admins', function () {
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.delete');

    $otherAdmin = User::factory()->create();
    $otherAdmin->assignRole('Admin');

    $page = Page::create([
        'title' => 'Página Para Deletar',
        'slug' => 'pagina-para-deletar',
        'template' => 'default',
        'status' => 'published',
    ]);

    $this->actingAs($admin)
        ->from(route('pages.index'))
        ->delete(route('pages.destroy', $page))
        ->assertRedirect(route('pages.index'));

    expect(Notification::where('user_id', $otherAdmin->id)->where('type', 'content.page.deleted')->exists())->toBeTrue();
    expect(Notification::where('user_id', $admin->id)->where('type', 'content.page.deleted')->exists())->toBeTrue();
});

test('bulk deleting pages sends content notification to admins', function () {
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.delete');

    $page1 = Page::create(['title' => 'Page 1', 'slug' => 'page-1', 'template' => 'default']);
    $page2 = Page::create(['title' => 'Page 2', 'slug' => 'page-2', 'template' => 'default']);

    $this->actingAs($admin)
        ->from(route('pages.index'))
        ->post(route('pages.bulk-delete'), [
            'ids' => [$page1->id, $page2->id],
        ])
        ->assertRedirect(route('pages.index'));

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.page.bulk_deleted')->exists())->toBeTrue();
});

test('editing media details sends content notification to admins', function () {
    Permission::firstOrCreate(['name' => 'media.files.edit', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('media.files.edit');

    $media = Media::create([
        'user_id' => $admin->id,
        'name' => 'old-photo.jpg',
        'path' => 'media/old-photo.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);

    $this->actingAs($admin)
        ->put(route('media.update', $media), [
            'name' => 'new-photo.jpg',
            'alt_text' => 'New Description',
        ])
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.media.updated')->exists())->toBeTrue();
});

test('trashing and restoring media sends content notifications', function () {
    Permission::firstOrCreate(['name' => 'media.files.delete', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'media.files.restore', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['media.files.delete', 'media.files.restore']);

    $media = Media::create([
        'user_id' => $admin->id,
        'name' => 'trash-me.jpg',
        'path' => 'media/trash-me.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);

    $this->actingAs($admin)
        ->delete(route('media.destroy', $media))
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.media.trashed')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->put(route('media.restore', ['media' => $media->uuid]))
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.media.restored')->exists())->toBeTrue();
});

test('force deleting media sends content notification to admins', function () {
    Setting::setValue('media.driver', 'local');
    Storage::fake('public');

    Permission::firstOrCreate(['name' => 'media.files.delete', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'media.files.force_delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['media.files.delete', 'media.files.force_delete']);

    $media = Media::create([
        'user_id' => $admin->id,
        'name' => 'permanent.jpg',
        'path' => 'media/permanent.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
    $media->delete();

    $this->actingAs($admin)
        ->delete(route('media.force-delete', ['media' => $media->uuid]))
        ->assertRedirect();

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.media.deleted')->exists())->toBeTrue();
});

test('media folder operations send content notifications', function () {
    Permission::firstOrCreate(['name' => 'media.folders.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'media.folders.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'media.folders.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['media.folders.create', 'media.folders.edit', 'media.folders.delete']);

    // Create
    $this->actingAs($admin)
        ->post(route('media.folders.create'), [
            'name' => 'Portfolio 2026',
        ])
        ->assertRedirect();

    expect(Notification::where('type', 'content.media.folder_created')->exists())->toBeTrue();
    $folder = Folder::where('name', 'Portfolio 2026')->first();

    // Update
    $this->actingAs($admin)
        ->put(route('media.folders.update', $folder), [
            'name' => 'Portfolio 2027',
        ])
        ->assertRedirect();

    expect(Notification::where('type', 'content.media.folder_updated')->exists())->toBeTrue();

    // Trash
    $this->actingAs($admin)
        ->delete(route('media.folders.destroy', $folder))
        ->assertRedirect();

    expect(Notification::where('type', 'content.media.folder_trashed')->exists())->toBeTrue();
});

test('deleting a blog post sends content notification to admins', function () {
    Permission::firstOrCreate(['name' => 'blog.posts.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('blog.posts.delete');

    $post = Post::create([
        'title' => 'Post to Delete',
        'slug' => 'post-to-delete',
        'status' => 'published',
        'author_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('blog.posts.destroy', $post))
        ->assertRedirect(route('blog.posts.index'));

    expect(Notification::where('user_id', $admin->id)->where('type', 'content.post.deleted')->exists())->toBeTrue();
});
