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
use Plugins\Faq\Forms\FaqItemForm;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;
use Plugins\Faq\Tables\FaqItemsTable;

class FaqItemController extends Controller
{
    use RedirectsAfterSave;

    public function index(Request $request): View
    {
        Gate::authorize('faq.items.view');

        return view('faq::faq-items.index', [
            'table' => (new FaqItemsTable($request))->toArray(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('faq.items.create');

        return view('faq::faq-items.form', [
            'categories' => FaqCategory::orderBy('order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('faq.items.create');

        $data = (new FaqItemForm)->validate($request);
        $faqItem = FaqItem::create($data);

        Hook::action('entity.form.saved', $faqItem, $request);

        return $this->redirectAfterSave($request, route('faq.items.index'), route('faq.items.edit', $faqItem))
            ->with('success', trans_fb('faq.flash_item_created', 'Pergunta criada com sucesso.'));
    }

    public function edit(Request $request, FaqItem $faqItem): View
    {
        Gate::authorize('faq.items.edit');

        $lockResult = app(EditLockManager::class)->acquire(
            'faq_items',
            $faqItem->uuid ?: $faqItem->id,
            $request->user()
        );

        return view('faq::faq-items.form', [
            'faqItem' => $faqItem,
            'model' => $faqItem,
            'categories' => FaqCategory::orderBy('order')->get(),
            'lock' => $lockResult['lock'] ?? null,
        ]);
    }

    public function update(Request $request, FaqItem $faqItem): RedirectResponse
    {
        Gate::authorize('faq.items.edit');

        $data = (new FaqItemForm)->validate($request);
        $faqItem->update($data);

        app(EditLockManager::class)->release(
            'faq_items',
            $faqItem->uuid ?: $faqItem->id,
            $request->user()
        );

        Hook::action('entity.form.saved', $faqItem, $request);

        return $this->redirectAfterSave($request, route('faq.items.index'), route('faq.items.edit', $faqItem))
            ->with('success', trans_fb('faq.flash_item_updated', 'Pergunta atualizada com sucesso.'));
    }

    public function destroy(FaqItem $faqItem): RedirectResponse
    {
        Gate::authorize('faq.items.delete');

        $faqItem->delete();

        return redirect()->back()->with('success', trans_fb('faq.flash_item_deleted', 'Pergunta excluída com sucesso.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('faq.items.delete');

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', trans_fb('faq.flash_no_items_selected', 'Nenhuma pergunta selecionada.'));
        }

        FaqItem::byIdentifiers($ids)->get()->each->delete();

        return redirect()->back()->with('success', trans_fb('faq.flash_items_bulk_deleted', 'Perguntas selecionadas excluídas com sucesso.'));
    }
}
