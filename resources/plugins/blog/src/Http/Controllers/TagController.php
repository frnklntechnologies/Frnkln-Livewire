<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Tag;

class TagController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('blog.posts.view');

        $tags = Tag::query()
            ->when($request->query('q'), fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'tags' => $tags,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('blog.posts.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
        ]);

        $name = trim($validated['name']);
        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($name);

        $tag = Tag::firstOrCreate(
            ['slug' => $slug],
            ['name' => $name]
        );

        return response()->json([
            'success' => true,
            'tag' => $tag,
        ]);
    }
}
