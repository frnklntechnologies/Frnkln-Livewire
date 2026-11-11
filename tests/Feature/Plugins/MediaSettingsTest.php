<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'media.settings.view']);
    Permission::firstOrCreate(['name' => 'media.settings.update']);
});

test('unauthenticated user cannot access media settings', function () {
    $response = $this->get(route('settings.media'));
    $response->assertRedirect(route('login'));
});

test('user without permission cannot view media settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('settings.media'));
    $response->assertForbidden();
});

test('user with permission can view media settings page with drivers', function () {
    $this->user->givePermissionTo('media.settings.view');

    $response = $this->actingAs($this->user)->get(route('settings.media'));

    $response->assertOk();
    $response->assertViewIs('media-manager::settings');
    $response->assertViewHas('settings');
    $settings = $response->viewData('settings');
    expect($settings['driver'])->toBe('local')
        ->and(array_key_exists('s3_key', $settings))->toBeTrue()
        ->and(array_key_exists('wasabi_key', $settings))->toBeTrue();
});

test('user can update media settings to local driver', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'local',
        'use_original_name' => true,
        'convert_to_uuid' => false,
        'convert_to_webp' => true,
        'own_media_only' => false,
        'max_upload_size' => 15,
        'customize_path' => false,
        'upload_path' => 'storage',
        'thumbnails_enabled' => true,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 'local']);
    $this->assertDatabaseHas('settings', ['key' => 'media.max_upload_size', 'value' => 15]);
    $this->assertDatabaseHas('settings', ['key' => 'media.convert_to_webp', 'value' => '1']);
});

test('user can update chunk upload settings', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'local',
        'use_original_name' => true,
        'convert_to_uuid' => false,
        'convert_to_webp' => false,
        'own_media_only' => false,
        'max_upload_size' => 50,
        'customize_path' => false,
        'upload_path' => 'storage',
        'thumbnails_enabled' => false,
        'chunk_upload_enabled' => true,
        'chunk_size_mb' => 2,
        'chunk_max_file_size_mb' => 500,
        'chunk_retention_hours' => 48,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.chunk_upload_enabled', 'value' => '1']);
    $this->assertDatabaseHas('settings', ['key' => 'media.chunk_size_mb', 'value' => '2']);
    $this->assertDatabaseHas('settings', ['key' => 'media.chunk_max_file_size_mb', 'value' => '500']);
    $this->assertDatabaseHas('settings', ['key' => 'media.chunk_retention_hours', 'value' => '48']);
});

test('user can update media settings to amazon s3', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 's3',
        's3_key' => 'AKIAIOSFODNN7EXAMPLE',
        's3_secret' => 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY',
        's3_region' => 'sa-east-1',
        's3_bucket' => 'my-production-bucket',
        's3_url' => 'https://cdn.example.com',
        's3_endpoint' => null,
        'max_upload_size' => 20,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 's3']);
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_key', 'value' => 'AKIAIOSFODNN7EXAMPLE']);
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_secret']);
    expect(Setting::getValue('media.s3_secret'))->toBe('wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY');
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_region', 'value' => 'sa-east-1']);
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_bucket', 'value' => 'my-production-bucket']);
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_url', 'value' => 'https://cdn.example.com']);
});

test('masked s3 secret is not overwritten on update', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    Setting::updateOrCreate(['key' => 'media.s3_secret'], ['value' => 'ORIGINAL_REAL_SECRET_12345']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 's3',
        's3_key' => 'AKIAIOSFODNN7EXAMPLE',
        's3_secret' => '••••••••••••••••',
        's3_region' => 'us-east-1',
        's3_bucket' => 'my-bucket',
        'max_upload_size' => 10,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.s3_secret']);
    expect(Setting::getValue('media.s3_secret'))->toBe('ORIGINAL_REAL_SECRET_12345');
});

test('user can update media settings to wasabi', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'wasabi',
        'wasabi_key' => 'WASABI_KEY_123',
        'wasabi_secret' => 'WASABI_SECRET_456',
        'wasabi_region' => 'eu-central-1',
        'wasabi_bucket' => 'wasabi-media-bucket',
        'wasabi_endpoint' => 'https://s3.eu-central-1.wasabisys.com',
        'wasabi_url' => 'https://cdn-wasabi.example.com',
        'max_upload_size' => 25,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 'wasabi']);
    $this->assertDatabaseHas('settings', ['key' => 'media.wasabi_key', 'value' => 'WASABI_KEY_123']);
    $this->assertDatabaseHas('settings', ['key' => 'media.wasabi_secret']);
    expect(Setting::getValue('media.wasabi_secret'))->toBe('WASABI_SECRET_456');
    $this->assertDatabaseHas('settings', ['key' => 'media.wasabi_region', 'value' => 'eu-central-1']);
    $this->assertDatabaseHas('settings', ['key' => 'media.wasabi_bucket', 'value' => 'wasabi-media-bucket']);
    $this->assertDatabaseHas('settings', ['key' => 'media.wasabi_endpoint', 'value' => 'https://s3.eu-central-1.wasabisys.com']);
});

