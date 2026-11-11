@props([
    'categories' => [],
])

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('blog.title'), 'href' => '#'],
        ['title' => __('blog.categories.title'), 'href' => route('blog.categories.index')],
        ['title' => __('blog.categories.create'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <x-page-header
            :title="__('blog.categories.create')"
            :description="__('blog.categories.description')"
            :back-href="route('blog.categories.index')" />

        <form method="POST" action="{{ route('blog.categories.store') }}" class="grid gap-6 lg:grid-cols-4">
            @csrf

            <div class="lg:col-span-3 space-y-6">
                <x-ui.card>
                    <x-ui.card-content class="space-y-4 pt-6">
                        <div class="space-y-2">
                            <label for="name" class="text-sm font-medium">
                                {{ __('blog.categories.fields.name') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="name"
                                name="name"
                                :value="old('name')"
                                :placeholder="__('blog::views.categories_create.enter_the_category_name')"
                                required />
                            @error('name')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="slug" class="text-sm font-medium">
                                {{ __('blog.categories.fields.slug') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.slug-input
                                id="slug"
                                name="slug"
                                source="name"
                                :value="old('slug')"
                                prefix="{{ url('/category') }}/"
                                placeholder="slug-da-categoria" />
                            @error('slug')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="parent_id" class="text-sm font-medium">
                                {{ __('blog.categories.fields.parent') }}
                            </label>
                            @php
                                $parentOptions = collect([['value' => '', 'label' => __('client.category_no_parent')]])
                                    ->concat(collect($categories)->map(fn($c) => [
                                        'value' => (string) (is_array($c) ? $c['id'] : $c->id),
                                        'label' => is_array($c) ? $c['name'] : $c->name,
                                    ]))->values()->all();
                            @endphp
                            <x-ui.combobox
                                id="parent_id"
                                name="parent_id"
                                :options="$parentOptions"
                                :value="old('parent_id', '')"
                                :placeholder="__('views.shared.none_top_level_category')"
                                class="w-full"
                            />
                        </div>

                        <div class="space-y-2">
                            <label for="description" class="text-sm font-medium">
                                {{ __('blog.categories.fields.description') }}
                            </label>
                            <x-ui.textarea
                                id="description"
                                name="description"
                                rows="3"
                                :placeholder="__('blog::views.categories_create.short_category_description')"
                            >{{ old('description') }}</x-ui.textarea>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            <div class="lg:col-span-1 space-y-6">
                <x-publish-card
                    :title="__('common.publishing')"
                    :submit-label="__('blog.categories.create')"
                    :cancel-href="route('blog.categories.index')"
                    :cancel-label="__('common.cancel')" />

                <x-ui.card class="gap-2">
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('blog.categories.fields.status') }}</x-ui.card-title>
                    </x-ui.card-header>
                    <x-ui.card-content class="p-3.5">
                        <x-ui.combobox
                            name="status"
                            :options="[
                                ['value' => 'published', 'label' => __('client.status_published_f')],
                                ['value' => 'draft', 'label' => __('client.status_draft')],
                            ]"
                            :value="old('status', 'published')"
                            :searchable="false"
                            class="w-full"
                        />
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        </form>
    </div>
</x-layouts.app>
