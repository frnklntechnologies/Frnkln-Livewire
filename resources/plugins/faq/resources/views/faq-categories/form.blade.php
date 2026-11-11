@props([
    'model' => null,
    'faqCategory' => null,
    'lock' => null,
])

@php
    $item = $model ?? $faqCategory ?? [];
    $isEdit = !empty($model) || !empty($faqCategory) || !empty($item['id'] ?? null);
    $id = is_array($item) ? ($item['id'] ?? '') : ($item->id ?? '');
    $uuid = is_array($item) ? ($item['uuid'] ?? $id) : ($item->uuid ?? $id);
    $name = is_array($item) ? ($item['name'] ?? '') : ($item->name ?? '');
    $slug = is_array($item) ? ($item['slug'] ?? '') : ($item->slug ?? '');
    $description = is_array($item) ? ($item['description'] ?? '') : ($item->description ?? '');
    $status = is_array($item) ? ($item['status'] ?? 'published') : ($item->status ?? 'published');
    $order = is_array($item) ? ($item['order'] ?? 0) : ($item->order ?? 0);

    $formAction = $isEdit ? route('faq.categories.update', $uuid ?: $id) : route('faq.categories.store');
@endphp

<x-layouts.app
    :title="$isEdit ? trim(($name ?: '') . ' - ' . trans_fb('faq.title', 'FAQ')) : trans_fb('faq.categories.create', 'Nova Categoria')"
    :breadcrumbs="[
        ['title' => trans_fb('faq.title', 'FAQ'), 'href' => '#'],
        ['title' => trans_fb('faq.categories.title', 'Categorias'), 'href' => route('faq.categories.index')],
        ['title' => $isEdit ? ($name ?: trans_fb('faq.categories.edit', 'Editar Categoria')) : trans_fb('faq.categories.create', 'Nova Categoria'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto" x-data="{ isSubmitting: false }">
        @if($isEdit)
            <x-edit-lock-banner :type="'faq_categories'" :id="$uuid ?: $id" :lock="$lock" />
        @endif

        <x-page-header
            :title="$isEdit ? ($name ?: trans_fb('faq.categories.edit', 'Editar Categoria')) : trans_fb('faq.categories.create', 'Nova Categoria')"
            :description="$isEdit ? trans_fb('faq.categories.edit_description', 'Atualize as informações e ordem da categoria de perguntas frequentes.') : trans_fb('faq.categories.create_description', 'Cadastre uma nova categoria para agrupar suas perguntas e respostas.')"
            :back-href="route('faq.categories.index')" />

        <form method="POST" action="{{ $formAction }}" @submit="isSubmitting = true" class="grid gap-6 lg:grid-cols-4">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            {{-- Coluna Principal (Esquerda - 3 colunas) --}}
            <div class="lg:col-span-3 space-y-6">
                <x-ui.card>
                    <x-ui.card-content class="space-y-4 pt-6">
                        {{-- 1. Nome da Categoria --}}
                        <div class="space-y-2">
                            <label for="name" class="text-sm font-medium">
                                {{ trans_fb('faq.categories.fields.name', 'Nome da Categoria') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="name"
                                name="name"
                                :value="old('name', $name)"
                                placeholder="{{ trans_fb('faq.categories.placeholders.name', 'ex: Pagamentos e Faturamento') }}"
                                required />
                            @error('name')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 2. Link Permanente (Slug) --}}
                        <div class="space-y-2">
                            <label for="slug" class="text-sm font-medium">
                                {{ trans_fb('faq.categories.fields.slug', 'Link Permanente') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.slug-input
                                id="slug"
                                name="slug"
                                source="name"
                                :value="old('slug', $slug)"
                                prefix="{{ url('/faq') }}/"
                                placeholder="slug-da-categoria" />
                            @error('slug')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 3. Descrição --}}
                        <div class="space-y-2">
                            <label for="description" class="text-sm font-medium">
                                {{ trans_fb('faq.categories.fields.description', 'Descrição') }}
                            </label>
                            <x-ui.textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="{{ trans_fb('faq.categories.placeholders.description', 'Breve resumo dos tópicos abordados nesta categoria...') }}"
                            >{{ old('description', $description) }}</x-ui.textarea>
                            @error('description')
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
                                    {{ trans_fb('faq.categories.fields.order', 'Ordem de Exibição') }}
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
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'faq_category', 'model' => $model ?? $faqCategory]) !!}
            </div>

            {{-- Coluna Lateral (Direita - 1 coluna): Card Publicação com Botões Salvar e Cancelar --}}
            <div class="lg:col-span-1 space-y-6">
                <x-publish-card
                    :title="trans_fb('common.publishing', 'Publicação')"
                    :submit-label="trans_fb('common.save', 'Salvar')"
                    :cancel-href="route('faq.categories.index')"
                    :cancel-label="trans_fb('common.cancel', 'Cancelar')" />

                {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'faq_category', 'model' => $model ?? $faqCategory]) !!}
            </div>
        </form>
    </div>
</x-layouts.app>
