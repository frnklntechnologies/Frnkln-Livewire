<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Plugins\MediaManager\Models\Media;
use Plugins\MediaManager\Services\ChunkUploadService;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();
    Permission::firstOrCreate(['name' => 'media.view']);
    Permission::firstOrCreate(['name' => 'media.files.upload']);
    Storage::fake('public');

    // Clean up any test chunks directory
    File::deleteDirectory(storage_path('app/chunks'));
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/chunks'));
});

test('unauthenticated user cannot upload chunks', function () {
    $response = $this->postJson(route('media.upload-chunk'), [
        'upload_id' => 'test-upload',
    ]);

    $response->assertUnauthorized();
});

test('user without upload permission cannot upload chunks', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('media.upload-chunk'), [
        'upload_id' => 'test-upload',
    ]);

    $response->assertForbidden();
});

test('chunk upload returns forbidden if feature is disabled', function () {
    $this->user->givePermissionTo('media.files.upload');
    Setting::setValue('media.chunk_upload_enabled', '0');

    $file = UploadedFile::fake()->create('chunk_0.part', 100);

    $response = $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $file,
        'upload_id' => 'test-disabled-123',
        'chunk_index' => 0,
        'total_chunks' => 2,
        'total_size' => 200 * 1024,
        'file_name' => 'document.pdf',
    ]);

    $response->assertStatus(403);
    $response->assertJson(['error' => 'Chunk upload is not enabled']);
});

test('user can upload file in chunks successfully and resume if needed', function () {
    $this->user->givePermissionTo('media.files.upload');
    Setting::setValue('media.chunk_upload_enabled', '1');
    Setting::setValue('media.chunk_size_mb', '2');
    Setting::setValue('media.max_upload_size', '50');

    $uploadId = 'session-test-456';
    $chunk0 = UploadedFile::fake()->createWithContent('chunk0.part', 'Part 1 of file. ');
    $chunk1 = UploadedFile::fake()->createWithContent('chunk1.part', 'Part 2 of file.');
    $totalSize = strlen('Part 1 of file. Part 2 of file.');

    // 1. Upload first chunk
    $response1 = $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $chunk0,
        'upload_id' => $uploadId,
        'chunk_index' => 0,
        'total_chunks' => 2,
        'total_size' => $totalSize,
        'file_name' => 'sample.txt',
    ]);

    $response1->assertOk();
    $response1->assertJson([
        'status' => 'chunk_saved',
        'success' => true,
        'chunk_index' => 0,
        'uploaded_chunks' => [0],
    ]);

    // 2. Query status (resume check)
    $statusResponse = $this->actingAs($this->user)->getJson(route('media.chunk-status', [
        'upload_id' => $uploadId,
    ]));

    $statusResponse->assertOk();
    $statusResponse->assertJson([
        'resumable' => true,
        'upload_id' => $uploadId,
        'total_chunks' => 2,
        'uploaded_chunks' => [0],
    ]);

    // 3. Upload second (final) chunk
    $response2 = $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $chunk1,
        'upload_id' => $uploadId,
        'chunk_index' => 1,
        'total_chunks' => 2,
        'total_size' => $totalSize,
        'file_name' => 'sample.txt',
    ]);

    $response2->assertOk();
    $response2->assertJson([
        'status' => 'completed',
        'success' => true,
    ]);

    // Assert Media record was created in database
    $this->assertDatabaseHas('media', [
        'name' => 'sample.txt',
        'user_id' => $this->user->id,
    ]);

    // Assert chunks directory was cleaned up
    $chunkDir = storage_path("app/chunks/{$uploadId}");
    expect(File::isDirectory($chunkDir))->toBeFalse();
});

