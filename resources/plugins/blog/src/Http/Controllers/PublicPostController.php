<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Plugins\Blog\Models\Post;

class PublicPostController extends Controller
{
    /**
     * Count one view of a published post (sent once per page load by the theme script).
     */
    public function trackView(int $id): Response
    {
        Post::query()->published()->whereKey($id)->increment('views');

        return response()->noContent();
    }
}
