@props([
    'role',
    'availablePermissions' => [],
])

@php
    $roleId = is_array($role) ? ($role['id'] ?? 0) : ($role->id ?? 0);
    $roleKey = is_array($role) ? ($role['uuid'] ?? $roleId) : ($role->uuid ?? $roleId);
    $roleName = is_array($role) ? ($role['name'] ?? '') : ($role->name ?? '');
    $roleDesc = is_array($role) ? ($role['description'] ?? '') : ($role->description ?? '');
    $roleDefault = is_array($role) ? ($role['is_default'] ?? false) : ($role->is_default ?? false);
    
    // Extract existing permissions
    $rawPerms = is_array($role) ? ($role['permissions'] ?? []) : ($role->permissions ?? []);
    $existingPerms = [];
    foreach ($rawPerms as $p) {
        if (is_string($p)) {
            $existingPerms[] = $p;
        } elseif (is_array($p) && isset($p['name'])) {
            $existingPerms[] = $p['name'];
        } elseif (is_object($p) && isset($p->name)) {
            $existingPerms[] = $p->name;
        }
    }
@endphp

<x-layouts.app
    :title="trim(($roleName ?: '') . ' - ' . (__('platform.role_management.title')))"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => route('platform.index')],
        ['title' => __('platform.roles.title'), 'href' => route('roles.index')],
        ['title' => $roleName ?: __('platform.role_management.edit'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            selectedPermissions: @js(old('permissions', $existingPerms)),
            expandedAll: false,
            isSubmitting: false
        }"
    >
        <x-page-header
            :title="$roleName"
            :description="__('platform.role_management.edit_desc')"
            :back-href="route('roles.index')" />

        <form method="POST" action="{{ route('roles.update', $roleKey) }}" @submit="isSubmitting = true" class="grid gap-6 lg:grid-cols-4">
            @csrf
            @method('PUT')

            <div class="lg:col-span-3 space-y-6">
                {{-- Role Details --}}
                <x-ui.card>
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('platform.role_management.details') }}</x-ui.card-title>
                        <x-ui.card-description>
                            {{ __('platform.role_management.modify_desc') }}
                        </x-ui.card-description>
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-4">
                        <div class="space-y-2">
                            <label for="name" class="text-sm font-medium">
                                {{ __('platform.role_management.name') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="name"
                                name="name"
                                :value="old('name', $roleName)"
                                required />
                            @error('name')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="description" class="text-sm font-medium">
                                {{ __('platform.role_management.description_label') }}
                            </label>
                            <x-ui.textarea
                                id="description"
                                name="description"
                            >{{ old('description', $roleDesc) }}</x-ui.textarea>
                            @error('description')
                                <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Permissions Matrix --}}
                <div class="space-y-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-foreground">
                            {{ __('platform.role_management.permissions') }}
                        </h3>
                        <x-ui.button variant="ghost" size="sm" class="text-primary"
                            type="button"
                            @click="expandedAll = !expandedAll; window.dispatchEvent(new CustomEvent('toggle-all-permission-cards', { detail: { expanded: expandedAll } }))"
                           
                            x-text="expandedAll ? '{{ __('platform.role_management.collapse_all') }}' : '{{ __('platform.role_management.expand_all') }}'">
                        </x-ui.button>
                    </div>

                    @foreach($availablePermissions as $group)
                        @php
                            $groupId = is_array($group) ? ($group['id'] ?? '') : ($group->id ?? '');
                            $groupLabel = is_array($group) ? ($group['label'] ?? '') : ($group->label ?? '');
                            $subPerms = is_array($group) ? ($group['permissions'] ?? []) : ($group->permissions ?? []);

                            // Collect all permission names in this group
                            $groupItems = [];
                            foreach ($subPerms as $sp) {
                                $spItems = is_array($sp) ? ($sp['items'] ?? []) : ($sp->items ?? []);
                                if (!empty($spItems)) {
                                    foreach ((array) $spItems as $it) { $groupItems[] = $it; }
                                }
                                $subgroups = is_array($sp) ? ($sp['subgroups'] ?? []) : ($sp->subgroups ?? []);
                                foreach ($subgroups as $sg) {
                                    $sgItems = is_array($sg) ? ($sg['items'] ?? []) : ($sg->items ?? []);
                                    foreach ((array) $sgItems as $it) { $groupItems[] = $it; }
                                }
                            }
                        @endphp
                        <div
                            class="space-y-4"
                            x-data="{
                                groupItems: {{ json_encode($groupItems) }},
                                isGroupAllSelected() {
                                    return this.groupItems.length > 0 && this.groupItems.every(i => selectedPermissions.includes(i));
                                },
                                toggleGroup() {
                                    if (this.isGroupAllSelected()) {
                                        selectedPermissions = selectedPermissions.filter(p => !this.groupItems.includes(p));
                                    } else {
                                        this.groupItems.forEach(i => {
                                            if (!selectedPermissions.includes(i)) selectedPermissions.push(i);
                                        });
                                    }
                                }
                            }"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    @if($groupId === 'cms')
                                        <div class="p-1 bg-blue-100 dark:bg-blue-950 rounded text-blue-600 dark:text-blue-400">
                                            <x-hugeicons-package class="w-4 h-4" />
                                        </div>
                                    @elseif($groupId === 'system')
                                        <div class="p-1 bg-orange-100 dark:bg-orange-950 rounded text-orange-600 dark:text-orange-400">
                                            <x-hugeicons-shield-01 class="w-4 h-4" />
                                        </div>
                                    @else
                                        <div class="p-1 bg-muted rounded text-muted-foreground">
                                            <x-hugeicons-settings-01 class="w-4 h-4" />
                                        </div>
                                    @endif
                                    <h4 class="font-semibold text-base text-foreground">{{ $groupLabel }}</h4>
                                </div>

                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    @click="toggleGroup()"
                                    class="text-muted-foreground hover:text-foreground"
                                    x-text="isGroupAllSelected() ? {{ \Illuminate\Support\Js::from(__('platform.role_management.deselect_all')) }} : {{ \Illuminate\Support\Js::from(__('platform.role_management.select_all')) }}"
                                ></x-ui.button>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                @foreach($subPerms as $permGroup)
                                    @include('dashboard::pages.platform.roles.components.permission-card', ['group' => $permGroup])
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-1 space-y-6">
                <x-publish-card
                    :title="__('platform.user_management.publishing')"
                    :submit-label="__('common.save')"
                    :cancel-href="route('roles.index')"
                    :cancel-label="__('platform.user_management.cancel')" />

                <x-ui.card class="gap-2">
                    <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <div class="space-y-1">
                            <x-ui.card-title class="text-base">{{ __('platform.role_management.default_role') }}</x-ui.card-title>
                            <x-ui.card-description>{{ __('platform.role_management.default_desc') }}</x-ui.card-description>
                        </div>
                        <x-ui.switch
                            name="is_default"
                            id="is_default"
                            :checked="old('is_default', $roleDefault)" />
                    </x-ui.card-header>
                </x-ui.card>
            </div>
        </form>
    </div>
</x-layouts.app>
