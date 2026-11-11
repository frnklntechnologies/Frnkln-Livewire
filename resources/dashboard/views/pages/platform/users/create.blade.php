@props([
    'roles' => [],
    'defaultRole' => '',
])

<x-layouts.app
    :title="__('platform.user_management.add_new')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => route('platform.index')],
        ['title' => __('platform.nav_users'), 'href' => route('users.index')],
        ['title' => __('platform.user_management.add_new'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <x-page-header
            :title="__('platform.user_management.create')"
            :description="__('platform.user_management.details_desc')"
            :back-href="route('users.index')" />

        <form method="POST" action="{{ route('users.store') }}" x-data="{ isSubmitting: false }" @submit="isSubmitting = true" noValidate class="grid gap-6 lg:grid-cols-4">
            @csrf

            <div class="lg:col-span-3 space-y-6">
                <x-ui.card>
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('platform.user_management.details') }}</x-ui.card-title>
                        <x-ui.card-description>
                            {{ __('platform.user_management.details_desc') }}
                        </x-ui.card-description>
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-4">
                        <div class="space-y-2">
                            <label for="name" class="text-sm font-medium">
                                {{ __('platform.user_management.name') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="name"
                                name="name"
                                :value="old('name')"
                                required />
                            @error('name')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label for="email" class="text-sm font-medium">
                                    {{ __('platform.user_management.email') }} <span class="text-destructive">*</span>
                                </label>
                                <x-ui.input
                                    id="email"
                                    name="email"
                                    type="email"
                                    :value="old('email')"
                                    required />
                                @error('email')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="phone" class="text-sm font-medium">
                                    {{ __('platform.user_management.phone') }}
                                </label>
                                <x-ui.phone-input
                                    id="phone"
                                    name="phone"
                                    :value="old('phone')"
                                    placeholder="(00) 00000-0000" />
                                @error('phone')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="role" class="text-sm font-medium">
                                {{ __('platform.user_management.role') }}
                            </label>
                            @php
                                $roleOptions = collect($roles)->map(fn($r) => [
                                    'value' => is_array($r) ? $r['name'] : $r->name,
                                    'label' => is_array($r) ? $r['name'] : $r->name,
                                ])->values()->all();
                            @endphp
                            <x-ui.combobox
                                id="role"
                                name="role"
                                :options="$roleOptions"
                                :value="old('role', $defaultRole)"
                                :placeholder="__('platform.user_management.select_role')"
                                class="w-full"
                            />
                            @error('role')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="password" class="text-sm font-medium">
                                {{ __('platform.user_management.password') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="password"
                                name="password"
                                type="password"
                                required />
                            @error('password')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="password_confirmation" class="text-sm font-medium">
                                {{ __('platform.user_management.confirm_password') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required />
                            @error('password_confirmation')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Blueprints Custom Fields Slot (Main Bottom) --}}
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'user']) !!}
            </div>

            <div class="lg:col-span-1 space-y-6">
                <x-publish-card
                    :title="__('platform.user_management.publishing')"
                    :submit-label="__('platform.user_management.create_btn')"
                    :cancel-href="route('users.index')"
                    :cancel-label="__('platform.user_management.cancel')" />

                <x-ui.card class="gap-2">
                    <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div class="space-y-1">
                            <x-ui.card-title class="text-base">{{ __('platform.user_management.status') }}</x-ui.card-title>
                            <x-ui.card-description>{{ __('platform.user_management.enable_disable') }}</x-ui.card-description>
                        </div>
                        <x-ui.switch
                            name="is_active"
                            id="is_active"
                            :checked="old('is_active', true)" />
                    </x-ui.card-header>
                </x-ui.card>

                {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'user']) !!}
            </div>
        </form>
    </div>
</x-layouts.app>
