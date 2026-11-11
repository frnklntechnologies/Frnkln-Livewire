<?php

namespace Plugins\MediaManager\Services;

use App\Services\SettingsService;
use Frnkln\Support\UploadSecurityGuard;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Plugins\MediaManager\Models\Media;

class MediaUploadService
{
    public function __construct(
        protected SettingsService $settings,
        protected MediaStorageService $storageService,
        protected ThumbnailService $thumbnailService,
        protected SvgSanitizerService $svgSanitizer,
    ) {}

    /**
     * Process and store a single media file from an UploadedFile instance or local file path string.
     */
    public function processAndStoreMediaFile(
        UploadedFile|string $fileSource,
        string $originalName,
        ?string $mimeType,
        int $size,
        ?int $targetFolderId,
        mixed $user,
    ): Media {
        $settings = $this->settings->getByPrefix('media.');
        $useOriginalName = filter_var($settings['media.use_original_name'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $convertToUuid = filter_var($settings['media.convert_to_uuid'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $convertToWebp = filter_var($settings['media.convert_to_webp'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $customizePath = filter_var($settings['media.customize_path'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rawUploadPath = $settings['media.upload_path'] ?? 'media';
        $uploadPath = preg_replace('/[^a-zA-Z0-9\-\_\/]/', '', (string) $rawUploadPath);
        $uploadPath = preg_replace('/\.\.+/', '', (string) $uploadPath);
        $uploadPath = trim((string) $uploadPath, '/');
        $uploadPath = $uploadPath ?: 'media';

        $thumbnailsEnabled = filter_var($settings['media.thumbnails_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $thumbnailsSizesRaw = $settings['media.thumbnails_sizes'] ?? null;
        $thumbnailsSizes = $thumbnailsSizesRaw ? json_decode((string) $thumbnailsSizesRaw, true) : [
            ['name' => 'Featured', 'width' => 565, 'height' => 375],
            ['name' => 'Medium', 'width' => 540, 'height' => 360],
            ['name' => 'Small', 'width' => 375, 'height' => 250],
        ];
        $thumbnailsCropPosition = (string) ($settings['media.thumbnails_crop_position'] ?? 'center');

        $realPath = $fileSource instanceof UploadedFile ? $fileSource->getRealPath() : $fileSource;
        UploadSecurityGuard::validate($fileSource, [], $originalName);

        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $type = $this->determineFileType($mimeType ?: 'application/octet-stream');

        $isConvertibleToWebp = $convertToWebp && $type === 'image' && in_array(strtolower($extension), ['jpg', 'jpeg', 'png'], true);
        $webpContent = null;
        $imgInstance = null;

        if ($isConvertibleToWebp && (extension_loaded('gd') || extension_loaded('imagick'))) {
            try {
                $driver = extension_loaded('gd') ? new GdDriver : new ImagickDriver;
                $manager = new ImageManager($driver);
                $imgInstance = $manager->decode($realPath);
                $encoded = $imgInstance->encodeUsingFormat(Format::WEBP, quality: 85);
                $webpContent = $encoded->toString();
                $extension = 'webp';
                $mimeType = 'image/webp';
                $size = strlen($webpContent);
            } catch (\Throwable $e) {
                Log::warning('WebP conversion failed for '.$originalName.': '.$e->getMessage());
                $webpContent = null;
                $imgInstance = null;
            }
        }

        $basePath = $customizePath ? $uploadPath : 'media/'.$user->id;
        $disk = $this->storageService->getStorageDisk();

        if ($convertToUuid) {
            $filename = Str::uuid().'.'.$extension;
        } else {
            $nameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
            if ($webpContent !== null) {
                $baseFilename = $useOriginalName ? $nameWithoutExt : Str::slug($nameWithoutExt);
                $filename = $baseFilename.'.webp';
            } elseif ($useOriginalName) {
                $filename = $originalName;
            } else {
                $filename = Str::slug($nameWithoutExt).'.'.$extension;
            }

            $counter = 1;
            $originalFilename = $filename;
            $nameInfo = pathinfo($originalFilename);
            $nameWithoutExt = $nameInfo['filename'];
            $ext = $nameInfo['extension'] ?? '';
            $extSuffix = $ext ? '.'.$ext : '';

            while (Storage::disk($disk)->exists($basePath.'/'.$filename)) {
                $filename = $nameWithoutExt.'-'.$counter.$extSuffix;
                $counter++;
            }
        }

        if ($webpContent !== null) {
            Storage::disk($disk)->put($basePath.'/'.$filename, $webpContent, 'public');
            $path = $basePath.'/'.$filename;
        } elseif ($fileSource instanceof UploadedFile) {
            $path = $fileSource->storeAs($basePath, $filename, $disk);
        } else {
            Storage::disk($disk)->putFileAs($basePath, new File($realPath), $filename, 'public');
            $path = $basePath.'/'.$filename;
        }

        if (strtolower($extension) === 'svg' || $mimeType === 'image/svg+xml') {
            if ($disk === 'public') {
                $this->svgSanitizer->sanitizeFile(Storage::disk($disk)->path($path));
            } else {
                $svgContent = Storage::disk($disk)->get($path);
                if ($svgContent) {
                    $sanitized = $this->svgSanitizer->sanitizeString($svgContent);
                    Storage::disk($disk)->put($path, $sanitized, 'public');
                }
            }
            $size = Storage::disk($disk)->size($path);
        }

        $media = Media::create([
            'user_id' => $user->id,
            'media_folder_id' => $targetFolderId,
            'name' => $filename,
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => $size,
            'type' => $type,
        ]);

        if ($thumbnailsEnabled && $type === 'image' && ! empty($thumbnailsSizes)) {
            $source = $imgInstance ?? $realPath;
            $this->thumbnailService->generate(
                $source,
                $basePath,
                $filename,
                $extension,
                $thumbnailsSizes,
                $thumbnailsCropPosition,
                $disk
            );
        }

        return $media;
    }

    public function determineFileType(string $mimeType): string
    {
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }

        $documentTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
        ];

        if (in_array($mimeType, $documentTypes, true)) {
            return 'document';
        }

        return 'file';
    }
}
