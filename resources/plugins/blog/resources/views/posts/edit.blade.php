@props([
    'post',
    'categories' => [],
    'availableTags' => [],
    'hasMediaManager' => false,
    'lock' => null,
])

@php
    $postId = is_array($post) ? ($post['id'] ?? 0) : ($post->id ?? 0);
    $postKey = is_array($post) ? ($post['uuid'] ?? $postId) : ($post->uuid ?? $postId);
    $postTitle = is_array($post) ? ($post['title'] ?? '') : ($post->title ?? '');
    $postSlug = is_array($post) ? ($post['slug'] ?? '') : ($post->slug ?? '');
    $postDesc = is_array($post) ? ($post['description'] ?? '') : ($post->description ?? '');
    $postContent = is_array($post) ? ($post['content'] ?? '') : ($post->content ?? '');
    $postStatus = is_array($post) ? ($post['status'] ?? 'published') : ($post->status ?? 'published');
    $postSchedule = is_array($post) ? ($post['schedule_post'] ?? '') : ($post->schedule_post ?? '');
    $postImage = is_array($post) ? ($post['image'] ?? '') : ($post->image ?? '');
    $postSeoTitle = is_array($post) ? ($post['seo_title'] ?? '') : ($post->seo_title ?? '');
    $postSeoDesc = is_array($post) ? ($post['seo_description'] ?? '') : ($post->seo_description ?? '');
    $postSeoImage = is_array($post) ? ($post['seo_image'] ?? '') : ($post->seo_image ?? '');
    $postSeoIndex = is_array($post) ? ($post['seo_index'] ?? 'index') : ($post->seo_index ?? 'index');

    // Existing categories IDs
    $rawCats = is_array($post) ? ($post['categories'] ?? []) : ($post->categories ?? []);
    $selectedCatIds = [];
    foreach ($rawCats as $c) {
        $selectedCatIds[] = is_array($c) ? $c['id'] : (is_object($c) ? $c->id : $c);
    }

    // Existing tags
    $rawTags = is_array($post) ? ($post['tags'] ?? []) : ($post->tags ?? []);
    $selectedTags = [];
    foreach ($rawTags as $t) {
        $selectedTags[] = is_array($t) ? $t['name'] : (is_object($t) ? $t->name : $t);
    }

    // FAQs
    $rawFaqs = is_array($post) ? ($post['faqs'] ?? []) : ($post->faqs ?? []);
    if (!is_array($rawFaqs)) {
        $rawFaqs = [];
    }
    $lockData = is_object($lock) ? (array) $lock : ($lock ?: []);
    $currentUserId = auth()->id();
    $isLockedByOther = !empty($lockData) && isset($lockData['user_id']) && (string)$lockData['user_id'] !== (string)$currentUserId;
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('blog.title'), 'href' => '#'],
        ['title' => __('blog.posts.title'), 'href' => route('blog.posts.index')],
        ['title' => $postTitle ?: __('blog.posts.edit'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            isLockedByOther: @js($isLockedByOther),
            activeTab: (new URLSearchParams(window.location.search).get('tab') || 'content'),
            status: '{{ old('status', $postStatus) }}',
            faqs: @js(old('faqs', $rawFaqs)),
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
        {{-- Concurrency Lock Banner --}}
        <x-edit-lock-banner :type="'blog.posts'" :id="$postKey" :lock="$lock" />

        <x-page-header
            :title="$postTitle"
            :description="__('blog.posts.description')"
            :back-href="route('blog.posts.index')" />

        <form method="POST" action="{{ route('blog.posts.update', $postKey) }}" @submit="if (isLockedByOther) { $event.preventDefault(); return false; }" class="space-y-6" noValidate>
            @csrf
            @method('PUT')

            {{-- Tabs: Content vs Revisions --}}
            <div class="inline-flex h-9 items-center justify-center rounded-lg bg-muted p-1 text-muted-foreground mb-2">
                <button
                    type="button"
                    @click="switchTab('content')"
                    :class="activeTab === 'content' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                    class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs font-medium ring-offset-background transition-all cursor-pointer"
                >
                    {{ __('blog::views.posts_edit.content_tab') }}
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

            <div x-show="activeTab === 'content'" class="grid gap-6 lg:grid-cols-4 items-start">
                {{-- Main Form Column --}}
                <div class="lg:col-span-3 space-y-6">
                    <x-ui.card>
                        <x-ui.card-content class="space-y-4 pt-6">
                            <div class="space-y-2">
                                <label for="title" class="text-sm font-medium">
                                    {{ __('blog.posts.fields.title') }} <span class="text-destructive">*</span>
                                </label>
                                <x-ui.input
                                    id="title"
                                    name="title"
                                    :value="old('title', $postTitle)"
                                    required />
                                @error('title')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="slug" class="text-sm font-medium">
                                    {{ __('blog.posts.fields.slug') }} <span class="text-destructive">*</span>
                                </label>
                                <x-ui.slug-input
                                    id="slug"
                                    name="slug"
                                    source="title"
                                    :value="old('slug', $postSlug)"
                                    prefix="{{ url('/blog') }}/" />
                                @error('slug')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="description" class="text-sm font-medium">
                                    {{ __('blog.posts.fields.description') }}
                                </label>
                                <x-ui.textarea
                                    id="description"
                                    name="description"
                                    rows="3"
                                >{{ old('description', $postDesc) }}</x-ui.textarea>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label for="content" class="text-sm font-medium">
                                        {{ __('blog.posts.fields.content') }}
                                    </label>
                                </div>

                                <div>
                                    <x-ui.rich-text-editor
                                        name="content"
                                        :value="old('content', $postContent)"
                                        :placeholder="__('blog::views.posts_edit.write_your_article')"
                                    />
                                </div>
                                @error('content')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- FAQs Schema --}}
                    @if(config('blog.enable_schema', true))
                    <x-ui.card>
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <div>
                                <x-ui.card-title class="text-base font-medium">{{ __('blog.posts.faqs.title') }}</x-ui.card-title>
                                <p class="text-xs text-muted-foreground">{{ __('blog::views.posts_form.faq_description') }}</p>
                            </div>
                            <x-ui.button type="button" variant="outline" size="sm" @click="addFaq()">
                                <x-hugeicons-add-01 class="h-4 w-4 mr-2" />
                                <span>{{ __('blog.posts.faqs.add') }}</span>
                            </x-ui.button>
                        </x-ui.card-header>
                        <x-ui.card-content class="space-y-4">
                            <template x-if="faqs.length === 0">
                                <div class="text-center py-6 text-muted-foreground border-2 border-dashed rounded-lg text-sm">
                                    {{ __('views.shared.no_frequently_asked_questions_added') }}
                                </div>
                            </template>

                            <template x-for="(faq, idx) in faqs" :key="idx">
                                <div class="grid gap-2 border border-border/80 p-4 rounded-xl relative bg-card/60">
                                    <button
                                        type="button"
                                        class="absolute top-2 right-2 text-muted-foreground hover:text-destructive p-1 rounded-md"
                                        @click="removeFaq(idx)"
                                    >
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </button>
                                    <label class="text-xs font-medium">{{ __('views.shared.question') }}</label>
                                    <x-ui.input
                                        x-bind:name="'faqs[' + idx + '][question]'"
                                        x-model="faq.question"
                                        :placeholder="__('views.shared.e_g_what_is_the_delivery')" />
                                    <label class="text-xs font-medium mt-1">{{ __('views.shared.answer') }}</label>
                                    <x-ui.textarea
                                        x-bind:name="'faqs[' + idx + '][answer]'"
                                        x-model="faq.answer"
                                        :placeholder="__('views.shared.e_g_we_deliver_within_3')"
                                        rows="2"
                                    ></x-ui.textarea>
                                </div>
                            </template>
                        </x-ui.card-content>
                    </x-ui.card>
                    @endif

                    {{-- SEO Metadata --}}
                    <x-ui.card>
                        <x-card-head
                            :title="__('blog::views.posts_edit.search_engine_optimization_seo')"
                            :description="__('blog::views.posts_edit.configure_meta_tags_for_search_engines')" />
                        <x-ui.card-content class="space-y-4">
                            <div class="space-y-2">
                                <label for="seo_title" class="text-sm font-medium">{{ __('views.shared.seo_title') }}</label>
                                <x-ui.input
                                    id="seo_title"
                                    name="seo_title"
                                    :value="old('seo_title', $postSeoTitle)" />
                            </div>

                            <div class="space-y-2">
                                <label for="seo_description" class="text-sm font-medium">{{ __('views.shared.seo_description') }}</label>
                                <x-ui.textarea
                                    id="seo_description"
                                    name="seo_description"
                                    rows="2"
                                >{{ old('seo_description', $postSeoDesc) }}</x-ui.textarea>
                            </div>

                            <div class="space-y-2">
                                <label for="seo_index" class="text-sm font-medium">{{ __('views.shared.indexing') }}</label>
                                <x-ui.combobox
                                    id="seo_index"
                                    name="seo_index"
                                    :options="[
                                        ['value' => 'index', 'label' => __('client.seo_index')],
                                        ['value' => 'noindex', 'label' => __('client.seo_noindex')],
                                    ]"
                                    :value="old('seo_index', $postSeoIndex)"
                                    :searchable="false"
                                    class="w-full"
                                />
                            </div>

                            <div class="space-y-2 pt-2 border-t border-border/60">
                                <x-ui.media-image-input
                                    name="seo_image"
                                    :value="old('seo_image', $postSeoImage)"
                                    :label="__('views.shared.social_sharing_image_og_twitter')"
                                    :description="__('views.shared.image_shown_when_this_post_is')" />
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints slot: entity.form.main.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'post', 'model' => $post]) !!}
                </div>

                {{-- Sidebar Column --}}
                <div class="lg:col-span-1 space-y-6">
                    <x-publish-card
                        :title="__('common.publishing')"
                        :submit-label="__('common.save')"
                        :cancel-href="route('blog.posts.index')"
                        :cancel-label="__('common.cancel')" />

                    {{-- Status & Schedule --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('blog.posts.fields.status') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.combobox
                                name="status"
                                :options="[
                                    ['value' => 'draft', 'label' => __('client.status_draft')],
                                    ['value' => 'published', 'label' => __('client.status_published')],
                                    ['value' => 'scheduled', 'label' => __('client.status_scheduled')],
                                    ['value' => 'archived', 'label' => __('client.status_archived')],
                                ]"
                                x-model="status"
                                :searchable="false"
                                class="w-full"
                            />

                            <template x-if="status === 'scheduled'">
                                <div class="pt-3">
                                    <label for="schedule_post" class="text-xs font-medium text-muted-foreground block mb-1">
                                        {{ __('views.shared.publication_date_and_time') }}
                                    </label>
                                    <x-ui.date-picker
                                        id="schedule_post"
                                        name="schedule_post"
                                        type="datetime"
                                        :value="old('schedule_post', $postSchedule)" />
                                </div>
                            </template>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Featured Image --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('blog.posts.fields.image') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.media-image-input
                                name="image"
                                :value="old('image', $postImage)"
                                :placeholder="__('views.shared.select_an_image')" />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Categories --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('blog.categories.title') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            @include('blog::components.category-selector', [
                                'categories' => $categories,
                                'selected' => old('categories', $selectedCatIds),
                            ])
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Tags --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('blog.posts.fields.tags') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.tags-input
                                name="tags"
                                :value="old('tags', $selectedTags)"
                                :suggestions="collect($availableTags)->pluck('name')->all()"
                                :placeholder="__('blog.posts.placeholders.tags_placeholder')"
                            />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints slot: entity.form.sidebar.bottom --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'post', 'model' => $post]) !!}
                </div>
            </div>

            {{-- Tab: Revisions --}}
            <div x-show="activeTab === 'revisions'" x-cloak class="space-y-6">
                <x-revisions-panel :entity-type="'post'" :entity-id="$postKey" />
            </div>
        </form>
    </div>
</x-layouts.app>