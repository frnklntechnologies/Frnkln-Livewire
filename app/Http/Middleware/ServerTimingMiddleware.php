<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds a `Server-Timing` header (total time, query count/time, peak memory) so page
 * performance can be inspected in the browser's Network panel. Local environment only.
 */
class ServerTimingMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);

        $queryCount = 0;
        $queryMilliseconds = 0.0;
        DB::listen(function ($query) use (&$queryCount, &$queryMilliseconds): void {
            $queryCount++;
            $queryMilliseconds += $query->time;
        });

        $response = $next($request);

        $totalMilliseconds = (microtime(true) - $start) * 1000;
        $peakMemoryMegabytes = memory_get_peak_usage(true) / 1048576;

        $response->headers->set('Server-Timing', implode(', ', [
            sprintf('total;dur=%.1f', $totalMilliseconds),
            sprintf('db;dur=%.1f;desc="%d queries"', $queryMilliseconds, $queryCount),
            sprintf('mem;desc="%.1f MB"', $peakMemoryMegabytes),
        ]));

        return $response;
    }
}
