<?php

namespace Plugins\MediaManager\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ThumbnailService
{
    /**
     * Determine if an image driver (GD or Imagick) is available.
     */
    public function isDriverAvailable(): bool
    {
        return extension_loaded('gd') || extension_loaded('imagick');
    }

    /**
     * Create an ImageManager instance with the best available driver.
     */
    public function createManager(): ?ImageManager
    {
        if (extension_loaded('gd')) {
            return new ImageManager(new GdDriver);
        }

        if (extension_loaded('imagick')) {
            return new ImageManager(new ImagickDriver);
        }

        return null;
    }

    /**
     * Generate thumbnails for an image.
     *
     * @param  ImageInterface|string  $source  Image instance, file path, or raw binary content
     * @param  string  $basePath  Directory path where thumbnails will be saved
     * @param  string  $filename  Base filename (e.g. 'photo.jpg')
     * @param  string  $extension  File extension (e.g. 'jpg')
     * @param  array  $sizes  Array of size definitions: [['name' => 'thumb', 'width' => 150, 'height' => 150], ...]
     * @param  string  $cropPosition  Crop position for cover() ('center', 'top', etc.)
     * @param  string  $disk  Storage disk name
     * @return array<string> List of generated thumbnail paths
     */
    public function generate(
        ImageInterface|string $source,
        string $basePath,
        string $filename,
        string $extension,
        array $sizes,
        string $cropPosition = 'center',
        string $disk = 'public'
    ): array {
        if (empty($sizes)) {
            return [];
        }

        if (! $this->isDriverAvailable()) {
            Log::warning('Thumbnail generation skipped: Neither GD nor Imagick extension is loaded.');

            return [];
        }

        try {
            $manager = $this->createManager();
            if (! $manager) {
                return [];
            }

            $baseImg = $source instanceof ImageInterface ? $source : $manager->decode($source);
            $generated = [];

            foreach ($sizes as $sizeDef) {
                $width = (int) ($sizeDef['width'] ?? 0);
                $height = (int) ($sizeDef['height'] ?? 0);
                $name = $sizeDef['name'] ?? 'thumb';

                if ($width <= 0 && $height <= 0) {
                    continue;
                }

                $thumbImg = clone $baseImg;

                if ($width > 0 && $height > 0) {
                    $thumbImg->cover($width, $height, $cropPosition);
                } elseif ($width > 0) {
                    $thumbImg->resize(width: $width);
                } else {
                    $thumbImg->resize(height: $height);
                }

                $thumbFilename = pathinfo($filename, PATHINFO_FILENAME).'-thumb-'.Str::slug($name).'.'.$extension;
                $thumbPath = ($basePath !== '' ? rtrim($basePath, '/').'/' : '').$thumbFilename;

                $encodedThumb = $thumbImg->encode();
                Storage::disk($disk)->put($thumbPath, $encodedThumb->toString(), 'public');
                $generated[] = $thumbPath;
            }

            return $generated;
        } catch (\Exception $e) {
            Log::error('Thumbnail generation failed: '.$e->getMessage());

            return [];
        }
    }
}
