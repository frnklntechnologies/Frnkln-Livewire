<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    Cache::put('cronjob_heartbeat', now(), 120);
})->everyMinute();

// Clean up temp ZIP files older than 1 hour from storage/app/temp
Schedule::call(function () {
    $tempPath = storage_path('app/temp');
    if (! is_dir($tempPath)) {
        return;
    }
    $cutoff = now()->subHour()->getTimestamp();
    foreach (glob($tempPath.'/*.zip') as $file) {
        if (filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
})->hourly();

// Warm Google Analytics cache in background
Schedule::command('analytics:warm-cache')->hourly();

// Purge read notifications older than 30 days daily
Schedule::command('notifications:purge --days=30')->daily();
