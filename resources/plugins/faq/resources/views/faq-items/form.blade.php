@props([
    'model' => null,
    'faqItem' => null,
    'categories' => [],
    'lock' => null,
])

@php
    $item = $model ?? $faqItem ?? [];
    $isEdit = !empty($model) || !empty($faqItem) || !empty($item['id'] ?? null);
    $id = is_array($item) ? ($item['id'] ?? '') : ($item->id ?? '');
    $uuid = is_array($item) ? ($item['uuid'] ?? $id) : ($item->uuid ?? $id);
    $question = is_array($item) ? ($item['question'] ?? '') : ($item->question ?? '');
    $answer = is_array($item) ? ($item['answer'] ?? '') : ($item->answer ?? '');
    $categoryId = is_array($item) ? ($item['category_id'] ?? '') : ($item->category_id ?? '');
    $status = is_array($item) ? ($item['status'] ?? 'published') : ($item->status ?? 'published');
    $order = is_array($item) ? ($item['order'] ?? 0) : ($item->order ?? 0);

    $formAction = $isEdit ? route('faq.items.update', $uuid ?: $id) : route('faq.items.store');

    if (empty($categories)) {
        $categories = \Plugins\Faq\Models\FaqCategory::query()->orderBy('order')->get();
    }

    $catOptions = collect([['value' => '', 'label' => trans_fb('faq.items.general_category', 'Sem Categoria (Geral)')]])
        ->concat(collect($categories)->map(fn($c) => [
            'value' => (string) (is_array($c) ? ($c['id'] ?? '') : ($c->id ?? '')),
            'label' => is_array($c) ? ($c['name'] ?? '') : ($c->name ?? ''),
        ]))->values()->all();
@endphp

<x-layouts.app
    :title="$isEdit ? trim(($question ?: '') . ' - ' . trans_fb('faq.title', 'FAQ')) : trans_fb('faq.items.create', 'Nova Pergunta')"
    :breadcrumbs="[
        ['title' => trans_fb('faq.title', 'FAQ'), 'href' => '#'],
        ['title' => trans_fb('faq.items.title', 'Perguntas'), 'href' => route('faq.items.index')],
        ['title' => $isEdit ? ($question ?: trans_fb('faq.items.edit', 'Editar Pergunta')) : trans_fb('faq.items.create', 'Nova Pergunta'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto" x-data="{ isSubmitting: false }">
        @if($isEdit)
            <x-edit-lock-banner :type="'faq_items'" :id="$uuid ?: $id" :lock="$lock" />
        @endif

        <x-page-header
            :title="$isEdit ? ($question ?: trans_fb('faq.items.edit', 'Editar Pergunta')) : trans_fb('faq.items.create', 'Nova Pergunta')"
            :description="$isEdit ? trans_fb('faq.items.edit_description', 'Atualize o texto, resposta e categoria da pergunta frequente.') : trans_fb('faq.items.create_description', 'Cadastre uma nova dúvida comum e sua resposta explicativa.')"
            :back-href="route('faq.items.index')" />

        <form method="POST" action="{{ $formAction }}" @submit="isSubmitting = true" class="grid gap-6 lg:grid-cols-4">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            {{-- Coluna Principal (Esquerda - 3 colunas) --}}
            <div class="lg:col-span-3 space-y-6">
                <x-ui.card>
                    <x-ui.card-content class="space-y-4 pt-6">
                        {{-- 1. Pergunta --}}
                        <div class="space-y-2">
                            <label for="question" class="text-sm font-medium">
                                {{ trans_fb('faq.items.fields.question', 'Pergunta') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="question"
                                name="question"
                                :value="old('question', $question)"
                                placeholder="{{ trans_fb('faq.items.placeholders.question', 'ex: Como acompanhar o envio do meu pedido?') }}"
                                required />
                            @error('question')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 2. Categoria --}}
                        <div class="space-y-2">
                            <label for="category_id" class="text-sm font-medium">
                                {{ trans_fb('faq.items.fields.category', 'Categoria') }}
                            </label>
                            <x-ui.combobox
                                id="category_id"
                                name="category_id"
                                :options="$catOptions"
                                :value="old('category_id', (string) $categoryId)"
                                placeholder="{{ trans_fb('faq.items.general_category', 'Sem Categoria (Geral)') }}"
                                class="w-full"
                            />
                            @error('category_id')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 3. Resposta Completa --}}
                        <div class="space-y-2">
                            <label for="answer" class="text-sm font-medium">
                                {{ trans_fb('faq.items.fields.answer', 'Resposta Completa') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.textarea
                                id="answer"
                                name="answer"
                                rows="6"
                                placeholder="{{ trans_fb('faq.items.placeholders.answer', 'Digite a resposta com todos os detalhes e orientações ao cliente...') }}"
                                required
                            >{{ old('answer', $answer) }}</x-ui.textarea>
                            @error('answer')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 4. Status e Ordem de Exibição (2 colunas) --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label for="status" class="text-sm font-medium">
                                    {{ trans_fb('common.status', 'Status') }} <span class="text-destructive">*</span>
                                </label>
                                <x-ui.combobox
                                    id="status"
                                    name="status"
                                    :options="[
                                        ['value' => 'published', 'label' => trans_fb('common.published', 'Publicado')],
                                        ['value' => 'draft', 'label' => trans_fb('common.draft', 'Rascunho')],
                                        ['value' => 'archived', 'label' => trans_fb('common.archived', 'Arquivado')],
                                    ]"
                                    :value="old('status', $status)"
                                    :searchable="false"
                                    class="w-full"
                                />
                                @error('status')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="order" class="text-sm font-medium">
                                    {{ trans_fb('faq.items.fields.order', 'Ordem de Exibição') }}
                                </label>
                                <x-ui.input
                                    id="order"
                                    name="order"
                                    type="number"
                                    :value="old('order', $order)"
                                    min="0" />
                                @error('order')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Blueprints Custom Fields Slot (Main Form Bottom) --}}
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'faq_item', 'model' => $model ?? $faqItem]) !!}
            </div>

            {{-- Coluna Lateral (Direita - 1 coluna): Card Publicação com Botões Salvar e Cancelar --}}
            <div class="lg:col-span-1 space-y-6">
                <x-publish-card
                    :title="trans_fb('common.publishing', 'Publicação')"
                    :submit-label="trans_fb('common.save', 'Salvar')"
                    :cancel-href="route('faq.items.index')"
                    :cancel-label="trans_fb('common.cancel', 'Cancelar')" />

                {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'faq_item', 'model' => $model ?? $faqItem]) !!}
            </div>
        </form>
    </div>
</x-layouts.app>
