<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Tables\CategoriesTable;
use Plugins\Blog\Tables\PostsTable;

class CategoryController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request): View
    {
        Gate::authorize('blog.categories.view');

        return view('blog::categories.index', [
            'table' => (new CategoriesTable($request))->toArray(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('blog.categories.create');

        $categories = Category::all();

        return view('blog::categories.create', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('blog.categories.create');

        // Convert 'none' to null for parent_id BEFORE validation
        if ($request->parent_id === 'none') {
            $request->merge(['parent_id' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:blog_categories,name',
            'slug' => 'nullable|string|unique:blog_categories,slug',
            'parent_id' => 'nullable|exists:blog_categories,id',
            'description' => 'nullable|string',
            'status' => 'nullable|in:published,draft',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        if (empty($validated['status'])) {
            $validated['status'] = 'published';
        }

        if (! empty($validated['parent_id']) && $validated['parent_id'] === '') {
            $validated['parent_id'] = null;
        }

        $category = Category::create($validated);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blog.category_created',
                    title: __('blog::posts.notifications.category_created_title'),
                    message: __('blog::posts.notifications.category_created_message', ['name' => $category->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderPlus',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blog/categories",
                    plugin: 'blog',
                    entityType: Category::class,
                    entityId: $category->id,
                    data: ['category_id' => $category->id, 'category_name' => $category->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        // If the request expects JSON (AJAX from post create/edit),
        // return the created category instead of redirecting.
        if ($request->expectsJson()) {
            return response()->json([
                'category' => $category,
            ]);
        }

        return $this->redirectAfterSave($request, route('blog.categories.index'), route('blog.categories.edit', $category))->with('success', __('blog::blog.flash_category_created'));
    }

    public function edit(Request $request, Category $category): View
    {
        Gate::authorize('blog.categories.edit');

        $category->load('parent');
        $categories = Category::where('id', '!=', $category->id)->get();

        $lockResult = app(EditLockManager::class)->acquire(
            'blog.categories',
            $category->uuid ?: $category->id,
            $request->user()
        );

        return view('blog::categories.edit', [
            'category' => $category,
            'categories' => $categories,
            'lock' => $lockResult['lock'] ?? null,
            'postsTable' => Gate::allows('blog.posts.view')
                ? (new PostsTable($request))->forCategory($category)->toArray()
                : null,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('blog.categories.edit');

        // Convert 'none' to null for parent_id BEFORE validation
        if ($request->parent_id === 'none') {
            $request->merge(['parent_id' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:blog_categories,name,'.$category->id,
            'slug' => 'nullable|string|unique:blog_categories,slug,'.$category->id,
            'parent_id' => 'nullable',
            'description' => 'nullable|string',
            'status' => 'nullable|in:published,draft',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        if (empty($validated['status'])) {
            $validated['status'] = 'published';
        }

        if (! empty($validated['parent_id'])) {
            $parent = Category::findByIdentifier($validated['parent_id']);
            if ($parent && $parent->id !== $category->id && ! $this->createsCircularHierarchy($category, $parent)) {
                $validated['parent_id'] = $parent->id;
            } else {
                $validated['parent_id'] = null;
            }
        } else {
            $validated['parent_id'] = null;
        }

        $category->update($validated);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blog.category_updated',
                    title: __('blog::posts.notifications.category_updated_title'),
                    message: __('blog::posts.notifications.category_updated_message', ['name' => $category->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconAperture',
                    level: 'info',
                    actionUrl: "/{$adminDir}/blog/categories",
                    plugin: 'blog',
                    entityType: Category::class,
                    entityId: $category->id,
                    data: ['category_id' => $category->id, 'category_name' => $category->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        app(EditLockManager::class)->release('blog.categories', $category->uuid ?: $category->id, $request->user());

        return $this->redirectAfterSave($request, route('blog.categories.index'), route('blog.categories.edit', $category))->with('success', __('blog::blog.flash_category_updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('blog.categories.delete');

        $categoryName = $category->name;
        $categoryId = $category->id;
        $category->delete();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.blog.category_deleted',
                    title: __('blog::posts.notifications.category_deleted_title'),
                    message: __('blog::posts.notifications.category_deleted_message', ['name' => $categoryName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/blog/categories",
                    plugin: 'blog',
                    entityType: Category::class,
                    entityId: $categoryId,
                    data: ['category_id' => $categoryId, 'category_name' => $categoryName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        return redirect()->route('blog.categories.index')->with('success', __('blog::blog.flash_category_deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('blog.categories.delete');

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', __('blog::blog.flash_no_categories_selected'));
        }

        Category::byIdentifiers($ids)->get()->each->delete();

        return redirect()->back()->with('success', __('blog::blog.flash_categories_bulk_deleted'));
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('blog.categories.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'status' => 'required|in:published,draft,archived',
        ]);

        $ids = (array) $validated['ids'];
        if (empty($ids)) {
            return redirect()->back()->with('error', __('blog::blog.flash_no_categories_selected'));
        }

        Category::byIdentifiers($ids)->get()->each(function (Category $category) use ($validated): void {
            $category->update(['status' => $validated['status']]);
        });

        return redirect()->back()->with('success', __('blog::blog.flash_categories_status_updated'));
    }

    private function createsCircularHierarchy(Category $category, Category $candidateParent): bool
    {
        $visited = [$category->id];
        $current = $candidateParent;

        while ($current !== null) {
            if (in_array($current->id, $visited, true)) {
                return true;
            }

            $visited[] = $current->id;
            $current = $current->parent_id ? Category::find($current->parent_id) : null;
        }

        return false;
    }
}
