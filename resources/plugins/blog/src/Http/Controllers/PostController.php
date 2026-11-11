<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Plugins\Blog\Models\Tag;
use Plugins\Blog\Tables\PostsTable;

class PostController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request)
    {
        Gate::authorize('blog.posts.view');

        return view('blog::posts.index', [
            'table' => (new PostsTable($request))->toArray(),
        ]);
    }

    public function create(PluginManager $pluginManager)
    {
        Gate::authorize('blog.posts.create');

        $hasMediaManager = $pluginManager->isEnabled('media-manager');
        $extraProps = Hook::filter('entity.form.props', [], null, 'blog_post');

        return view('blog::posts.create', array_merge([
            'categories' => Category::query()->where('status', 'published')->get(),
            'availableTags' => Tag::all(),
            'hasMediaManager' => $hasMediaManager,
        ], $extraProps));
    }

    public function store(Request $request)
    {
        Gate::authorize('blog.posts.create');

        $rules = [
            'title' => 'required|string|max:255',
            'status' => 'required|in:draft,published,archived,scheduled',
            'categories' => 'nullable|array',
            'categories.*' => 'exists:blog_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string',
            'faqs.*.answer' => 'nullable|string',
            'content' => 'nullable|string',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'schedule_post' => 'nullable|date',
            'seo_title' => 'nullable|string',
            'seo_description' => 'nullable|string',
            'seo_image' => 'nullable|string',
            'seo_index' => 'nullable|string',
        ];

        if (empty($request->slug) && ! empty($request->title)) {
            $request->merge(['slug' => Str::slug($request->title)]);
        }

        $rules = array_merge($rules, Post::slugValidationRules());

        $validated = $request->validate($rules);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        $validated['author_id'] = auth()->id();

        try {
            $post = Post::create($validated);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => __('validation.unique', ['attribute' => 'slug']),
            ]);
        }

        if (! empty($validated['categories'])) {
            $rawCategories = (array) $validated['categories'];
            $uuids = array_values(array_filter($rawCategories, fn ($id) => is_string($id) && Str::isUuid($id)));
            $numericIds = array_values(array_filter($rawCategories, 'is_numeric'));

            $query = Category::query();
            if (! empty($uuids) && ! empty($numericIds)) {
                $query->where(function ($q) use ($uuids, $numericIds) {
                    $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
                });
            } elseif (! empty($uuids)) {
                $query->whereIn('uuid', $uuids);
            } elseif (! empty($numericIds)) {
                $query->whereIn('id', $numericIds);
            } else {
                $query->whereRaw('1 = 0');
            }

            $categoryIds = $query->pluck('id')->toArray();
            $post->categories()->sync($categoryIds);
        }

        // Handle tags - find or create tags by name and sync
        if (! empty($validated['tags'])) {
            $tagIds = [];
            foreach ($validated['tags'] as $tagName) {
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $tagIds[] = $tag->id;
            }
            $post->tags()->sync($tagIds);
        }

        Hook::action('entity.form.saved', $post, $request);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $isPublished = $post->status === 'published';
            $titleKey = $isPublished ? 'blog::posts.notifications.post_published_title' : 'blog::posts.notifications.post_created_title';
            $msgKey = $isPublished ? 'blog::posts.notifications.post_published_message' : 'blog::posts.notifications.post_created_message';

            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: $isPublished ? 'content.post.published' : 'content.post.created',
                    title: __($titleKey),
                    message: __($msgKey, ['title' => $post->title, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'NewsIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blog/posts/{$post->uuid}/edit",
                    plugin: 'blog',
                    entityType: Post::class,
                    entityId: $post->id,
                    data: ['post_id' => $post->id, 'post_uuid' => $post->uuid, 'post_title' => $post->title]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return $this->redirectAfterSave($request, route('blog.posts.index'), route('blog.posts.edit', $post))->with('success', __('blog::blog.flash_post_created'));
    }

    public function edit(Request $request, Post $post, PluginManager $pluginManager)
    {
        Gate::authorize('blog.posts.edit');

        $post->load(['categories', 'tags']);

        $hasMediaManager = $pluginManager->isEnabled('media-manager');
        $extraProps = Hook::filter('entity.form.props', [], $post, 'blog_post');

        $lockResult = app(EditLockManager::class)->acquire(
            'blog.posts',
            $post->uuid ?: $post->id,
            $request->user()
        );

        return view('blog::posts.edit', array_merge([
            'post' => $post,
            'categories' => Category::query()->where('status', 'published')->orWhereIn('id', $post->categories->modelKeys())->get(),
            'availableTags' => Tag::all(),
            'hasMediaManager' => $hasMediaManager,
            'lock' => $lockResult['lock'] ?? null,
        ], $extraProps));
    }

    public function update(Request $request, Post $post)
    {
        Gate::authorize('blog.posts.edit');

        $rules = [
            'title' => 'required|string|max:255',
            'status' => 'required|in:draft,published,archived,scheduled',
            'categories' => 'nullable|array',
            'categories.*' => 'required',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string',
            'faqs.*.answer' => 'nullable|string',
            'content' => 'nullable|string',
            'description' => 'nullable|string',
            'image' => 'nullable|string',
            'schedule_post' => 'nullable|date',
            'seo_title' => 'nullable|string',
            'seo_description' => 'nullable|string',
            'seo_image' => 'nullable|string',
            'seo_index' => 'nullable|string',
        ];

        if (empty($request->slug) && ! empty($request->title)) {
            $request->merge(['slug' => Str::slug($request->title)]);
        }

        $rules = array_merge($rules, Post::slugValidationRules($post->id));

        $validated = $request->validate($rules);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        $previousStatus = $post->status;

        try {
            $post->update($validated);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => __('validation.unique', ['attribute' => 'slug']),
            ]);
        }

        // Capture original category IDs
        $originalCategoryIds = $post->categories()->pluck('blog_categories.id')->toArray();

        if (isset($validated['categories'])) {
            $rawCategories = (array) $validated['categories'];
            $uuids = array_values(array_filter($rawCategories, fn ($id) => is_string($id) && Str::isUuid($id)));
            $numericIds = array_values(array_filter($rawCategories, 'is_numeric'));

            $query = Category::query();
            if (! empty($uuids) && ! empty($numericIds)) {
                $query->where(function ($q) use ($uuids, $numericIds) {
                    $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
                });
            } elseif (! empty($uuids)) {
                $query->whereIn('uuid', $uuids);
            } elseif (! empty($numericIds)) {
                $query->whereIn('id', $numericIds);
            } else {
                $query->whereRaw('1 = 0');
            }

            $categoryIds = $query->pluck('id')->toArray();

            $post->categories()->sync($categoryIds);
        }

        // Capture new category IDs
        $newCategoryIds = $post->categories()->pluck('blog_categories.id')->toArray();
        sort($originalCategoryIds);
        sort($newCategoryIds);

        if ($originalCategoryIds !== $newCategoryIds) {
            AuditLog::create([
                'user_id' => Auth::id(),
                'event' => 'updated',
                'auditable_type' => get_class($post),
                'auditable_id' => $post->id,
                'old_values' => ['categories' => $originalCategoryIds],
                'new_values' => ['categories' => $newCategoryIds],
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        // Handle tags - find or create tags by name and sync
        if (isset($validated['tags'])) {
            $tagIds = [];
            foreach ($validated['tags'] as $tagName) {
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $tagIds[] = $tag->id;
            }
            $post->tags()->sync($tagIds);
        }

        Hook::action('entity.form.saved', $post, $request);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $justPublished = $previousStatus !== 'published' && $post->status === 'published';
            $titleKey = $justPublished ? 'blog::posts.notifications.post_published_title' : 'blog::posts.notifications.post_updated_title';
            $msgKey = $justPublished ? 'blog::posts.notifications.post_published_message' : 'blog::posts.notifications.post_updated_message';

            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: $justPublished ? 'content.post.published' : 'content.post.updated',
                    title: __($titleKey),
                    message: __($msgKey, ['title' => $post->title, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'NewsIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blog/posts/{$post->uuid}/edit",
                    plugin: 'blog',
                    entityType: Post::class,
                    entityId: $post->id,
                    data: ['post_id' => $post->id, 'post_uuid' => $post->uuid, 'post_title' => $post->title]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        // Redirect to index page
        app(EditLockManager::class)->release('blog.posts', $post->uuid ?: $post->id, $request->user());

        return $this->redirectAfterSave($request, route('blog.posts.index'), route('blog.posts.edit', $post))->with('success', __('blog::blog.flash_post_updated'));
    }

    public function destroy(Post $post)
    {
        Gate::authorize('blog.posts.delete');

        $postTitle = $post->title;
        $postId = $post->id;
        $postPaths = array_map(
            fn (string $url) => parse_url($url, PHP_URL_PATH),
            [route('blog.posts.edit', $post->uuid ?: $post->id), route('blog.posts.edit', $post->id)],
        );
        $post->delete();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.post.deleted',
                    title: __('blog::posts.notifications.post_deleted_title'),
                    message: __('blog::posts.notifications.post_deleted_message', ['title' => $postTitle, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/blog/posts",
                    plugin: 'blog',
                    entityType: Post::class,
                    entityId: $postId,
                    data: ['post_id' => $postId, 'post_title' => $postTitle]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        // Stay on the page the delete came from (e.g. a category's posts table), unless it was this post's own edit page.
        $previous = url()->previous(route('blog.posts.index'));
        $cameFromDeletedPost = in_array(parse_url($previous, PHP_URL_PATH), $postPaths, true);
        $redirect = $cameFromDeletedPost || $previous === url()->current()
            ? redirect()->route('blog.posts.index')
            : redirect()->to($previous);

        return $redirect->with('success', __('blog::blog.flash_post_deleted'));
    }

    public function bulkDestroy(Request $request)
    {
        Gate::authorize('blog.posts.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        $ids = (array) $validated['ids'];
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        $query = Post::query();
        if (! empty($uuids) && ! empty($numericIds)) {
            $query->where(function ($q) use ($uuids, $numericIds) {
                $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
            });
        } elseif (! empty($uuids)) {
            $query->whereIn('uuid', $uuids);
        } elseif (! empty($numericIds)) {
            $query->whereIn('id', $numericIds);
        } else {
            return redirect()->back()->with('error', __('blog::blog.flash_no_posts_selected'));
        }

        $query->get()->each->delete();

        $count = count($validated['ids']);
        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.post.bulk_deleted',
                    title: __('blog::posts.notifications.post_bulk_deleted_title'),
                    message: __('blog::posts.notifications.post_bulk_deleted_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/blog/posts",
                    plugin: 'blog',
                    entityType: Post::class,
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->back()->with('success', __('blog::blog.flash_posts_bulk_deleted'));
    }

    public function bulkStatus(Request $request)
    {
        Gate::authorize('blog.posts.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'status' => 'required|in:draft,published,archived,scheduled',
        ]);

        $ids = (array) $validated['ids'];
        $uuids = array_values(array_filter($ids, fn ($id) => is_string($id) && Str::isUuid($id)));
        $numericIds = array_values(array_filter($ids, 'is_numeric'));

        $query = Post::query();
        if (! empty($uuids) && ! empty($numericIds)) {
            $query->where(function ($q) use ($uuids, $numericIds) {
                $q->whereIn('uuid', $uuids)->orWhereIn('id', $numericIds);
            });
        } elseif (! empty($uuids)) {
            $query->whereIn('uuid', $uuids);
        } elseif (! empty($numericIds)) {
            $query->whereIn('id', $numericIds);
        } else {
            return redirect()->back()->with('error', __('blog::blog.flash_no_posts_selected'));
        }

        $query->get()->each(function ($post) use ($validated) {
            $post->update(['status' => $validated['status']]);
        });

        $count = count($validated['ids']);
        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.post.bulk_status_updated',
                    title: __('blog::posts.notifications.post_bulk_status_title'),
                    message: __('blog::posts.notifications.post_bulk_status_message', ['count' => $count, 'status' => $validated['status'], 'user' => $user?->name ?? 'Usuário']),
                    icon: 'NewsIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blog/posts",
                    plugin: 'blog',
                    entityType: Post::class,
                    data: ['count' => $count, 'status' => $validated['status']]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->back()->with('success', __('blog::blog.flash_posts_status_updated'));
    }
}