test('test connection succeeds for local storage driver', function () {
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 'local']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('test connection validates s3 credentials and creates test file', function () {
    Storage::fake('s3');
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 's3']);
    Setting::updateOrCreate(['key' => 'media.s3_key'], ['value' => 'FAKE_KEY']);
    Setting::updateOrCreate(['key' => 'media.s3_secret'], ['value' => 'FAKE_SECRET']);
    Setting::updateOrCreate(['key' => 'media.s3_region'], ['value' => 'us-east-1']);
    Setting::updateOrCreate(['key' => 'media.s3_bucket'], ['value' => 'test-bucket']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('test connection validates wasabi credentials and creates test file', function () {
    Storage::fake('wasabi');
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 'wasabi']);
    Setting::updateOrCreate(['key' => 'media.wasabi_key'], ['value' => 'FAKE_WASABI_KEY']);
    Setting::updateOrCreate(['key' => 'media.wasabi_secret'], ['value' => 'FAKE_WASABI_SECRET']);
    Setting::updateOrCreate(['key' => 'media.wasabi_region'], ['value' => 'us-east-1']);
    Setting::updateOrCreate(['key' => 'media.wasabi_bucket'], ['value' => 'test-wasabi-bucket']);
    Setting::updateOrCreate(['key' => 'media.wasabi_endpoint'], ['value' => 'https://s3.wasabisys.com']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('updating max_upload_size setting immediately alters upload size limit', function () {
    Storage::fake('public');
    Permission::firstOrCreate(['name' => 'media.files.upload']);
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update', 'media.files.upload']);

    // Set max upload size to 2 MB
    $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'local',
        'max_upload_size' => 2,
    ]);

    // 1 MB file succeeds
    $validFile = UploadedFile::fake()->create('valid-size.pdf', 1024);
    $response = $this->actingAs($this->user)->post(route('media.store'), [
        'files' => [$validFile],
    ]);
    $response->assertRedirect();

    // 3 MB file fails
    $largeFile = UploadedFile::fake()->create('too-large.pdf', 3072);
    $response = $this->actingAs($this->user)->post(route('media.store'), [
        'files' => [$largeFile],
    ]);
    $response->assertSessionHasErrors(['files.0']);

    // Increase max upload size to 5 MB
    $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'local',
        'max_upload_size' => 5,
    ]);

    // 3 MB file now succeeds
    $response = $this->actingAs($this->user)->post(route('media.store'), [
        'files' => [$largeFile],
    ]);
    $response->assertRedirect();
});

test('user can update media settings to cloudflare r2', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'r2',
        'r2_key' => 'R2ACCESSKEYID12345678',
        'r2_secret' => 'R2SECRETACCESSKEY987654321',
        'r2_bucket' => 'my-r2-bucket',
        'r2_account_id' => 'f1234567890abcdef1234567890abcdef',
        'r2_url' => 'https://pub-123456.r2.dev',
        'r2_endpoint' => 'https://f1234567890abcdef1234567890abcdef.r2.cloudflarestorage.com',
        'max_upload_size' => 25,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 'r2']);
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_key', 'value' => 'R2ACCESSKEYID12345678']);
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_secret']);
    expect(Setting::getValue('media.r2_secret'))->toBe('R2SECRETACCESSKEY987654321');
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_bucket', 'value' => 'my-r2-bucket']);
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_account_id', 'value' => 'f1234567890abcdef1234567890abcdef']);
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_url', 'value' => 'https://pub-123456.r2.dev']);
});

test('masked r2 secret is not overwritten on update', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    Setting::updateOrCreate(['key' => 'media.r2_secret'], ['value' => 'ORIGINAL_R2_SECRET_ABC']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'r2',
        'r2_key' => 'R2ACCESSKEYID12345678',
        'r2_secret' => '••••••••••••••••',
        'r2_bucket' => 'my-r2-bucket',
        'max_upload_size' => 10,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.r2_secret']);
    expect(Setting::getValue('media.r2_secret'))->toBe('ORIGINAL_R2_SECRET_ABC');
});

test('user can update media settings to digitalocean spaces', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'do_spaces',
        'do_spaces_key' => 'DO00EXAMPLEKEY12345',
        'do_spaces_secret' => 'DOSECRETKEY987654321',
        'do_spaces_region' => 'nyc3',
        'do_spaces_bucket' => 'my-spaces-bucket',
        'do_spaces_url' => 'https://my-spaces-bucket.nyc3.cdn.digitaloceanspaces.com',
        'do_spaces_endpoint' => 'https://nyc3.digitaloceanspaces.com',
        'max_upload_size' => 30,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 'do_spaces']);
    $this->assertDatabaseHas('settings', ['key' => 'media.do_spaces_key', 'value' => 'DO00EXAMPLEKEY12345']);
    $this->assertDatabaseHas('settings', ['key' => 'media.do_spaces_secret']);
    expect(Setting::getValue('media.do_spaces_secret'))->toBe('DOSECRETKEY987654321');
    $this->assertDatabaseHas('settings', ['key' => 'media.do_spaces_region', 'value' => 'nyc3']);
    $this->assertDatabaseHas('settings', ['key' => 'media.do_spaces_bucket', 'value' => 'my-spaces-bucket']);
});

