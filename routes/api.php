<?php

use App\Models\Page;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    // Health / connectivity check
    Route::get('/ping', function (Request $request) {
        $apiKey = $request->attributes->get('api_key');

        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
            'version' => config('frnkln.version', '1.0.0'),
            'authenticated' => (bool) $apiKey,
            'authenticated_as' => $apiKey ? $apiKey->name : null,
            'key_prefix' => $apiKey ? $apiKey->key_prefix : null,
            'scopes' => $apiKey ? ($apiKey->scopes ?? ['*']) : null,
        ]);
    })->name('api.v1.ping');

    // Format dates in the site timezone. Resolved per request (settings are memoized per request).
    $formatDate = function (mixed $date): ?string {
        if (! $date) {
            return null;
        }

        $timezone = (string) (Setting::getValue('general.timezone') ?: config('app.timezone'));

        return Carbon::parse($date)->setTimezone($timezone)->toIso8601String();
    };

    // Serialize the page first, then overwrite the date fields — assigning strings back onto
    // datetime-cast attributes would round-trip them through the cast and lose the offset.
    $serializePage = fn (Page $page): array => array_merge($page->toArray(), array_filter([
        'created_at' => $formatDate($page->created_at),
        'updated_at' => array_key_exists('updated_at', $page->getAttributes()) ? $formatDate($page->updated_at) : false,
    ], fn ($value): bool => $value !== false));

    // Pages (protected by pages:read scope)
    Route::middleware('api.scope:pages:read')->group(function () use ($serializePage) {
        Route::get('/pages', function () use ($serializePage) {
            return Page::select('id', 'title', 'slug', 'status', 'created_at')
                ->published()
                ->paginate(15)
                ->through($serializePage);
        });

        Route::get('/pages/{id_or_slug}', function ($id_or_slug) use ($serializePage) {
            $page = Page::select('id', 'title', 'slug', 'content', 'description', 'status', 'created_at', 'updated_at')
                ->published()
                ->where(function ($q) use ($id_or_slug) {
                    // Only compare the integer id with numeric input: PostgreSQL rejects text for integer columns.
                    $q->where('slug', $id_or_slug)
                        ->when(ctype_digit((string) $id_or_slug), fn ($q) => $q->orWhere('id', (int) $id_or_slug));
                })
                ->firstOrFail();

            return response()->json(['data' => $serializePage($page)]);
        });
    });
});
