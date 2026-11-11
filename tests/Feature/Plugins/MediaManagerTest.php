<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Post;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\Models\SliderItem;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'media.view']);
    $this->user->givePermissionTo('media.view');

    $this->media = Media::create([
        'user_id' => $this->user->id,
        'name' => 'test-image.jpg',
        'path' => 'media/test-image.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
});

test('media edit endpoint returns json for plain ajax requests', function () {
    $response = $this->actingAs($this->user)
        ->get(route('media.edit', $this->media), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'media' => [
            'id' => $this->media->id,
        ],
    ]);
});

test('media edit endpoint returns inertia response for inertia requests', function () {
    $response = $this->actingAs($this->user)
        ->get(route('media.edit', $this->media));

    $response->assertOk();
    $response->assertViewIs('media-manager::index');
    $response->assertViewHas('editItem');
    expect($response->viewData('editItem')->id)->toBe($this->media->id);
});

test('user with permission can update media settings', function () {
    Permission::firstOrCreate(['name' => 'media.settings.view']);
    Permission::firstOrCreate(['name' => 'media.settings.update']);
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)
        ->put(route('settings.media.update'), [
            'use_original_name' => false,
            'convert_to_uuid' => true,
            'own_media_only' => true,
            'max_upload_size' => 5,
            'customize_path' => true,
            'upload_path' => 'custom-media',
            'thumbnails_enabled' => false,
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.max_upload_size', 'value' => 5]);
    $this->assertDatabaseHas('settings', ['key' => 'media.convert_to_uuid', 'value' => '1']);
    $this->assertDatabaseHas('settings', ['key' => 'media.own_media_only', 'value' => '1']);
    $this->assertDatabaseHas('settings', ['key' => 'media.upload_path', 'value' => 'custom-media']);
});

test('upload fails if file exceeds max_upload_size setting', function () {
    Storage::fake('public');
    Permission::firstOrCreate(['name' => 'media.files.upload']);
    $this->user->givePermissionTo('media.files.upload');

    Setting::updateOrCreate(['key' => 'media.max_upload_size'], ['value' => 1]); // 1 MB limit

    $file = UploadedFile::fake()->create('large-file.pdf', 2048); // 2 MB

    $response = $this->actingAs($this->user)
        ->post(route('media.store'), [
            'files' => [$file],
        ]);

    $response->assertSessionHasErrors(['files.0']);
});

test('upload respects convert_to_uuid setting', function () {
    Storage::fake('public');
    Permission::firstOrCreate(['name' => 'media.files.upload']);
    $this->user->givePermissionTo('media.files.upload');

    Setting::updateOrCreate(['key' => 'media.convert_to_uuid'], ['value' => 1]);

    $file = UploadedFile::fake()->create('document.pdf', 100);

    $response = $this->actingAs($this->user)
        ->post(route('media.store'), [
            'files' => [$file],
        ]);

    $response->assertRedirect();
    $mediaItem = Media::where('user_id', $this->user->id)->where('mime_type', 'application/pdf')->first();
    expect($mediaItem)->not->toBeNull();
    expect($mediaItem->name)->not->toBe('document.pdf');
    expect(str_ends_with($mediaItem->name, '.pdf'))->toBeTrue();
});

test('upload converts JPG and PNG to WebP when convert_to_webp is enabled', function () {
    Storage::fake('public');
    Permission::firstOrCreate(['name' => 'media.files.upload']);
    $this->user->givePermissionTo('media.files.upload');

    Setting::setValue('media.convert_to_webp', true);

    $file = UploadedFile::fake()->image('sample-photo.png', 100, 100);

    $response = $this->actingAs($this->user)
        ->post(route('media.store'), [
            'files' => [$file],
        ]);

    $response->assertRedirect();
    $mediaItem = Media::where('user_id', $this->user->id)->latest('id')->first();
    expect($mediaItem)->not->toBeNull();
    expect(str_ends_with($mediaItem->name, '.webp'))->toBeTrue();
    expect($mediaItem->mime_type)->toBe('image/webp');
    expect(Storage::disk('public')->exists($mediaItem->path))->toBeTrue();
});

test('own_media_only setting scopes listing for regular users', function () {
    Permission::firstOrCreate(['name' => 'media.view']);
    $otherUser = User::factory()->create();

    $otherMedia = Media::create([
        'user_id' => $otherUser->id,
        'name' => 'other-user-file.jpg',
        'path' => 'media/other-user-file.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 512,
        'type' => 'image',
    ]);

    Setting::updateOrCreate(['key' => 'media.own_media_only'], ['value' => 1]);

    $response = $this->actingAs($this->user)->get(route('media.index'));

    $response->assertOk();
    $response->assertViewIs('media-manager::index');
    $response->assertViewHas('media');
    $ids = collect($response->viewData('media')->items())->pluck('id')->toArray();
    expect(in_array($this->media->id, $ids))->toBeTrue()
        ->and(in_array($otherMedia->id, $ids))->toBeFalse();
});

test('folder creation automatically assigns a uuid', function () {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Documents',
    ]);

    expect($folder->uuid)->not->toBeEmpty();
    expect(Str::isUuid($folder->uuid))->toBeTrue();
});

