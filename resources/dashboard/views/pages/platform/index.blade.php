@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'Admin']);

    $items = [
        ['title' => 'platform.nav_users', 'description' => 'platform.nav_users_description', 'href' => "/{$adminDir}/platform/users", 'icon' => 'user-settings-01', 'permission' => 'users.view'],
        ['title' => 'platform.roles_permissions', 'description' => 'platform.roles_permissions_description', 'href' => "/{$adminDir}/platform/roles", 'icon' => 'user-shield-01', 'permission' => 'roles.view'],
        ['title' => 'platform.nav_audit_logs', 'description' => 'platform.nav_audit_logs_description', 'href' => "/{$adminDir}/platform/audit-logs", 'icon' => 'file-01', 'permission' => 'audit_logs.view'],
        ['title' => 'platform.maintenance_mode', 'description' => 'platform.maintenance_mode_description', 'href' => "/{$adminDir}/platform/maintenance", 'icon' => 'cloud-cog', 'permission' => 'maintenance.manage'],
        ['title' => 'platform.cronjob', 'description' => 'platform.cronjob_description', 'href' => "/{$adminDir}/platform/cronjob", 'icon' => 'calendar-01', 'permission' => 'cronjob.manage'],
        ['title' => 'platform.cleanup_system', 'description' => 'platform.cleanup_system_description', 'href' => "/{$adminDir}/platform/cleanup", 'icon' => 'refresh-03', 'permission' => 'cleanup.manage'],
    ];

    $visibleItems = array_filter($items, function($item) use ($user, $isAdmin) {
        if ($isAdmin) return true;
        return $user && $user->can($item['permission']);
    });
@endphp

<x-layouts.app
    :title="__('platform.title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.platform_admin'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <x-heading
            :title="__('platform.title')"
            :description="__('platform.description')"
        />

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($visibleItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    class="flex items-start gap-4 rounded-xl border bg-card p-4 text-card-foreground shadow-sm transition-all hover:bg-neutral-100 dark:hover:bg-neutral-900 hover:text-accent-foreground"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted/50 border">
                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-5 w-5 opacity-70" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="font-medium leading-none">{{ __($item['title']) }}</h3>
                        <p class="text-sm text-muted-foreground">
                            {{ __($item['description']) }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
