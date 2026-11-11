@props([
    'hasMediaManager' => false,
    'plugins' => [],
    'forms' => [],
    'sliders' => [],
    'categories' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('pages.create')"
    :breadcrumbs="[
        ['title' => __('pages.title'), 'href' => route('pages.index')],
        ['title' => __('pages.create'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            isSubmitting: false,
            faqs: @js(old('faq_schema', [])),
            addFaq() {
                this.faqs.push({ question: '', answer: '' });
            },
            removeFaq(idx) {
                this.faqs.splice(idx, 1);
            }
        }"
    >
        <form method="POST" action="{{ route('pages.store') }}" @submit="isSubmitting = true" class="flex flex-col gap-6" noValidate>
            @csrf

            <x-heading
                variant="small"
                :title="__('pages.create')"
                :description="__('pages.description')" />

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Left Column - Main Content --}}
                <div class="lg:col-span-3 space-y-6">
                    <x-ui.card>
                        <x-ui.card-content class="space-y-4 pt-6">
                            {{-- Title --}}
                            <div class="grid gap-2">
                                <label for="title" class="text-sm font-medium">
                                    {{ __('pages.fields.title') }} <span class="text-destructive">*</span>
                                </label>
                                <x-ui.input
                                    id="title"
                                    name="title"
                                    :value="old('title')"
                                    placeholder="{{ __('pages.placeholders.title') }}"
                                    required />
                                @error('title')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Slug --}}
                            <div class="grid gap-2">
                                <div class="flex items-center justify-between">
                                    <label for="slug" class="text-sm font-medium">
                                        {{ __('pages.fields.slug') }} <span class="text-destructive">*</span>
                                    </label>
                                    <div class="text-muted-foreground hover:text-foreground cursor-help" data-tooltip="{{ __('pages.messages.slug_help') }}">
                                        <x-hugeicons-information-circle class="h-4 w-4" />
                                    </div>
                                </div>
                                <x-ui.slug-input
                                    id="slug"
                                    name="slug"
                                    source="title"
                                    :value="old('slug')"
                                    prefix="{{ url('/') }}/"
                                    placeholder="{{ __('pages.placeholders.slug') }}" />
                                @error('slug')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Description --}}
                            <div class="grid gap-2">
                                <label for="description" class="text-sm font-medium">
                                    {{ __('pages.fields.description') }}
                                </label>
                                <x-ui.textarea
                                    id="description"
                                    name="description"
                                    placeholder="{{ __('pages.placeholders.description') }}"
                                    rows="3"
                                >{{ old('description') }}</x-ui.textarea>
                                @error('description')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Content Editor --}}
                            <div class="grid gap-2">
                                <div class="flex items-center justify-between">
                                    <label for="content" class="text-sm font-medium">
                                        {{ __('pages.fields.content') }}
                                    </label>
                                </div>

                                <div>
                                    <x-ui.rich-text-editor
                                        name="content"
                                        :value="old('content', '')"
                                        placeholder="{{ __('pages.placeholders.content') }}"
                                    />
                                </div>
                                @error('content')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- FAQ Schema Card --}}
                    <x-ui.card>
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <x-ui.card-title class="text-base font-semibold">{{ __('pages.faq.title') }}</x-ui.card-title>
                            <x-ui.button type="button" variant="ghost" size="sm" @click="addFaq()">
                                <x-hugeicons-plus-sign class="h-4 w-4 mr-1.5" />
                                <span>{{ __('pages.faq.add') }}</span>
                            </x-ui.button>
                        </x-ui.card-header>

                        <x-ui.card-content class="space-y-4">
                            <x-ui.alert variant="info">
                                <x-hugeicons-information-circle class="h-4 w-4" />
                                <x-ui.alert-description>
                                    {{ __('pages.faq.help') }}
                                </x-ui.alert-description>
                            </x-ui.alert>

                            <template x-if="faqs.length === 0">
                                <div class="text-center py-8 text-muted-foreground border-2 border-dashed rounded-lg text-sm">
                                    {{ __('pages.faq.empty') }}
                                </div>
                            </template>

                            <template x-for="(faq, index) in faqs" :key="index">
                                <div class="grid gap-2 border border-border/80 p-4 rounded-xl relative bg-card/60">
                                    <button
                                        type="button"
                                        class="absolute top-2 right-2 text-muted-foreground hover:text-destructive p-1 rounded-md"
                                        @click="removeFaq(index)"
                                    >
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </button>
                                    <label class="text-xs font-medium">{{ __('pages.faq.question') }}</label>
                                    <x-ui.input
                                        x-bind:name="'faq_schema[' + index + '][question]'"
                                        x-model="faq.question" />
                                    <label class="text-xs font-medium mt-1">{{ __('pages.faq.answer') }}</label>
                                    <x-ui.textarea
                                        x-bind:name="'faq_schema[' + index + '][answer]'"
                                        x-model="faq.answer"
                                        rows="2"
                                    ></x-ui.textarea>
                                </div>
                            </template>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints slot: entity.form.main.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'page', 'template' => old('template', 'default')]) !!}
                </div>

                {{-- Right Column - Sidebar --}}
                <div class="lg:col-span-1 space-y-6">
                    <x-publish-card
                        :title="__('pages.fields.publishing')"
                        :submit-label="__('pages.actions.create')"
                        :cancel-href="route('pages.index')"
                        :cancel-label="__('common.cancel')" />

                    {{-- Status Card --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('pages.fields.status') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.combobox
                                name="status"
                                :options="[
                                    ['value' => 'draft', 'label' => __('pages.statuses.draft')],
                                    ['value' => 'published', 'label' => __('pages.statuses.published')],
                                ]"
                                :value="old('status', 'draft')"
                                :searchable="false"
                                class="w-full"
                            />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Template Card --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('pages.fields.template') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.combobox
                                name="template"
                                :options="[
                                    ['value' => 'default', 'label' => __('pages.templates.default')],
                                    ['value' => 'full_width', 'label' => __('pages.templates.full_width')],
                                    ['value' => 'without_layout', 'label' => __('pages.templates.without_layout')],
                                ]"
                                :value="old('template', 'default')"
                                :searchable="false"
                                class="w-full"
                            />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints slot: entity.form.sidebar.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'page', 'template' => old('template', 'default')]) !!}
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>