test('creating folder via endpoint generates a uuid', function () {
    Permission::firstOrCreate(['name' => 'media.folders.create']);
    $this->user->givePermissionTo('media.folders.create');

    $response = $this->actingAs($this->user)
        ->post(route('media.folders.create'), [
            'name' => 'New Folder',
        ]);

    $response->assertRedirect();
    $folder = Folder::where('name', 'New Folder')->first();
    expect($folder)->not->toBeNull();
    expect($folder->uuid)->not->toBeEmpty();
    expect(Str::isUuid($folder->uuid))->toBeTrue();
});

test('folder route binding resolves by uuid', function () {
    Permission::firstOrCreate(['name' => 'media.folders.edit']);
    $this->user->givePermissionTo('media.folders.edit');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Folder to Rename',
    ]);

    $response = $this->actingAs($this->user)
        ->put(route('media.folders.update', ['folder' => $folder->uuid]), [
            'name' => 'Renamed Folder',
        ]);

    $response->assertRedirect();
    expect($folder->fresh()->name)->toBe('Renamed Folder');
});

test('folder access by uuid filters media and passes currentFolderId as uuid', function () {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'UUID Target Folder',
    ]);

    $folderMedia = Media::create([
        'user_id' => $this->user->id,
        'media_folder_id' => $folder->id,
        'name' => 'inside-folder.jpg',
        'path' => 'media/inside-folder.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('media.index', ['folder_id' => $folder->uuid]));

    $response->assertOk();
    $response->assertViewIs('media-manager::index');
    expect($response->viewData('currentFolderId'))->toBe($folder->uuid)
        ->and($response->viewData('currentFolder')['uuid'])->toBe($folder->uuid);

    $mediaIds = collect($response->viewData('media')->items())->pluck('id')->toArray();
    expect(in_array($folderMedia->id, $mediaIds))->toBeTrue()
        ->and(in_array($this->media->id, $mediaIds))->toBeFalse();
});

test('user can toggle favorite status of a media file', function () {
    Permission::firstOrCreate(['name' => 'media.files.edit']);
    $this->user->givePermissionTo('media.files.edit');

    expect($this->media->is_favorite)->toBeFalse();

    $response = $this->actingAs($this->user)
        ->post(route('media.favorite.toggle', $this->media), [], [
            'Accept' => 'application/json',
        ]);

    $response->assertOk();
    $response->assertJson(['success' => true, 'is_favorite' => true]);
    expect($this->media->fresh()->is_favorite)->toBeTrue();

    // Toggle back
    $response = $this->actingAs($this->user)
        ->post(route('media.favorite.toggle', $this->media), [], [
            'Accept' => 'application/json',
        ]);

    $response->assertOk();
    $response->assertJson(['success' => true, 'is_favorite' => false]);
    expect($this->media->fresh()->is_favorite)->toBeFalse();
});

test('user can toggle favorite status of a folder by uuid', function () {
    Permission::firstOrCreate(['name' => 'media.folders.edit']);
    $this->user->givePermissionTo('media.folders.edit');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Favorite Folder',
    ]);

    expect($folder->is_favorite)->toBeFalse();

    $response = $this->actingAs($this->user)
        ->post(route('media.folders.favorite.toggle', ['folder' => $folder->uuid]), [], [
            'Accept' => 'application/json',
        ]);

    $response->assertOk();
    $response->assertJson(['success' => true, 'is_favorite' => true]);
    expect($folder->fresh()->is_favorite)->toBeTrue();
});