test('user can cancel an ongoing chunk upload session', function () {
    $this->user->givePermissionTo('media.files.upload');
    Setting::setValue('media.chunk_upload_enabled', '1');

    $uploadId = 'cancel-session-789';
    $chunk0 = UploadedFile::fake()->createWithContent('chunk0.part', 'Some data');

    $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $chunk0,
        'upload_id' => $uploadId,
        'chunk_index' => 0,
        'total_chunks' => 5,
        'total_size' => 1000,
        'file_name' => 'large-video.mp4',
    ]);

    $chunkDir = storage_path("app/chunks/{$uploadId}");
    expect(File::isDirectory($chunkDir))->toBeTrue();

    $cancelResponse = $this->actingAs($this->user)->deleteJson(route('media.chunk-cancel', [
        'uploadId' => $uploadId,
    ]));

    $cancelResponse->assertOk();
    expect(File::isDirectory($chunkDir))->toBeFalse();
});

test('artisan command prunes expired chunks', function () {
    $chunkService = app(ChunkUploadService::class);
    $baseDir = $chunkService->getBaseChunksDirectory();

    // Create a fake expired directory
    $expiredDir = $baseDir.'/expired-session-1';
    File::makeDirectory($expiredDir, 0755, true);
    File::put($expiredDir.'/meta.json', json_encode([
        'upload_id' => 'expired-session-1',
        'user_id' => 1,
        'created_at' => time() - (48 * 3600),
        'updated_at' => time() - (48 * 3600),
    ]));

    // Create an active directory
    $activeDir = $baseDir.'/active-session-2';
    File::makeDirectory($activeDir, 0755, true);
    File::put($activeDir.'/meta.json', json_encode([
        'upload_id' => 'active-session-2',
        'user_id' => 1,
        'created_at' => time() - 300,
        'updated_at' => time() - 300,
    ]));

    $this->artisan('media:prune-chunks', ['--hours' => 24])
        ->expectsOutput('Pruned 1 expired upload session(s).')
        ->assertExitCode(0);

    expect(File::isDirectory($expiredDir))->toBeFalse();
    expect(File::isDirectory($activeDir))->toBeTrue();
});

test('chunk upload allows total file size larger than standard max_upload_size when under chunk_max_file_size_mb', function () {
    $this->user->givePermissionTo('media.files.upload');
    Setting::setValue('media.chunk_upload_enabled', '1');
    Setting::setValue('media.max_upload_size', '15'); // 15MB standard limit
    Setting::setValue('media.chunk_max_file_size_mb', '500'); // 500MB chunk limit

    $uploadId = 'large-pdf-session-1';
    $chunk0 = UploadedFile::fake()->createWithContent('chunk0.part', 'Chunk content');
    // Simulate a 65MB file (65 * 1024 * 1024 = 68157440 bytes)
    $totalSize = 65 * 1024 * 1024;

    $response = $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $chunk0,
        'upload_id' => $uploadId,
        'chunk_index' => 0,
        'total_chunks' => 65,
        'total_size' => $totalSize,
        'file_name' => 'large-report.pdf',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 'chunk_saved',
        'success' => true,
    ]);
});

test('chunk upload rejects total file size exceeding chunk_max_file_size_mb', function () {
    $this->user->givePermissionTo('media.files.upload');
    Setting::setValue('media.chunk_upload_enabled', '1');
    Setting::setValue('media.chunk_max_file_size_mb', '50'); // 50MB max chunk limit

    $uploadId = 'too-large-session';
    $chunk0 = UploadedFile::fake()->createWithContent('chunk0.part', 'Chunk content');
    // 60MB exceeds 50MB
    $totalSize = 60 * 1024 * 1024;

    $response = $this->actingAs($this->user)->postJson(route('media.upload-chunk'), [
        'chunk' => $chunk0,
        'upload_id' => $uploadId,
        'chunk_index' => 0,
        'total_chunks' => 60,
        'total_size' => $totalSize,
        'file_name' => 'oversized.zip',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['total_size']);
});

test('chunk service clamps effective chunk size to server receivable bytes', function () {
    $service = app(ChunkUploadService::class);
    $serverMaxReceivable = $service->getServerMaxReceivableBytes();
    $effectiveBytes = $service->getEffectiveChunkSizeBytes();

    expect($effectiveBytes)->toBeLessThanOrEqual($serverMaxReceivable);
});
