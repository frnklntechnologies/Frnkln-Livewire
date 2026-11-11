<?php

namespace App\Http\Controllers;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Http\Controllers\Concerns\DispatchesCrudNotifications;
use App\Http\Controllers\Concerns\HasPageEditLock;
use App\Http\Controllers\Concerns\HasSharedPageProps;
use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Requests\Pages\StorePageRequest;
use App\Http\Requests\Pages\UpdatePageRequest;
use App\Models\Page;
use App\Tables\PagesTable;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    use DispatchesCrudNotifications, HasPageEditLock, HasSharedPageProps, RedirectsAfterSave;

    /**
     * Display a listing of pages.
     */
    public function index(Request $request): View
    {
        Gate::authorize('pages.view');

        return view('dashboard::pages.pages.index', [
            'table' => (new PagesTable($request))->toArray(),
        ]);
    }

    /**
     * Show the form for creating a new page.
     */
    public function create(): View
    {
        Gate::authorize('pages.create');

        $extraProps = Hook::filter('entity.form.props', [], null, 'page');

        return view('dashboard::pages.pages.create', array_merge($this->sharedPageProps(), $extraProps));
    }

    /**
     * Store a newly created page in storage.
     */
    public function store(StorePageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Auto-generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        try {
            $page = Page::create($validated);
            Hook::action('entity.form.saved', $page, $request);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }

        $pageId = $page->uuid ?: $page->id;
        $this->notifyAdmins(
            user: $request->user(),
            type: 'content.page.created',
            titleKey: 'notifications.events.page_created.title',
            messageKey: 'notifications.events.page_created.message',
            messageParams: ['title' => $page->title, 'user' => $request->user()?->name ?? 'Usuário'],
            icon: 'file-add',
            actionUrl: "pages/{$pageId}/edit",
            entityType: Page::class,
            entityId: $page->id,
            data: ['page_id' => $page->id, 'page_title' => $page->title],
        );

        return $this->redirectAfterSave($request, route('pages.index'), route('pages.edit', $page))
            ->with('success', __('pages.flash_page_created'));
    }

    /**
     * Show the form for editing the specified page.
     */
    public function edit(Request $request, Page $page): View
    {
        Gate::authorize('pages.edit');

        $lockResult = app(EditLockManager::class)->acquire(
            'pages',
            $page->uuid ?: $page->id,
            $request->user()
        );

        $extraProps = Hook::filter('entity.form.props', [], $page, 'page');

        return view('dashboard::pages.pages.edit', array_merge(
            [
                'page' => array_merge($page->only(['title', 'slug', 'content', 'description', 'template', 'status', 'faq_schema']), [
                    'id' => $page->uuid ?: $page->id,
                    'numeric_id' => $page->id,
                    'uuid' => $page->uuid,
                    'is_homepage' => $page->isHomepage(),
                ]),
                'lock' => $lockResult['lock'] ?? null,
            ],
            $this->sharedPageProps(),
            $extraProps
        ));
    }

    /**
     * Update the specified page in storage.
     */
    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $this->ensureNotLocked($page, $request->user());

        $isHomepage = $page->isHomepage();
        $validated = $request->validated();

        // Homepage always has null slug
        if ($isHomepage) {
            $validated['slug'] = null;
        }

        // Interligar editor de conteudo padrao com o Visual Builder:
        // 1. Se o campo "Conteudo" for apagado/limpo, remove o builder_content e desativa o use_builder
        $contentRaw = $validated['content'] ?? '';
        $isContentEmpty = empty(trim(strip_tags((string) $contentRaw)));

        if ($isContentEmpty) {
            $validated['content'] = null;
            $validated['builder_content'] = null;
            $validated['use_builder'] = false;
        } elseif ($page->use_builder && $validated['content'] !== $page->content) {
            // 2. Se o usuario editou o conteudo manualmente pelo editor de texto, desativa o builder para prevalecer o novo conteudo salvo
            $validated['builder_content'] = null;
            $validated['use_builder'] = false;
        }

        try {
            $page->update($validated);
            Hook::action('entity.form.saved', $page, $request);
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }

        $pageId = $page->uuid ?: $page->id;
        $this->notifyAdmins(
            user: $request->user(),
            type: 'content.page.updated',
            titleKey: 'notifications.events.page_updated.title',
            messageKey: 'notifications.events.page_updated.message',
            messageParams: ['title' => $page->title, 'user' => $request->user()?->name ?? 'Usuário'],
            icon: 'file-edit',
            actionUrl: "pages/{$pageId}/edit",
            entityType: Page::class,
            entityId: $page->id,
            data: ['page_id' => $page->id, 'page_title' => $page->title],
        );

        app(EditLockManager::class)->release('pages', $page->uuid ?: $page->id, $request->user());

        return $this->redirectAfterSave($request, route('pages.index'), route('pages.edit', $page))
            ->with('success', __('pages.flash_page_updated'));
    }

    /**
     * Remove the specified page from storage.
     */
    public function destroy(Page $page): RedirectResponse
    {
        Gate::authorize('pages.delete');

        // Prevent homepage deletion
        if ($page->isHomepage()) {
            return back()->with('error', __('pages.flash_homepage_cannot_delete'));
        }

        $pageTitle = $page->title;
        $pageId = $page->id;
        $page->delete();

        $this->notifyAdmins(
            user: request()->user(),
            type: 'content.page.deleted',
            titleKey: 'notifications.events.page_deleted.title',
            messageKey: 'notifications.events.page_deleted.message',
            messageParams: ['title' => $pageTitle, 'user' => request()->user()?->name ?? 'Usuário'],
            icon: 'IconTrash',
            level: 'warning',
            actionUrl: 'pages',
            entityType: Page::class,
            entityId: $pageId,
            data: ['page_id' => $pageId, 'page_title' => $pageTitle],
        );

        return back()->with('success', __('pages.flash_page_deleted'));
    }

    /**
     * Bulk update pages.
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        Gate::authorize('pages.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
            'field' => 'required|in:title,template,status',
            'value' => [
                'required',
                'string',
                Rule::when($request->field === 'status', [Rule::enum(PageStatus::class)]),
                Rule::when($request->field === 'template', [Rule::enum(PageTemplate::class)]),
                Rule::when($request->field === 'title', ['max:255']),
            ],
        ]);

        $ids = $validated['ids'];
        $count = Page::byIdentifiers($ids)->update([$validated['field'] => $validated['value']]);

        $this->notifyAdmins(
            user: $request->user(),
            type: 'content.page.bulk_updated',
            titleKey: 'notifications.events.page_bulk_updated.title',
            messageKey: 'notifications.events.page_bulk_updated.message',
            messageParams: ['count' => $count, 'user' => $request->user()?->name ?? 'Usuário'],
            icon: 'file-sync',
            actionUrl: 'pages',
            entityType: Page::class,
            data: ['count' => $count, 'field' => $validated['field'], 'value' => $validated['value']],
        );

        return back()->with('success', __('pages.flash_pages_bulk_updated', ['count' => $count]));
    }

    /**
     * Bulk delete pages.
     */
    public function bulkDelete(Request $request): RedirectResponse
    {
        Gate::authorize('pages.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        $ids = $validated['ids'];
        $pages = Page::byIdentifiers($ids)->get();

        $deletable = $pages->filter(fn ($p) => ! $p->isHomepage());

        if ($deletable->isEmpty()) {
            return back()->with('error', __('pages.flash_homepage_cannot_delete'));
        }

        $count = $deletable->count();
        Page::whereIn('id', $deletable->pluck('id'))->delete();

        $this->notifyAdmins(
            user: $request->user(),
            type: 'content.page.bulk_deleted',
            titleKey: 'notifications.events.page_bulk_deleted.title',
            messageKey: 'notifications.events.page_bulk_deleted.message',
            messageParams: ['count' => $count, 'user' => $request->user()?->name ?? 'Usuário'],
            icon: 'IconTrash',
            level: 'warning',
            actionUrl: 'pages',
            entityType: Page::class,
            data: ['count' => $count],
        );

        return back()->with('success', __('pages.flash_pages_bulk_deleted', ['count' => $count]));
    }
}