test('user can update media settings to bunnycdn', function () {
    $this->user->givePermissionTo(['media.settings.view', 'media.settings.update']);

    $response = $this->actingAs($this->user)->put(route('settings.media.update'), [
        'driver' => 'bunny',
        'bunny_key' => 'BUNNY_API_KEY_123',
        'bunny_secret' => 'BUNNY_PASSWORD_XYZ',
        'bunny_region' => 'de',
        'bunny_bucket' => 'my-storage-zone',
        'bunny_url' => 'https://my-app.b-cdn.net',
        'bunny_endpoint' => 'https://storage.bunnycdn.com',
        'max_upload_size' => 50,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('settings', ['key' => 'media.driver', 'value' => 'bunny']);
    $this->assertDatabaseHas('settings', ['key' => 'media.bunny_key', 'value' => 'BUNNY_API_KEY_123']);
    $this->assertDatabaseHas('settings', ['key' => 'media.bunny_secret']);
    expect(Setting::getValue('media.bunny_secret'))->toBe('BUNNY_PASSWORD_XYZ');
    $this->assertDatabaseHas('settings', ['key' => 'media.bunny_bucket', 'value' => 'my-storage-zone']);
    $this->assertDatabaseHas('settings', ['key' => 'media.bunny_url', 'value' => 'https://my-app.b-cdn.net']);
});

test('test connection validates r2 credentials and creates test file', function () {
    Storage::fake('r2');
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 'r2']);
    Setting::updateOrCreate(['key' => 'media.r2_key'], ['value' => 'FAKE_R2_KEY']);
    Setting::updateOrCreate(['key' => 'media.r2_secret'], ['value' => 'FAKE_R2_SECRET']);
    Setting::updateOrCreate(['key' => 'media.r2_bucket'], ['value' => 'test-r2-bucket']);
    Setting::updateOrCreate(['key' => 'media.r2_account_id'], ['value' => 'fake_account_id']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('test connection validates do_spaces credentials and creates test file', function () {
    Storage::fake('do_spaces');
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 'do_spaces']);
    Setting::updateOrCreate(['key' => 'media.do_spaces_key'], ['value' => 'FAKE_DO_KEY']);
    Setting::updateOrCreate(['key' => 'media.do_spaces_secret'], ['value' => 'FAKE_DO_SECRET']);
    Setting::updateOrCreate(['key' => 'media.do_spaces_region'], ['value' => 'nyc3']);
    Setting::updateOrCreate(['key' => 'media.do_spaces_bucket'], ['value' => 'test-do-bucket']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('test connection validates bunny credentials and creates test file', function () {
    Storage::fake('bunny');
    $this->user->givePermissionTo(['media.settings.view']);

    Setting::updateOrCreate(['key' => 'media.driver'], ['value' => 'bunny']);
    Setting::updateOrCreate(['key' => 'media.bunny_key'], ['value' => 'FAKE_BUNNY_KEY']);
    Setting::updateOrCreate(['key' => 'media.bunny_secret'], ['value' => 'FAKE_BUNNY_PASSWORD']);
    Setting::updateOrCreate(['key' => 'media.bunny_bucket'], ['value' => 'test-bunny-zone']);

    $response = $this->actingAs($this->user)->post(route('settings.media.test'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('cloud storage drivers show their brand logos', function () {
    $this->user->givePermissionTo('media.settings.view');

    $html = $this->actingAs($this->user)->get(route('settings.media'))->assertOk()->getContent();

    $logos = ['amazon-s3', 'wasabi', 'cloudflare-r2', 'digitalocean-spaces', 'bunnycdn'];

    foreach ($logos as $logo) {
        $file = resource_path("plugins/media-manager/resources/svg/storage/{$logo}.svg");
        $svg = file_get_contents($file);
        preg_match('/<path\b[^>]*>/', $svg, $firstPath);

        expect($svg)->not->toMatch('/<script|\son[a-z]+=|<foreignObject/i')
            ->and($html)->toContain($firstPath[0]);
    }

    // Rendered inline (not as data URIs), sized by class; the AWS mark follows the text color.
    expect($html)->not->toContain('data:image/svg+xml;base64')
        ->and(substr_count($html, '<svg class="h-5 w-5" aria-hidden="true" focusable="false"'))->toBe(count($logos))
        ->and(file_get_contents(resource_path('plugins/media-manager/resources/svg/storage/amazon-s3.svg')))->toContain('fill="currentColor"');
});
