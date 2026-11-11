<?php

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Post;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    $formatDate = function ($date) {
        static $timezone = null;
        if ($timezone === null) {
            try {
                $timezone = Setting::getValue('general.timezone', config('app.timezone'));
            } catch (Exception $e) {
                $timezone = config('app.timezone');
            }
        }

        return $date ? Carbon::parse($date)->setTimezone($timezone)->toIso8601String() : null;
    };

    Route::middleware('api.scope:posts:read')->group(function () use ($formatDate) {
        Route::get('/posts', function () use ($formatDate) {
            $posts = Post::select('id', 'uuid', 'title', 'slug', 'status', 'published_at', 'image')
                ->where('status', 'published')
                ->paginate(15);

            $posts->getCollection()->transform(function ($post) use ($formatDate) {
                $post->published_at = $formatDate($post->published_at);

                return $post;
            });

            return $posts;
        });

        Route::get('/posts/{id_or_slug}', function ($id_or_slug) use ($formatDate) {
            $post = Post::select('id', 'uuid', 'title', 'slug', 'content', 'description', 'image', 'status', 'published_at', 'created_at', 'updated_at')
                ->where('status', 'published')
                ->where(function ($q) use ($id_or_slug) {
                    // Compare typed columns only with matching input: PostgreSQL rejects text for integer/uuid columns.
                    $q->where('slug', $id_or_slug)
                        ->when(ctype_digit((string) $id_or_slug), fn ($q) => $q->orWhere('id', (int) $id_or_slug))
                        ->when(Str::isUuid((string) $id_or_slug), fn ($q) => $q->orWhere('uuid', $id_or_slug));
                })
                ->with(['author:id,name', 'categories:id,name,slug', 'tags:id,name,slug'])
                ->firstOrFail();

            $post->published_at = $formatDate($post->published_at);
            $post->created_at = $formatDate($post->created_at);
            $post->updated_at = $formatDate($post->updated_at);

            return response()->json(['data' => $post]);
        });
    });
});
