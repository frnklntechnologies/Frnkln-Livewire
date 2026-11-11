<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DispatchesCrudNotifications;
use App\Http\Controllers\Concerns\HasPageEditLock;
use App\Http\Controllers\Concerns\HasSharedPageProps;
use App\Http\Requests\Platform\UpdatePageBuilderRequest;
use App\Models\Page;
use App\Models\Setting;
use App\Services\PageRendererService;
use App\Services\ThemeContextService;
use App\Services\UiBlocksRegistry;
use Frnkln\Support\Locks\EditLockManager;
use Frnkln\Themes\ThemeManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PageBuilderController extends Controller
{
    use DispatchesCrudNotifications, HasPageEditLock, HasSharedPageProps;

    public function __construct(
        protected PageRendererService $pageRendererService,
        protected ThemeContextService $themeContextService,
    ) {}

    /**
     * Display the visual real-time page builder interface.
     */
    public function edit(Request $request, Page $page): View|RedirectResponse
    {
        Gate::authorize('pages.edit');

        if (! filter_var(Setting::getValue('general.enable_visual_builder', true), FILTER_VALIDATE_BOOLEAN)) {
            return redirect()->route('pages.edit', $page->uuid ?: $page->id)
                ->with('error', __('pages.flash_visual_builder_disabled'));
        }

        $lockResult = app(EditLockManager::class)->acquire(
            'pages',
            $page->uuid ?: $page->id,
            $request->user()
        );

        $pluginData = $this->sharedPageProps();

        // Default empty structure if page doesn't have builder_content yet
        $builderContent = $page->builder_content;
        if (! is_array($builderContent) || ! isset($builderContent['sections'])) {
            $builderContent = [
                'version' => '1.0',
                'settings' => [
                    'custom_css' => '',
                    'page_background' => '#ffffff',
                ],
                'sections' => [],
            ];
        }

        $themeManager = app(ThemeManager::class);
        $activeTheme = $themeManager->active() ?: 'default';
        $activeManifest = $themeManager->activeManifest();
        $themeMode = $activeManifest['manifest']['mode'] ?? 'light';

        $data = array_merge([
            'page' => [
                'id' => $page->uuid ?: $page->id,
                'numeric_id' => $page->id,
                'uuid' => $page->uuid,
                'title' => $page->title,
                'slug' => $page->slug,
                'is_homepage' => $page->isHomepage(),
                'template' => $page->template,
                'status' => $page->status,
                'builder_content' => $builderContent,
                'use_builder' => (bool) $page->use_builder,
                'content' => $page->content,
                'description' => $page->description,
                'public_url' => $page->isHomepage() ? url('/') : url('/'.ltrim($page->slug, '/')),
            ],
            'registeredBlocks' => app(UiBlocksRegistry::class)->getBlocks(),
            'lock' => $lockResult['lock'] ?? null,
            'activeTheme' => $activeTheme,
            'installedThemes' => collect($themeManager->all())
                ->map(fn (array $theme, string $id): string => (string) ($theme['manifest']['name'] ?? $id))
                ->all(),
            'themeMode' => $themeMode,
            'themeManifest' => $activeManifest['manifest'] ?? null,
            'theme' => $this->themeContextService->getThemeSettings(),
            'menuItems' => $this->themeContextService->getMainMenuItems(),
            'footerMenuItems' => $this->themeContextService->getFooterMenuItems(),
            'breakingNews' => $this->themeContextService->getBreakingNews(),
        ], $pluginData);

        return view('dashboard::pages.builder.index', $data);
    }

    /**
     * Render one view-backed (theme/plugin) block inside the active theme layout, for the canvas preview iframe.
     */
    public function previewBlock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9\-]+\/[a-z0-9\-]+$/'],
            'props' => ['present', 'array'],
        ]);

        $registry = app(UiBlocksRegistry::class);
        $blockHtml = $registry->renderViewBlock($validated['type'], $validated['props']);

        abort_if($blockHtml === null, 404);

        $html = view('dashboard::pages.builder.block-preview', [
            'blockHtml' => $blockHtml,
            'theme' => $this->themeContextService->getThemeSettingsMap(),
        ])->render();

        return response()->json(['html' => $html]);
    }

    /**
     * Save the builder content and compile to semantic HTML.
     */
    public function update(UpdatePageBuilderRequest $request, Page $page): RedirectResponse|JsonResponse
    {
        $this->ensureNotLocked($page, $request->user());

        $validated = $request->validated();

        $sections = $validated['builder_content']['sections'] ?? [];
        $isBuilderEmpty = empty($sections);

        if ($isBuilderEmpty) {
            $updateData = [
                'builder_content' => null,
                'use_builder' => false,
                'content' => null,
            ];
        } else {
            $compiledHtml = $this->pageRendererService->compileToHtml($validated['builder_content']);
            $updateData = [
                'builder_content' => $validated['builder_content'],
                'use_builder' => true,
                'content' => $compiledHtml,
            ];
        }

        if (! empty($validated['title'])) {
            $updateData['title'] = $validated['title'];
        }
        if (! empty($validated['status'])) {
            $updateData['status'] = $validated['status'];
        }
        if (! empty($validated['template'])) {
            $updateData['template'] = $validated['template'];
        }

        $page->update($updateData);

        $pageId = $page->uuid ?: $page->id;
        $this->notifyAdmins(
            user: $request->user(),
            type: 'content.page.updated',
            titleKey: 'notifications.events.page_updated.title',
            messageKey: 'notifications.events.page_updated.message',
            messageParams: ['title' => $page->title, 'user' => $request->user()?->name ?? 'Usuário'],
            icon: 'file-edit',
            actionUrl: "pages/{$pageId}/builder",
            entityType: Page::class,
            entityId: $page->id,
            data: ['page_id' => $page->id, 'page_title' => $page->title],
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('pages.flash_page_updated'),
                'page' => $page->fresh(['revisions']),
            ]);
        }

        return back()->with('success', __('pages.flash_page_updated'));
    }
}
