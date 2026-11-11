<?php

namespace Plugins\MediaManager\Services;

use App\Models\Setting;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Plugins\MediaManager\Models\Media;
use ZipArchive;

class MediaStorageService
{
    /**
     * Get the active storage disk.
     */
    public function getStorageDisk(): string
    {
        $driver = Setting::getValue('media.driver', 'local');

        return in_array($driver, ['s3', 'wasabi', 'r2', 'do_spaces', 'bunny'], true) ? $driver : 'public';
    }

    /**
     * Delete thumbnails associated with the media.
     */
    public function deleteThumbnails(Media $media): void
    {
        $path = $media->path;
        $directory = dirname($path);
        $filename = basename($path);
        $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $disk = $this->getStorageDisk();
        $files = Storage::disk($disk)->files($directory);

        foreach ($files as $file) {
            $basename = basename($file);
            $pattern = '/^'.preg_quote($nameWithoutExt, '/').'-thumb-.*\.'.preg_quote($extension, '/').'$/';

            if (preg_match($pattern, $basename)) {
                Storage::disk($disk)->delete($file);
            }
        }
    }

    /**
     * Permanently delete a media file and its thumbnails from storage and database.
     */
    public function forceDeleteMedia(Media $media): void
    {
        $this->deleteThumbnails($media);
        Storage::disk($this->getStorageDisk())->delete($media->path);
        $media->forceDelete();
    }

    /**
     * Create a temporary ZIP archive for the given collection of Media items.
     *
     * @param  iterable<int, Media>  $files
     * @return array{path: string, filename: string}|null
     */
    public function createExportZip(iterable $files): ?array
    {
        $zipFileName = 'media-export-'.time().'.zip';
        $zipPath = storage_path('app/temp/'.$zipFileName);

        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $disk = $this->getStorageDisk();
        $fileNames = [];

        foreach ($files as $file) {
            if ($disk === 'public') {
                $filePath = Storage::disk('public')->path($file->path);

                if (file_exists($filePath)) {
                    $fileName = $this->resolveUniqueArchiveEntryName($file->name, $fileNames);
                    $fileNames[] = $fileName;
                    $zip->addFile($filePath, $fileName);
                }
            } elseif (Storage::disk($disk)->exists($file->path)) {
                $content = Storage::disk($disk)->get($file->path);
                if ($content !== null) {
                    $fileName = $this->resolveUniqueArchiveEntryName($file->name, $fileNames);
                    $fileNames[] = $fileName;
                    $zip->addFromString($fileName, $content);
                }
            }
        }

        $zip->close();

        return [
            'path' => $zipPath,
            'filename' => $zipFileName,
        ];
    }

    /**
     * Find usages of a media item across Blog Posts, Sliders, and Pages.
     *
     * @return array<int, array{type: string, title: string, status: mixed, url: string|null}>
     */
    public function findUsages(Media $media): array
    {
        $usages = [];
        $path = $media->path;

        $pluginManager = app()->bound(PluginManager::class)
            ? app(PluginManager::class)
            : null;

        // 1. Blog Posts
        $postClass = 'Plugins\\Blog\\Models\\Post';
        $blogEnabled = $pluginManager ? $pluginManager->isEnabled('blog') : true;

        if ($blogEnabled && class_exists($postClass) && Schema::hasTable('blog_posts')) {
            $posts = $postClass::where('image', 'like', '%'.$path.'%')
                ->orWhere('seo_image', 'like', '%'.$path.'%')
                ->get();

            foreach ($posts as $post) {
                $usages[] = [
                    'type' => 'Blog',
                    'title' => $post->title,
                    'status' => $post->status,
                    'url' => Route::has('blog.posts.edit') ? route('blog.posts.edit', $post->uuid ?: $post->id) : null,
                ];
            }
        }

        // 2. Sliders
        $sliderItemClass = 'Plugins\\Slider\\Models\\SliderItem';
        $sliderEnabled = $pluginManager ? $pluginManager->isEnabled('slider') : true;

        if ($sliderEnabled && class_exists($sliderItemClass) && Schema::hasTable('slider_items')) {
            $sliderItems = $sliderItemClass::where('image', 'like', '%'.$path.'%')
                ->with('slider')
                ->get();

            foreach ($sliderItems as $item) {
                if (! $item->slider) {
                    continue;
                }
                $usages[] = [
                    'type' => 'Slider',
                    'title' => ($item->slider->name ?? 'Slider').' - '.($item->title ?: 'Item'),
                    'status' => $item->slider->status,
                    'url' => Route::has('slider.edit') && ($item->slider->uuid ?: $item->slider_id)
                        ? route('slider.edit', $item->slider->uuid ?: $item->slider_id)
                        : null,
                ];
            }
        }

        // 3. Pages
        $pageClass = 'App\\Models\\Page';
        if (class_exists($pageClass) && Schema::hasTable('pages')) {
            $pages = $pageClass::where('content', 'like', '%'.$path.'%')
                ->orWhere('builder_content', 'like', '%'.$path.'%')
                ->get();

            foreach ($pages as $page) {
                $pageIdentifier = $page->uuid ?: $page->id;
                $url = null;
                if ($page->use_builder && Route::has('pages.builder')) {
                    $url = route('pages.builder', $pageIdentifier);
                } elseif (Route::has('pages.edit')) {
                    $url = route('pages.edit', $pageIdentifier);
                }

                $usages[] = [
                    'type' => 'Page',
                    'title' => $page->title,
                    'status' => $page->status,
                    'url' => $url,
                ];
            }
        }

        return $usages;
    }

    /**
     * @param  array<int, string>  $existingNames
     */
    private function resolveUniqueArchiveEntryName(string $originalName, array $existingNames): string
    {
        $fileName = $originalName;
        $counter = 1;

        while (in_array($fileName, $existingNames, true)) {
            $pathInfo = pathinfo($originalName);
            $ext = ! empty($pathInfo['extension']) ? '.'.$pathInfo['extension'] : '';
            $fileName = $pathInfo['filename'].'-'.$counter.$ext;
            $counter++;
        }

        return $fileName;
    }
}
