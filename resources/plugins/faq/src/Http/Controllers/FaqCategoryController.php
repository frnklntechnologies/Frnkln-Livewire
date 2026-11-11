<?php

namespace Plugins\Faq\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsAfterSave;
use App\Http\Controllers\Controller;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Faq\Forms\FaqCategoryForm;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Tables\FaqCategoriesTable;

class FaqCategoryController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request): View
    {
        Gate::authorize('faq.categories.view');

        return view('faq::faq-categories.index', [
            'table' => (new FaqCategoriesTable($request))->toArray(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('faq.categories.create');

        return view('faq::faq-categories.form');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('faq.categories.create');

        $data = (new FaqCategoryForm)->validate($request);
        $faqCategory = FaqCategory::create($data);

        Hook::action('entity.form.saved', $faqCategory, $request);

        return $this->redirectAfterSave($request, route('faq.categories.index'), route('faq.categories.edit', $faqCategory))
            ->with('success', trans_fb('faq.flash_category_created', 'Categoria criada com sucesso.'));
    }

    public function edit(Request $request, FaqCategory $faqCategory): View
    {
        Gate::authorize('faq.categories.edit');

        $lockResult = app(EditLockManager::class)->acquire(
            'faq_categories',
            $faqCategory->uuid ?: $faqCategory->id,
            $request->user()
        );

        return view('faq::faq-categories.form', [
            'faqCategory' => $faqCategory,
            'model' => $faqCategory,
            'lock' => $lockResult['lock'] ?? null,
        ]);
    }

    public function update(Request $request, FaqCategory $faqCategory): RedirectResponse
    {
        Gate::authorize('faq.categories.edit');

        $data = (new FaqCategoryForm)->validate($request);
        $faqCategory->update($data);

        app(EditLockManager::class)->release(
            'faq_categories',
            $faqCategory->uuid ?: $faqCategory->id,
            $request->user()
        );

        Hook::action('entity.form.saved', $faqCategory, $request);

        return $this->redirectAfterSave($request, route('faq.categories.index'), route('faq.categories.edit', $faqCategory))
            ->with('success', trans_fb('faq.flash_category_updated', 'Categoria atualizada com sucesso.'));
    }

    public function destroy(FaqCategory $faqCategory): RedirectResponse
    {
        Gate::authorize('faq.categories.delete');

        $faqCategory->delete();

        return redirect()->back()->with('success', trans_fb('faq.flash_category_deleted', 'Categoria excluída com sucesso.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('faq.categories.delete');

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', trans_fb('faq.flash_no_categories_selected', 'Nenhuma categoria selecionada.'));
        }

        FaqCategory::byIdentifiers($ids)->get()->each->delete();

        return redirect()->back()->with('success', trans_fb('faq.flash_categories_bulk_deleted', 'Categorias selecionadas excluídas com sucesso.'));
    }
}
