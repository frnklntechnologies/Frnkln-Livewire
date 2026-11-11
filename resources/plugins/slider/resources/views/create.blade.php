@php
    $indexUrl = \Illuminate\Support\Facades\Route::has('slider.index') ? route('slider.index') : '#';
    $storeUrl = \Illuminate\Support\Facades\Route::has('slider.store') ? route('slider.store') : '#';

    $statusOptions = [
        [
            'value' => 'published',
            'label' => __('slider.status.published'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-green-500"></span>',
        ],
        [
            'value' => 'draft',
            'label' => __('slider.status.draft'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-amber-500"></span>',
        ],
    ];
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('slider.title'), 'href' => $indexUrl],
        ['title' => __('slider.create.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <form method="POST" action="{{ $storeUrl }}" class="flex flex-col gap-6">
            @csrf

            <div class="flex items-center justify-between">
                <x-heading
                    variant="small"
                    :title="__('slider.create.title')"
                    :description="__('slider.create.description')"
                    no-margin />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Main Content (3 cols) --}}
                <div class="lg:col-span-3 space-y-6">
                    <x-ui.card class="gap-2">
                        <x-card-head
                            icon="sliders-horizontal"
                            :title="__('slider.create.details')" />

                        <x-ui.card-content class="space-y-4">
                            <div class="space-y-2">
                                <x-ui.label for="name">{{ __('slider.fields.name') }} <span class="text-destructive">*</span></x-ui.label>
                                <x-ui.input
                                    id="name"
                                    name="name"
                                    :value="old('name')"
                                    placeholder="Main Slider"
                                    required />
                                @error('name')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-ui.label for="key">{{ __('slider.fields.key') }} <span class="text-destructive">*</span></x-ui.label>
                                <x-ui.slug-input
                                    id="key"
                                    name="key"
                                    source="name"
                                    :value="old('key')"
                                    placeholder="main-slider" />
                                <p class="text-xs text-muted-foreground">{{ __('slider.fields.key_hint') }}</p>
                                @error('key')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-ui.label for="description">{{ __('slider.fields.description') }}</x-ui.label>
                                <x-ui.textarea
                                    id="description"
                                    name="description"
                                    rows="3"
                                    placeholder="This is your website's main slider"
                                >{{ old('description') }}</x-ui.textarea>
                                @error('description')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Main Form Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'slider']) !!}
                </div>

                {{-- Sidebar (1 col - No icons on card headers per user rule) --}}
                <div class="lg:col-span-1 space-y-6">
                    {{-- Card 1: Publicação --}}
                    <x-publish-card
                        :title="__('slider.create.publishing')"
                        :submit-label="__('slider.create.button')"
                        :cancel-href="$indexUrl"
                        :cancel-label="__('slider.create.cancel')" />

                    {{-- Card 2: Status --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('slider.fields.status') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.combobox
                                name="status"
                                :options="$statusOptions"
                                :value="old('status', 'published')"
                                :searchable="false"
                                class="w-full" />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'slider']) !!}
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
