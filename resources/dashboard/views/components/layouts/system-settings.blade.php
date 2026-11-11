@props([
    'title' => null,
    'description' => null,
    'breadcrumbs' => [
        ['title' => __('common.sidebar.settings'), 'href' => '#'],
    ],
])

@php
    $navService = app(\App\Services\DashboardNavigationService::class);
    $settingsGroups = $navService->settingsGroups(auth()->user());
@endphp

<x-layouts.app :title="$title" :breadcrumbs="$breadcrumbs">
    <div class="container py-6 px-4 mx-auto">
        <x-heading
            :title="$title ?? (__('settings.index_title'))"
            :description="$description ?? (__('settings.index_description'))" />

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full lg:w-64 shrink-0">
                <x-ui.card>
                    <x-ui.card-content class="p-1 sm:p-2">
                        <nav class="flex flex-col gap-3" aria-label="{{ __('client.settings_nav') }}">
                            @foreach($settingsGroups as $group)
                                <div class="space-y-1" role="group" aria-labelledby="settings-nav-{{ $group['key'] }}">
                                    <p id="settings-nav-{{ $group['key'] }}" class="px-3 pt-1 pb-0.5 text-xs font-medium text-muted-foreground">{{ $group['label'] }}</p>
                                    @foreach($group['items'] as $item)
                                        @php
                                            $isActive = $navService->isActive($item['href']);
                                        @endphp
                                        <a
                                            href="{{ $item['href'] }}"
                                            wire:navigate
                                            @if($isActive) aria-current="page" @endif
                                            @class([
                                                'inline-flex items-center w-full justify-start rounded-md text-sm font-medium transition-colors h-9 px-3 py-2',
                                                'bg-muted text-foreground font-semibold' => $isActive,
                                                'text-muted-foreground hover:bg-accent hover:text-accent-foreground' => !$isActive,
                                            ])
                                        >
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-4 w-4 mr-2 shrink-0" />
                                            <span class="truncate">{{ $item['title'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </nav>
                    </x-ui.card-content>
                </x-ui.card>
            </aside>

            <div class="h-px bg-border my-6 lg:hidden"></div>

            <div class="flex-1 min-w-0">
                <section class="space-y-6" data-ajax-forms>
                    {{ $slot }}
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
