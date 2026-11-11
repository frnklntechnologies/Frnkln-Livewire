@php
    $settingsGroups = app(\App\Services\DashboardNavigationService::class)->settingsGroups(auth()->user());
@endphp

<x-layouts.app
    :title="__('settings.index_title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.settings'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="mb-6 space-y-0.5">
            <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ __('settings.index_title') }}</h2>
            <p class="text-sm text-muted-foreground">{{ __('settings.index_description') }}</p>
        </div>

        <div class="space-y-8">
            @foreach($settingsGroups as $group)
                <section aria-labelledby="settings-group-{{ $group['key'] }}">
                    <h3 id="settings-group-{{ $group['key'] }}" class="mb-3 text-sm font-semibold tracking-tight text-foreground">
                        {{ $group['label'] }}
                    </h3>

                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach($group['items'] as $item)
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                class="flex items-start gap-4 rounded-xl border bg-card p-4 text-card-foreground shadow-sm transition-all hover:bg-neutral-100 dark:hover:bg-neutral-900 hover:text-accent-foreground"
                            >
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted/50 border">
                                    <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-5 w-5 opacity-70" />
                                </div>
                                <div class="space-y-1">
                                    <h4 class="font-medium leading-none">{{ $item['title'] }}</h4>
                                    <p class="text-sm text-muted-foreground">{{ $item['description'] }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.app>
