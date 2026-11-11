<?php

namespace Plugins\MediaManager\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Plugins\MediaManager\Services\ChunkUploadService;

class MediaSettingsController extends Controller
{
    public function __construct(
        protected ChunkUploadService $chunkUploadService,
    ) {}

    public function edit(): View
    {
        Gate::authorize('media.settings.view');

        // Fetch all settings that start with 'media.'
        $settings = Setting::group('media');

        // Helper to get value with default
        $get = fn ($key, $default = null) => $settings["media.{$key}"] ?? $default;

        $defaultSizes = [
            ['name' => 'Featured', 'width' => 565, 'height' => 375],
            ['name' => 'Medium', 'width' => 540, 'height' => 360],
            ['name' => 'Small', 'width' => 375, 'height' => 250],
        ];

        $serverMaxUploadSize = ini_get('upload_max_filesize') ?: '128M';
        $serverMaxChunkMb = $this->chunkUploadService->getServerMaxChunkMb();

        return view('media-manager::settings', [
            'settings' => [
                // Driver
                'driver' => $get('driver', 'local'),

                // S3
                's3_key' => $get('s3_key', ''),
                's3_secret' => $get('s3_secret') ? $this->maskSecret($get('s3_secret')) : null,
                'has_s3_secret' => ! empty($get('s3_secret')),
                's3_region' => $get('s3_region', 'us-east-1'),
                's3_bucket' => $get('s3_bucket', ''),
                's3_url' => $get('s3_url', ''),
                's3_endpoint' => $get('s3_endpoint', ''),

                // Wasabi
                'wasabi_key' => $get('wasabi_key', ''),
                'wasabi_secret' => $get('wasabi_secret') ? $this->maskSecret($get('wasabi_secret')) : null,
                'has_wasabi_secret' => ! empty($get('wasabi_secret')),
                'wasabi_region' => $get('wasabi_region', 'us-east-1'),
                'wasabi_bucket' => $get('wasabi_bucket', ''),
                'wasabi_url' => $get('wasabi_url', ''),
                'wasabi_endpoint' => $get('wasabi_endpoint', 'https://s3.wasabisys.com'),

                // Cloudflare R2
                'r2_key' => $get('r2_key', ''),
                'r2_secret' => $get('r2_secret') ? $this->maskSecret($get('r2_secret')) : null,
                'has_r2_secret' => ! empty($get('r2_secret')),
                'r2_bucket' => $get('r2_bucket', ''),
                'r2_url' => $get('r2_url', ''),
                'r2_account_id' => $get('r2_account_id', ''),
                'r2_endpoint' => $get('r2_endpoint', ''),

                // DigitalOcean Spaces
                'do_spaces_key' => $get('do_spaces_key', ''),
                'do_spaces_secret' => $get('do_spaces_secret') ? $this->maskSecret($get('do_spaces_secret')) : null,
                'has_do_spaces_secret' => ! empty($get('do_spaces_secret')),
                'do_spaces_region' => $get('do_spaces_region', 'nyc3'),
                'do_spaces_bucket' => $get('do_spaces_bucket', ''),
                'do_spaces_url' => $get('do_spaces_url', ''),
                'do_spaces_endpoint' => $get('do_spaces_endpoint', 'https://nyc3.digitaloceanspaces.com'),

                // BunnyCDN
                'bunny_key' => $get('bunny_key', ''),
                'bunny_secret' => $get('bunny_secret') ? $this->maskSecret($get('bunny_secret')) : null,
                'has_bunny_secret' => ! empty($get('bunny_secret')),
                'bunny_region' => $get('bunny_region', 'de'),
                'bunny_bucket' => $get('bunny_bucket', ''),
                'bunny_url' => $get('bunny_url', ''),
                'bunny_endpoint' => $get('bunny_endpoint', 'https://storage.bunnycdn.com'),

                // General
                'use_original_name' => filter_var($get('use_original_name', true), FILTER_VALIDATE_BOOLEAN),
                'convert_to_uuid' => filter_var($get('convert_to_uuid', false), FILTER_VALIDATE_BOOLEAN),
                'convert_to_webp' => filter_var($get('convert_to_webp', false), FILTER_VALIDATE_BOOLEAN),
                'own_media_only' => filter_var($get('own_media_only', false), FILTER_VALIDATE_BOOLEAN),
                'max_upload_size' => (int) $get('max_upload_size', 10),
                'customize_path' => filter_var($get('customize_path', false), FILTER_VALIDATE_BOOLEAN),
                'upload_path' => $get('upload_path', 'storage'),
                'thumbnails_enabled' => filter_var($get('thumbnails_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'thumbnails_sizes' => json_decode($get('thumbnails_sizes', json_encode($defaultSizes)), true),
                'thumbnails_crop_position' => $get('thumbnails_crop_position', 'center'),
                'chunk_upload_enabled' => filter_var($get('chunk_upload_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'chunk_size_mb' => (int) $get('chunk_size_mb', min(2, $serverMaxChunkMb)),
                'chunk_max_file_size_mb' => (int) $get('chunk_max_file_size_mb', 500),
                'chunk_retention_hours' => (int) $get('chunk_retention_hours', 24),
                'server_max_chunk_size_mb' => $serverMaxChunkMb,
            ],
            'server_max_upload_size' => $serverMaxUploadSize,
        ]);
    }

    public function update(Request $request)
    {
        Gate::authorize('media.settings.update');

        $driver = $request->input('driver', 'local');
        $serverMaxChunkMb = $this->chunkUploadService->getServerMaxChunkMb();

        $rules = [
            'driver' => 'nullable|string|in:local,s3,wasabi,r2,do_spaces,bunny',
            'use_original_name' => 'boolean',
            'convert_to_uuid' => 'boolean',
            'convert_to_webp' => 'boolean',
            'own_media_only' => 'boolean',
            'max_upload_size' => 'required|numeric|min:1',
            'customize_path' => 'boolean',
            'upload_path' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_\/-]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (str_contains((string) $value, '..')) {
                        $fail('Invalid upload path.');
                    }
                },
            ],
            'thumbnails_enabled' => 'boolean',
            'thumbnails_sizes' => 'nullable|array',
            'thumbnails_crop_position' => 'nullable|string|in:center,top,bottom,left,right',
            'chunk_upload_enabled' => 'boolean',
            'chunk_size_mb' => 'nullable|integer|min:1|max:'.$serverMaxChunkMb,
            'chunk_max_file_size_mb' => 'nullable|integer|min:10|max:10240',
            'chunk_retention_hours' => 'nullable|integer|min:1|max:168',
        ];

        if ($driver === 's3') {
            $rules['s3_key'] = 'required|string|max:255';
            $rules['s3_secret'] = 'nullable|string';
            $rules['s3_region'] = 'required|string|max:255';
            $rules['s3_bucket'] = 'required|string|max:255';
            $rules['s3_url'] = 'nullable|string|max:255';
            $rules['s3_endpoint'] = 'nullable|string|max:255';
        } elseif ($driver === 'wasabi') {
            $rules['wasabi_key'] = 'required|string|max:255';
            $rules['wasabi_secret'] = 'nullable|string';
            $rules['wasabi_region'] = 'required|string|max:255';
            $rules['wasabi_bucket'] = 'required|string|max:255';
            $rules['wasabi_url'] = 'nullable|string|max:255';
            $rules['wasabi_endpoint'] = 'required|string|max:255';
        } elseif ($driver === 'r2') {
            $rules['r2_key'] = 'required|string|max:255';
            $rules['r2_secret'] = 'nullable|string';
            $rules['r2_bucket'] = 'required|string|max:255';
            $rules['r2_url'] = 'nullable|string|max:255';
            $rules['r2_account_id'] = 'nullable|string|max:255';
            $rules['r2_endpoint'] = 'nullable|string|max:255';
        } elseif ($driver === 'do_spaces') {
            $rules['do_spaces_key'] = 'required|string|max:255';
            $rules['do_spaces_secret'] = 'nullable|string';
            $rules['do_spaces_region'] = 'required|string|max:255';
            $rules['do_spaces_bucket'] = 'required|string|max:255';
            $rules['do_spaces_url'] = 'nullable|string|max:255';
            $rules['do_spaces_endpoint'] = 'nullable|string|max:255';
        } elseif ($driver === 'bunny') {
            $rules['bunny_key'] = 'required|string|max:255';
            $rules['bunny_secret'] = 'nullable|string';
            $rules['bunny_region'] = 'required|string|max:255';
            $rules['bunny_bucket'] = 'required|string|max:255';
            $rules['bunny_url'] = 'nullable|string|max:255';
            $rules['bunny_endpoint'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($rules);

        $fields = [
            'driver' => $validated['driver'] ?? $driver,
            'use_original_name' => $validated['use_original_name'] ?? true,
            'convert_to_uuid' => $validated['convert_to_uuid'] ?? false,
            'convert_to_webp' => $validated['convert_to_webp'] ?? false,
            'own_media_only' => $validated['own_media_only'] ?? false,
            'max_upload_size' => $validated['max_upload_size'] ?? 10,
            'customize_path' => $validated['customize_path'] ?? false,
            'upload_path' => $validated['upload_path'] ?? 'storage',
            'thumbnails_enabled' => $validated['thumbnails_enabled'] ?? false,
            'thumbnails_sizes' => json_encode($validated['thumbnails_sizes'] ?? []),
            'thumbnails_crop_position' => $validated['thumbnails_crop_position'] ?? 'center',
            'chunk_upload_enabled' => $validated['chunk_upload_enabled'] ?? false,
            'chunk_size_mb' => $validated['chunk_size_mb'] ?? min(2, $serverMaxChunkMb),
            'chunk_max_file_size_mb' => $validated['chunk_max_file_size_mb'] ?? 500,
            'chunk_retention_hours' => $validated['chunk_retention_hours'] ?? 24,
        ];

        if ($driver === 's3') {
            $fields['s3_key'] = $validated['s3_key'];
            $fields['s3_region'] = $validated['s3_region'];
            $fields['s3_bucket'] = $validated['s3_bucket'];
            $fields['s3_url'] = $validated['s3_url'] ?? null;
            $fields['s3_endpoint'] = $validated['s3_endpoint'] ?? null;
        } elseif ($driver === 'wasabi') {
            $fields['wasabi_key'] = $validated['wasabi_key'];
            $fields['wasabi_region'] = $validated['wasabi_region'];
            $fields['wasabi_bucket'] = $validated['wasabi_bucket'];
            $fields['wasabi_url'] = $validated['wasabi_url'] ?? null;
            $fields['wasabi_endpoint'] = $validated['wasabi_endpoint'];
        } elseif ($driver === 'r2') {
            $fields['r2_key'] = $validated['r2_key'];
            $fields['r2_bucket'] = $validated['r2_bucket'];
            $fields['r2_url'] = $validated['r2_url'] ?? null;
            $fields['r2_account_id'] = $validated['r2_account_id'] ?? null;
            $fields['r2_endpoint'] = $validated['r2_endpoint'] ?? null;
        } elseif ($driver === 'do_spaces') {
            $fields['do_spaces_key'] = $validated['do_spaces_key'];
            $fields['do_spaces_region'] = $validated['do_spaces_region'];
            $fields['do_spaces_bucket'] = $validated['do_spaces_bucket'];
            $fields['do_spaces_url'] = $validated['do_spaces_url'] ?? null;
            $fields['do_spaces_endpoint'] = $validated['do_spaces_endpoint'] ?? null;
        } elseif ($driver === 'bunny') {
            $fields['bunny_key'] = $validated['bunny_key'];
            $fields['bunny_region'] = $validated['bunny_region'];
            $fields['bunny_bucket'] = $validated['bunny_bucket'];
            $fields['bunny_url'] = $validated['bunny_url'] ?? null;
            $fields['bunny_endpoint'] = $validated['bunny_endpoint'] ?? null;
        }

        foreach ($fields as $key => $value) {
            Setting::setValue("media.{$key}", is_bool($value) ? ($value ? '1' : '0') : $value);
        }

        // Save secret values only when a real (unmasked) value was submitted
        $secrets = [
            's3_secret' => $request->input('s3_secret'),
            'wasabi_secret' => $request->input('wasabi_secret'),
            'r2_secret' => $request->input('r2_secret'),
            'do_spaces_secret' => $request->input('do_spaces_secret'),
            'bunny_secret' => $request->input('bunny_secret'),
        ];

        foreach ($secrets as $key => $secretValue) {
            if ($secretValue !== null && $secretValue !== '' && ! str_contains($secretValue, '•')) {
                Setting::setValue("media.{$key}", $secretValue);
            }
        }

        Setting::clearRuntimeCache();

        return back()->with('success', __('media::media.flash_settings_updated'));
    }

    public function testConnection(Request $request)
    {
        Gate::authorize('media.settings.view');

        $settings = Setting::group('media');

        $get = fn ($key, $default = null) => $settings["media.{$key}"] ?? $default;

        $driver = $get('driver', 'local');

        if ($driver === 'local') {
            return back()->with('success', __('media::media.test_local_success'));
        }

        try {
            if ($driver === 's3') {
                $key = $get('s3_key');
                $secret = $get('s3_secret');
                $region = $get('s3_region', 'us-east-1');
                $bucket = $get('s3_bucket');
                $url = $get('s3_url');
                $endpoint = $get('s3_endpoint');

                if (! $key || ! $secret || ! $bucket) {
                    return back()->with('error', __('media::media.s3_credentials_required'));
                }

                config([
                    'filesystems.disks.s3.key' => $key,
                    'filesystems.disks.s3.secret' => $secret,
                    'filesystems.disks.s3.region' => $region,
                    'filesystems.disks.s3.bucket' => $bucket,
                    'filesystems.disks.s3.url' => $url ?: null,
                    'filesystems.disks.s3.endpoint' => $endpoint ?: null,
                ]);
            } elseif ($driver === 'wasabi') {
                $key = $get('wasabi_key');
                $secret = $get('wasabi_secret');
                $region = $get('wasabi_region', 'us-east-1');
                $bucket = $get('wasabi_bucket');
                $url = $get('wasabi_url');
                $endpoint = $get('wasabi_endpoint', 'https://s3.wasabisys.com');

                if (! $key || ! $secret || ! $bucket) {
                    return back()->with('error', __('media::media.wasabi_credentials_required'));
                }

                config([
                    'filesystems.disks.wasabi.key' => $key,
                    'filesystems.disks.wasabi.secret' => $secret,
                    'filesystems.disks.wasabi.region' => $region,
                    'filesystems.disks.wasabi.bucket' => $bucket,
                    'filesystems.disks.wasabi.url' => $url ?: null,
                    'filesystems.disks.wasabi.endpoint' => $endpoint ?: 'https://s3.wasabisys.com',
                ]);
            } elseif ($driver === 'r2') {
                $key = $get('r2_key');
                $secret = $get('r2_secret');
                $bucket = $get('r2_bucket');
                $url = $get('r2_url');
                $accountId = $get('r2_account_id');
                $endpoint = $get('r2_endpoint');
                if (! $endpoint && $accountId) {
                    $endpoint = "https://{$accountId}.r2.cloudflarestorage.com";
                }

                if (! $key || ! $secret || ! $bucket) {
                    return back()->with('error', __('media::media.r2_credentials_required'));
                }

                config([
                    'filesystems.disks.r2.key' => $key,
                    'filesystems.disks.r2.secret' => $secret,
                    'filesystems.disks.r2.region' => 'auto',
                    'filesystems.disks.r2.bucket' => $bucket,
                    'filesystems.disks.r2.url' => $url ?: null,
                    'filesystems.disks.r2.endpoint' => $endpoint ?: null,
                    'filesystems.disks.r2.use_path_style_endpoint' => false,
                ]);
            } elseif ($driver === 'do_spaces') {
                $key = $get('do_spaces_key');
                $secret = $get('do_spaces_secret');
                $region = $get('do_spaces_region', 'nyc3');
                $bucket = $get('do_spaces_bucket');
                $url = $get('do_spaces_url');
                $endpoint = $get('do_spaces_endpoint', "https://{$region}.digitaloceanspaces.com");

                if (! $key || ! $secret || ! $bucket) {
                    return back()->with('error', __('media::media.do_spaces_credentials_required'));
                }

                config([
                    'filesystems.disks.do_spaces.key' => $key,
                    'filesystems.disks.do_spaces.secret' => $secret,
                    'filesystems.disks.do_spaces.region' => $region,
                    'filesystems.disks.do_spaces.bucket' => $bucket,
                    'filesystems.disks.do_spaces.url' => $url ?: null,
                    'filesystems.disks.do_spaces.endpoint' => $endpoint ?: "https://{$region}.digitaloceanspaces.com",
                    'filesystems.disks.do_spaces.use_path_style_endpoint' => false,
                ]);
            } elseif ($driver === 'bunny') {
                $key = $get('bunny_key');
                $secret = $get('bunny_secret');
                $region = $get('bunny_region', 'de');
                $bucket = $get('bunny_bucket');
                $url = $get('bunny_url');
                $endpoint = $get('bunny_endpoint');
                if (! $endpoint) {
                    $endpoint = $region === 'de' ? 'https://storage.bunnycdn.com' : "https://{$region}.storage.bunnycdn.com";
                }

                if (! $key || ! $secret || ! $bucket) {
                    return back()->with('error', __('media::media.bunny_credentials_required'));
                }

                config([
                    'filesystems.disks.bunny.key' => $key,
                    'filesystems.disks.bunny.secret' => $secret,
                    'filesystems.disks.bunny.region' => $region,
                    'filesystems.disks.bunny.bucket' => $bucket,
                    'filesystems.disks.bunny.url' => $url ?: null,
                    'filesystems.disks.bunny.endpoint' => $endpoint,
                    'filesystems.disks.bunny.use_path_style_endpoint' => false,
                ]);
            }

            $disk = $driver;
            $testFileName = 'connection-test-'.time().'.txt';
            $testContent = 'Frnkln Storage Connection Test: '.now()->toIso8601String();

            Storage::disk($disk)->put($testFileName, $testContent, 'public');

            if (! Storage::disk($disk)->exists($testFileName)) {
                throw new \Exception(__('media::media.test_file_not_found'));
            }

            Storage::disk($disk)->delete($testFileName);

            return back()->with('success', __('media::media.test_connection_success', ['driver' => strtoupper($driver)]));
        } catch (\Throwable $e) {
            return back()->with('error', __('media::media.test_connection_failed', ['error' => $e->getMessage()]));
        }
    }
}
