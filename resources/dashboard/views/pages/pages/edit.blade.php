@props([
    'page',
    'lock' => null,
    'hasMediaManager' => false,
    'plugins' => [],
    'forms' => [],
    'sliders' => [],
    'categories' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $pageId = is_array($page) ? ($page['id'] ?? 0) : ($page->id ?? 0);
    $pageKey = is_array($page) ? ($page['uuid'] ?? $pageId) : ($page->uuid ?? $pageId);
    $pageTitle = is_array($page) ? ($page['title'] ?? '') : ($page->title ?? '');
    $pageSlug = is_array($page) ? ($page['slug'] ?? '') : ($page->slug ?? '');
    $pageDesc = is_array($page) ? ($page['description'] ?? '') : ($page->description ?? '');
    $pageContent = is_array($page) ? ($page['content'] ?? '') : ($page->content ?? '');
    $pageStatus = is_array($page) ? ($page['status'] ?? 'published') : ($page->status ?? 'published');
    $pageTemplate = is_array($page) ? ($page['template'] ?? 'default') : ($page->template ?? 'default');
    $pageFaqs = is_array($page) ? ($page['faq_schema'] ?? []) : ($page->faq_schema ?? []);
    if (!is_array($pageFaqs)) {
        $pageFaqs = [];
    }
    $isHomepage = empty($pageSlug) || ($page['is_homepage'] ?? false);
    $isVisualBuilderEnabled = config('frnkln.enable_visual_builder', true);
    $lockData = is_object($lock) ? (array) $lock : ($lock ?: []);
    $currentUserId = auth()->id();
    $isLockedByOther = !empty($lockData) && isset($lockData['user_id']) && (string)$lockData['user_id'] !== (string)$currentUserId;
@endphp

<x-layouts.app
    :title="trim(($pageTitle ?: '') . ' - ' . (__('pages.title')))"
    :breadcrumbs="[
        ['title' => __('pages.title'), 'href' => route('pages.index')],
        ['title' => $pageTitle ?: __('pages.edit'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            isSubmitting: false,
            isLockedByOther: @js($isLockedByOther),
            activeTab: (new URLSearchParams(window.location.search).get('tab') || 'content'),
            isMediaPickerOpen: false,
            faqs: @js(old('faq_schema', $pageFaqs)),
            addFaq() {
                this.faqs.push({ question: '', answer: '' });
            },
            removeFaq(idx) {
                this.faqs.splice(idx, 1);
            },
            switchTab(tab) {
                this.activeTab = tab;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            }
        }"
        @lock-status-changed.window="isLockedByOther = $event.detail.isLockedByOther"
    >

        {{-- Header Title & Visual Builder Button --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <x-heading
                variant="small"
                :title="$pageTitle"
                :description="__('pages.description')" />

            @if($isVisualBuilderEnabled)
                <x-ui.button variant="outline" size="default" class="hover:text-[#D92D20]"
                    href="/{{ $adminDir }}/pages/{{ $pageId }}/builder">
                    <x-builder-logo class="mr-2 h-4 w-auto" />
                    <span>{{ __('pages.actions.open_visual_builder') }}</span>
                </x-ui.button>
            @endif
        </div>

        <form method="POST" action="{{ route('pages.update', $pageKey) }}" @submit="if (isLockedByOther) { $event.preventDefault(); return false; } isSubmitting = true" class="flex flex-col gap-6" noValidate>
            @csrf
            @method('PUT')

            {{-- Concurrency Lock Banner --}}
            <x-edit-lock-banner :type="'pages'" :id="$pageKey" :lock="$lock" />

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Left Column - Main Content --}}
                <div class="lg:col-span-3 space-y-6">
                    {{-- Tabs: Content vs Revisions --}}
                    <div class="w-full">
                        <div class="inline-flex h-9 items-center justify-center rounded-lg bg-muted p-1 text-muted-foreground mb-4">
                            <button
                                type="button"
                                @click="switchTab('content')"
                                :class="activeTab === 'content' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs font-medium ring-offset-background transition-all cursor-pointer"
                            >
                                {{ __('common.content') }}
                            </button>
                            <button
                                type="button"
                                @click="switchTab('revisions')"
                                :class="activeTab === 'revisions' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs font-medium ring-offset-background transition-all cursor-pointer"
                            >
                                {{ __('revisions.title') }}
                            </button>
                        </div>

                        {{-- Tab: Content --}}
                        <div x-show="activeTab === 'content'" class="space-y-6">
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
                                            :value="old('title', $pageTitle)"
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
                                            <div class="text-muted-foreground hover:text-foreground cursor-help" data-tooltip="{{ $isHomepage ? __('pages.messages.homepage_slug_help') : __('pages.messages.slug_help') }}">
                                                <x-hugeicons-information-circle class="h-4 w-4" />
                                            </div>
                                        </div>
                                        <x-ui.slug-input
                                            id="slug"
                                            name="slug"
                                            source="title"
                                            :value="old('slug', $pageSlug)"
                                            prefix="{{ url('/') }}/"
                                            :disabled="$isHomepage"
                                            placeholder="{{ $isHomepage ? '' : (__('pages.placeholders.slug')) }}" />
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
                                            rows="3"
                                            placeholder="{{ __('pages.placeholders.description') }}"
                                        >{{ old('description', $pageDesc) }}</x-ui.textarea>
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
                                                :value="old('content', $pageContent)"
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
                        </div>

                        {{-- Tab: Revisions --}}
                        <div x-show="activeTab === 'revisions'" x-cloak class="space-y-6">
                            <x-revisions-panel :entity-type="'page'" :entity-id="$pageKey" />
                        </div>
                    </div>

                    {{-- Blueprints slot: entity.form.main.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'page', 'model' => $page, 'template' => $pageTemplate]) !!}
                </div>

                {{-- Right Column - Sidebar --}}
                <div class="lg:col-span-1 space-y-6">
                    <x-publish-card
                        :title="__('pages.fields.publishing')"
                        :submit-label="__('pages.actions.update')"
                        :disabled="$isLockedByOther"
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
                                :value="old('status', $pageStatus)"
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
                                :value="old('template', $pageTemplate)"
                                :searchable="false"
                                class="w-full"
                            />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints slot: entity.form.sidebar.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'page', 'model' => $page, 'template' => $pageTemplate]) !!}
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>