test('favorites page returns only favorited folders and media', function () {
    $favFolder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Favorited Folder',
        'is_favorite' => true,
        'favorite_access_count' => 10,
    ]);

    $nonFavFolder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Regular Folder',
        'is_favorite' => false,
    ]);

    $this->media->update([
        'is_favorite' => true,
        'favorite_access_count' => 5,
    ]);

    $nonFavMedia = Media::create([
        'user_id' => $this->user->id,
        'name' => 'non-fav.jpg',
        'path' => 'media/non-fav.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 512,
        'type' => 'image',
        'is_favorite' => false,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('media.favorites'));

    $response->assertOk();
    $response->assertViewIs('media-manager::index');
    expect($response->viewData('isFavorites'))->toBeTrue();

    $folderIds = collect($response->viewData('folders'))->pluck('id')->toArray();
    expect(in_array($favFolder->id, $folderIds))->toBeTrue()
        ->and(in_array($nonFavFolder->id, $folderIds))->toBeFalse();

    $mediaIds = collect($response->viewData('media')->items())->pluck('id')->toArray();
    expect(in_array($this->media->id, $mediaIds))->toBeTrue()
        ->and(in_array($nonFavMedia->id, $mediaIds))->toBeFalse();
});

test('track access increments favorite access count', function () {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Tracking Folder',
        'favorite_access_count' => 0,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('media.track-access'), [
            'id' => $folder->uuid,
            'type' => 'folder',
        ]);

    $response->assertOk();
    expect($folder->fresh()->favorite_access_count)->toBe(1);
});

test('bulk favorite updates multiple files and folders', function () {
    Permission::firstOrCreate(['name' => 'media.files.edit']);
    $this->user->givePermissionTo('media.files.edit');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Bulk Fav Folder',
        'is_favorite' => false,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('media.bulk.favorite'), [
            'items' => [
                ['id' => $this->media->id, 'type' => 'file'],
                ['id' => $folder->uuid, 'type' => 'folder'],
            ],
            'favorite' => true,
        ], [
            'Accept' => 'application/json',
        ]);

    $response->assertOk();
    expect($this->media->fresh()->is_favorite)->toBeTrue();
    expect($folder->fresh()->is_favorite)->toBeTrue();
});

test('trash view renders correctly with all expected props', function () {
    $this->media->delete();

    $response = $this->actingAs($this->user)
        ->get(route('media.trash'));

    $response->assertOk();
    $response->assertViewIs('media-manager::index');
    expect($response->viewData('isTrash'))->toBeTrue()
        ->and($response->viewData('allFoldersForMove'))->not->toBeNull()
        ->and($response->viewData('topFavorites'))->toBeArray();
});

test('media url accessor resolves r2 disk url when r2 is configured', function () {
    Setting::setValue('media.driver', 'r2');
    config([
        'filesystems.disks.r2.key' => 'dummy-key',
        'filesystems.disks.r2.secret' => 'dummy-secret',
        'filesystems.disks.r2.bucket' => 'dummy-bucket',
        'filesystems.disks.r2.url' => 'https://pub-abc123xyz.r2.dev',
    ]);

    expect($this->media->url)->toContain('r2.dev');
});

test('media url accessor resolves do_spaces disk url when do_spaces is configured', function () {
    Setting::setValue('media.driver', 'do_spaces');
    config([
        'filesystems.disks.do_spaces.key' => 'dummy-key',
        'filesystems.disks.do_spaces.secret' => 'dummy-secret',
        'filesystems.disks.do_spaces.bucket' => 'dummy-bucket',
        'filesystems.disks.do_spaces.url' => 'https://my-spaces.nyc3.cdn.digitaloceanspaces.com',
    ]);

    expect($this->media->url)->toContain('digitaloceanspaces.com');
});

test('media url accessor resolves bunny disk url when bunny is configured', function () {
    Setting::setValue('media.driver', 'bunny');
    config([
        'filesystems.disks.bunny.key' => 'dummy-key',
        'filesystems.disks.bunny.secret' => 'dummy-secret',
        'filesystems.disks.bunny.bucket' => 'dummy-bucket',
        'filesystems.disks.bunny.url' => 'https://my-app.b-cdn.net',
    ]);

    expect($this->media->url)->toContain('b-cdn.net');
});

test('media api index endpoint returns media and folders', function () {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Documents',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('media.api.index'));

    $response->assertOk();
    $response->assertJsonStructure([
        'media' => ['data'],
        'folders',
        'all_folders',
        'breadcrumbs',
    ]);
});

test('media api index endpoint can query by folder identifier', function () {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Subfolder',
    ]);

    $subMedia = Media::create([
        'user_id' => $this->user->id,
        'media_folder_id' => $folder->id,
        'name' => 'inside-folder.jpg',
        'path' => 'media/inside-folder.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 2048,
        'type' => 'image',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('media.api.index', ['folder_id' => $folder->uuid]));

    $response->assertOk();
    $response->assertJsonPath('current_folder.name', 'Subfolder');
    $response->assertJsonPath('current_folder.id', $folder->id);
    expect(collect($response->json('media.data'))->pluck('id'))->toContain($subMedia->id);
});

