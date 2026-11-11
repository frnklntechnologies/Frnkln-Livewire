<?php

namespace Plugins\MediaManager\Services;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Plugins\MediaManager\Models\Media;

class MediaImageEditorService
{
    public function __construct(
        protected SettingsService $settings,
        protected MediaStorageService $storageService,
        protected ThumbnailService $thumbnailService,
    ) {}

    /**
     * Apply image canvas edits (base64) and/or alt_text updates to a Media item (in-place or as copy).
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws InvalidArgumentException
     */
    public function applyEdit(Media $media, array $validated, bool $asCopy = false): Media
    {
        $targetMedia = $media;
        $disk = $this->storageService->getStorageDisk();

        // Validate base64 image data before mutating/copying files
        $imageData = null;
        if (! empty($validated['image'])) {
            $dataUri = (string) $validated['image'];
            if (str_contains($dataUri, ',')) {
                $dataUri = substr($dataUri, strpos($dataUri, ',') + 1);
            }

            $decoded = base64_decode($dataUri, true);
            if ($decoded === false) {
                throw new InvalidArgumentException('Invalid image data');
            }

            $lowerData = strtolower(substr($decoded, 0, 8192));
            if (str_contains($lowerData, '<?php') || str_contains($lowerData, '<?=') || str_contains($lowerData, '<script language="php"')) {
                throw new InvalidArgumentException('Malicious executable payload detected in image data.');
            }

            $imageData = $decoded;
        }

        if ($asCopy) {
            $targetMedia = $media->replicate();

            $extension = pathinfo($media->path, PATHINFO_EXTENSION);
            $filenameWithoutExt = pathinfo($media->path, PATHINFO_FILENAME);
            $basePath = dirname($media->path);
            $i = 1;
            do {
                $newFilename = $filenameWithoutExt.'-copy'.($i > 1 ? '-'.$i : '').'.'.$extension;
                $newPath = ($basePath === '.' || $basePath === '') ? $newFilename : $basePath.'/'.$newFilename;
                $i++;
            } while (Storage::disk($disk)->exists($newPath));

            $targetMedia->path = $newPath;

            $suffix = app()->getLocale() === 'pt_BR' ? 'Cópia' : 'Copy';
            $originalName = pathinfo($media->name, PATHINFO_FILENAME);
            $originalExt = pathinfo($media->name, PATHINFO_EXTENSION);
            $j = 1;
            do {
                $newName = $originalName.' ('.$suffix.($j > 1 ? ' '.$j : '').')'.($originalExt ? '.'.$originalExt : '');
                $nameExists = Media::where('media_folder_id', $media->media_folder_id)->where('name', $newName)->exists();
                $j++;
            } while ($nameExists);

            $targetMedia->name = $newName;

            if ($imageData === null) {
                Storage::disk($disk)->copy($media->path, $targetMedia->path);
            }
        }

        if (array_key_exists('alt_text', $validated)) {
            $targetMedia->alt_text = $validated['alt_text'];
        }

        if ($imageData !== null) {
            Storage::disk($disk)->put($targetMedia->path, $imageData, 'public');
            $targetMedia->size = strlen($imageData);
        }

        if ($imageData !== null || $asCopy) {
            $settings = $this->settings->getByPrefix('media.');
            $thumbnailsEnabled = filter_var($settings['media.thumbnails_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($thumbnailsEnabled && $targetMedia->type === 'image') {
                $thumbnailsSizesRaw = $settings['media.thumbnails_sizes'] ?? null;
                $thumbnailsSizes = $thumbnailsSizesRaw ? json_decode((string) $thumbnailsSizesRaw, true) : [
                    ['name' => 'Featured', 'width' => 565, 'height' => 375],
                    ['name' => 'Medium',   'width' => 540, 'height' => 360],
                    ['name' => 'Small',    'width' => 375, 'height' => 250],
                ];
                $thumbnailsCropPosition = (string) ($settings['media.thumbnails_crop_position'] ?? 'center');
                $extension = pathinfo($targetMedia->path, PATHINFO_EXTENSION);
                $basePath = dirname($targetMedia->path);
                $filename = basename($targetMedia->path);

                $imgContent = $disk === 'public'
                    ? Storage::disk($disk)->path($targetMedia->path)
                    : Storage::disk($disk)->get($targetMedia->path);

                $this->thumbnailService->generate(
                    $imgContent,
                    $basePath,
                    $filename,
                    $extension,
                    $thumbnailsSizes,
                    $thumbnailsCropPosition,
                    $disk
                );
            }
        }

        $targetMedia->save();

        return $targetMedia;
    }
}
