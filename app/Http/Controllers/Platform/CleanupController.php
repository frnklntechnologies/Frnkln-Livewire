<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\LogsAuditEvents;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Throwable;

class CleanupController extends Controller
{
    use LogsAuditEvents;

    /**
     * Display the cache management and system cleanup page.
     */
    public function index(): View
    {
        Gate::authorize('cleanup.manage');

        $cacheSize = $this->getDirectorySize(storage_path('framework/cache/data'));
        $viewsSize = $this->getDirectorySize(storage_path('framework/views'));
        $viewsCount = $this->getDirectoryFileCount(storage_path('framework/views'));
        $logsSize = $this->getLogsSize();

        $isConfigCached = File::exists(base_path('bootstrap/cache/config.php'));
        $isRoutesCached = File::exists(base_path('bootstrap/cache/routes-v7.php'));
        $isEventsCached = File::exists(base_path('bootstrap/cache/events.php'));

        $items = [
            [
                'key' => 'cache',
                'icon' => 'Database01Icon',
                'color' => 'blue',
                'title' => 'platform.cleanup.items.cache.title',
                'description' => 'platform.cleanup.items.cache.description',
                'size' => $this->formatBytes($cacheSize),
                'raw_size' => $cacheSize,
            ],
            [
                'key' => 'views',
                'icon' => 'FileCodeIcon',
                'color' => 'amber',
                'title' => 'platform.cleanup.items.views.title',
                'description' => 'platform.cleanup.items.views.description',
                'size' => $this->formatBytes($viewsSize),
                'raw_size' => $viewsSize,
                'count' => $viewsCount,
            ],
            [
                'key' => 'config',
                'icon' => 'Settings01Icon',
                'color' => 'cyan',
                'title' => 'platform.cleanup.items.config.title',
                'description' => 'platform.cleanup.items.config.description',
                'is_cached' => $isConfigCached,
            ],
            [
                'key' => 'routes',
                'icon' => 'Route01Icon',
                'color' => 'emerald',
                'title' => 'platform.cleanup.items.routes.title',
                'description' => 'platform.cleanup.items.routes.description',
                'is_cached' => $isRoutesCached,
            ],
            [
                'key' => 'logs',
                'icon' => 'File01Icon',
                'color' => 'rose',
                'title' => 'platform.cleanup.items.logs.title',
                'description' => 'platform.cleanup.items.logs.description',
                'size' => $this->formatBytes($logsSize),
                'raw_size' => $logsSize,
            ],
            [
                'key' => 'events',
                'icon' => 'FlashIcon',
                'color' => 'purple',
                'title' => 'platform.cleanup.items.events.title',
                'description' => 'platform.cleanup.items.events.description',
                'is_cached' => $isEventsCached,
            ],
        ];

        $totalSize = $cacheSize + $viewsSize + $logsSize;
        $lastLog = AuditLog::whereIn('event', ['system_cleanup_executed', 'system_cleanup_all_executed'])
            ->latest()
            ->first();

        return view('dashboard::pages.platform.cleanup.index', [
            'items' => $items,
            'totalSize' => $this->formatBytes($totalSize),
            'rawTotalSize' => $totalSize,
            'lastCleanup' => $lastLog?->created_at?->diffForHumans() ?? null,
            'lastCleanupAt' => $lastLog?->created_at?->format('d/m/Y H:i') ?? null,
        ]);
    }

    /**
     * Clear a specific cache or log item.
     */
    public function clear(Request $request): RedirectResponse
    {
        Gate::authorize('cleanup.manage');

        $validated = $request->validate([
            'type' => 'required|string|in:cache,views,config,routes,logs,events',
        ]);

        $type = $validated['type'];

        try {
            match ($type) {
                'cache' => (function () {
                    Artisan::call('cache:clear');
                    Cache::flush();
                })(),
                'views' => Artisan::call('view:clear'),
                'config' => Artisan::call('config:clear'),
                'routes' => Artisan::call('route:clear'),
                'logs' => $this->clearLogFiles(),
                'events' => Artisan::call('event:clear'),
            };

            $this->auditLog('system_cleanup_executed', ['type' => $type]);

            return back()->with('success', __("platform.cleanup.flash.{$type}_cleared"));
        } catch (Throwable $e) {
            return back()->with('error', __('platform.cleanup.flash.error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Clear all system caches and logs at once.
     */
    public function clearAll(): RedirectResponse
    {
        Gate::authorize('cleanup.manage');

        try {
            Artisan::call('optimize:clear');
            Cache::flush();
            $this->clearLogFiles();

            $this->auditLog('system_cleanup_all_executed', ['all' => true]);

            return back()->with('success', __('platform.cleanup.flash.all_cleared'));
        } catch (Throwable $e) {
            return back()->with('error', __('platform.cleanup.flash.error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Delete or truncate log files in storage/logs.
     */
    protected function clearLogFiles(): void
    {
        $logsPath = storage_path('logs');
        if (File::isDirectory($logsPath)) {
            $files = File::glob($logsPath.'/*.log');
            foreach ($files as $file) {
                try {
                    File::put($file, '');
                } catch (Throwable) {
                    // Ignore unreadable or locked log files
                }
            }
        }
    }

    /**
     * Calculate directory total size in bytes.
     */
    protected function getDirectorySize(string $path): int
    {
        if (! File::isDirectory($path)) {
            return 0;
        }

        $size = 0;
        foreach (File::allFiles($path) as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    /**
     * Count files in a directory.
     */
    protected function getDirectoryFileCount(string $path): int
    {
        if (! File::isDirectory($path)) {
            return 0;
        }

        return count(File::files($path));
    }

    /**
     * Calculate total size of log files.
     */
    protected function getLogsSize(): int
    {
        $logsPath = storage_path('logs');
        if (! File::isDirectory($logsPath)) {
            return 0;
        }

        $size = 0;
        $files = File::glob($logsPath.'/*.log');
        foreach ($files as $file) {
            $size += File::size($file);
        }

        return $size;
    }

    /**
     * Format bytes to human readable format.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $base = log($bytes, 1024);
        $index = (int) floor($base);
        $index = min($index, count($units) - 1);

        $value = round(pow(1024, $base - $index), $precision);

        return number_format($value, $precision, ',', '.').' '.$units[$index];
    }
}