test('media api index endpoint accepts plural type aliases when filtering by folder', function (string $type) {
    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Gallery',
    ]);

    $image = Media::create([
        'user_id' => $this->user->id,
        'media_folder_id' => $folder->id,
        'name' => 'photo.jpg',
        'path' => 'media/photo.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 2048,
        'type' => 'image',
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('media.api.index', ['folder_id' => $folder->uuid, 'type' => $type]));

    $response->assertOk();
    expect(collect($response->json('media.data'))->pluck('id')->all())->toBe([$image->id]);
})->with(['image', 'images']);

test('media picker callers send singular media types', function () {
    $builderScript = file_get_contents(resource_path('dashboard/js/components/visual-page-builder.js'));
    $profileView = file_get_contents(resource_path('dashboard/views/pages/account/profile.blade.php'));

    expect($builderScript)->not->toContain("'videos' : 'images'")
        ->and($profileView)->not->toContain('callback: (selected)')
        ->and($profileView)->toContain('onSelect: (url)');
});

test('user can force delete a soft deleted folder by uuid', function () {
    Permission::firstOrCreate(['name' => 'media.folders.force_delete']);
    $this->user->givePermissionTo('media.folders.force_delete');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Folder to Force Delete by UUID',
    ]);
    $folder->delete();

    expect(Folder::onlyTrashed()->where('id', $folder->id)->exists())->toBeTrue();

    $response = $this->actingAs($this->user)
        ->delete(route('media.folders.force-delete', ['folder' => $folder->uuid]));

    $response->assertRedirect();
    expect(Folder::withTrashed()->where('id', $folder->id)->exists())->toBeFalse();
});

test('user can restore a soft deleted folder by uuid', function () {
    Permission::firstOrCreate(['name' => 'media.folders.restore']);
    $this->user->givePermissionTo('media.folders.restore');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Folder to Restore by UUID',
    ]);
    $folder->delete();

    $response = $this->actingAs($this->user)
        ->put(route('media.folders.restore', ['folder' => $folder->uuid]));

    $response->assertRedirect();
    expect(Folder::where('id', $folder->id)->exists())->toBeTrue();
});

test('user can force delete a soft deleted folder by id', function () {
    Permission::firstOrCreate(['name' => 'media.folders.force_delete']);
    $this->user->givePermissionTo('media.folders.force_delete');

    $folder = Folder::create([
        'user_id' => $this->user->id,
        'name' => 'Folder to Force Delete by ID',
    ]);
    $folder->delete();

    $response = $this->actingAs($this->user)
        ->delete(route('media.folders.force-delete', ['folder' => $folder->id]));

    $response->assertRedirect();
    expect(Folder::withTrashed()->where('id', $folder->id)->exists())->toBeFalse();
});

test('user can force delete a soft deleted media by uuid and by id', function () {
    Setting::setValue('media.driver', 'local');
    Storage::fake('public');

    Permission::firstOrCreate(['name' => 'media.files.delete']);
    Permission::firstOrCreate(['name' => 'media.files.force_delete']);
    $this->user->givePermissionTo(['media.files.delete', 'media.files.force_delete']);

    $media1 = Media::create([
        'user_id' => $this->user->id,
        'name' => 'delete-by-uuid.jpg',
        'path' => 'media/delete-by-uuid.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
    $media1->delete();

    $response1 = $this->actingAs($this->user)
        ->delete(route('media.force-delete', ['media' => $media1->uuid]));

    $response1->assertRedirect();
    expect(Media::withTrashed()->where('id', $media1->id)->exists())->toBeFalse();

    $media2 = Media::create([
        'user_id' => $this->user->id,
        'name' => 'delete-by-id.jpg',
        'path' => 'media/delete-by-id.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
    $media2->delete();

    $response2 = $this->actingAs($this->user)
        ->delete(route('media.force-delete', ['media' => $media2->id]));

    $response2->assertRedirect();
    expect(Media::withTrashed()->where('id', $media2->id)->exists())->toBeFalse();
});

test('user can restore a soft deleted media by uuid and by id', function () {
    Permission::firstOrCreate(['name' => 'media.files.delete']);
    Permission::firstOrCreate(['name' => 'media.files.restore']);
    $this->user->givePermissionTo(['media.files.delete', 'media.files.restore']);

    $media1 = Media::create([
        'user_id' => $this->user->id,
        'name' => 'restore-by-uuid.jpg',
        'path' => 'media/restore-by-uuid.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
    $media1->delete();

    $response1 = $this->actingAs($this->user)
        ->put(route('media.restore', ['media' => $media1->uuid]));

    $response1->assertRedirect();
    expect(Media::where('id', $media1->id)->exists())->toBeTrue();

    $media2 = Media::create([
        'user_id' => $this->user->id,
        'name' => 'restore-by-id.jpg',
        'path' => 'media/restore-by-id.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
        'type' => 'image',
    ]);
    $media2->delete();

    $response2 = $this->actingAs($this->user)
        ->put(route('media.restore', ['media' => $media2->id]));

    $response2->assertRedirect();
    expect(Media::where('id', $media2->id)->exists())->toBeTrue();
});

test('user can fetch media usages without class not found error', function () {
    $response = $this->actingAs($this->user)
        ->get(route('media.usages', ['media' => $this->media->uuid]));

    $response->assertOk();
    $response->assertJson([]);
});

test('usages endpoint correctly returns blog and slider usages when media is used', function () {
    if (class_exists(Post::class) && Schema::hasTable('blog_posts')) {
        Post::create([
            'title' => 'Article with Media',
            'slug' => 'article-with-media',
            'author_id' => $this->user->id,
            'image' => $this->media->path,
            'status' => 'published',
        ]);
    }

    if (class_exists(Slider::class) && Schema::hasTable('sliders')) {
        $slider = Slider::create([
            'name' => 'Banner Slider',
            'key' => 'banner-slider',
            'status' => 'published',
        ]);

        SliderItem::create([
            'slider_id' => $slider->id,
            'title' => 'Slide 1',
            'image' => $this->media->path,
            'order' => 1,
        ]);
    }

    $response = $this->actingAs($this->user)
        ->get(route('media.usages', ['media' => $this->media->uuid]));

    $response->assertOk();
    $data = $response->json();

    expect(collect($data)->pluck('type')->all())->toContain('Blog', 'Slider');
});

test('drag and drop moves a file and a folder into another folder', function () {
    foreach (['media.files.edit', 'media.folders.edit'] as $permission) {
        Permission::firstOrCreate(['name' => $permission]);
    }
    $this->user->givePermissionTo(['media.files.edit', 'media.folders.edit']);

    $target = Folder::create(['user_id' => $this->user->id, 'name' => 'Destino']);
    $moving = Folder::create(['user_id' => $this->user->id, 'name' => 'Movida']);
    $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

    $this->actingAs($this->user)
        ->putJson(route('media.update', $this->media->uuid), ['folder_id' => $target->uuid], $headers)
        ->assertSuccessful();

    $this->actingAs($this->user)
        ->putJson(route('media.folders.update', $moving->uuid), ['parent_id' => $target->uuid], $headers)
        ->assertSuccessful();

    expect($this->media->fresh()->media_folder_id)->toBe($target->id)
        ->and($moving->fresh()->parent_id)->toBe($target->id);
});

test('grid items can be dragged without being selected first', function () {
    $grid = file_get_contents(resource_path('plugins/media-manager/resources/views/components/grid-view.blade.php'));

    expect($grid)->not->toContain(':draggable="isItemSelected(')
        ->and($grid)->toContain(':draggable="!config.isTrash && config.permissions.foldersEdit"')
        ->and($grid)->toContain(':draggable="!config.isTrash && config.permissions.filesEdit"');
});

test('toggling a favorite returns the updated top favorites list', function () {
    foreach (['media.files.edit', 'media.folders.edit'] as $permission) {
        Permission::firstOrCreate(['name' => $permission]);
    }
    $this->user->givePermissionTo(['media.files.edit', 'media.folders.edit']);
    $folder = Folder::create(['user_id' => $this->user->id, 'name' => 'Profile']);
    $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

    $this->actingAs($this->user)
        ->postJson(route('media.favorite.toggle', $this->media->uuid), [], $headers)
        ->assertOk()
        ->assertJsonPath('is_favorite', true)
        ->assertJsonPath('top_favorites.media.0.uuid', $this->media->uuid);

    $this->actingAs($this->user)
        ->postJson(route('media.folders.favorite.toggle', $folder->uuid), [], $headers)
        ->assertOk()
        ->assertJsonPath('top_favorites.folders.0.uuid', $folder->uuid)
        ->assertJsonCount(1, 'top_favorites.media');

    $this->actingAs($this->user)
        ->postJson(route('media.favorite.toggle', $this->media->uuid), [], $headers)
        ->assertOk()
        ->assertJsonPath('is_favorite', false)
        ->assertJsonCount(0, 'top_favorites.media')
        ->assertJsonCount(1, 'top_favorites.folders');
});
