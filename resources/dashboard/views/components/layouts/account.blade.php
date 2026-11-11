@props([
    'current' => null,
    'title' => null,
    'description' => null,
    'noCard' => true,
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $socialLogin = app(\App\Services\SettingsService::class)->get('social_login', []);
    $socialEnabled = !empty($socialLogin['enabled']);

    $navItems = [
        [
            'id' => 'profile',
            'title' => __('profile.sidebar.profile'),
            'href' => url("/{$adminDir}/account/profile"),
            'icon' => 'user',
        ],
        [
            'id' => 'password',
            'title' => __('profile.sidebar.password'),
            'href' => url("/{$adminDir}/account/password"),
            'icon' => 'square-lock-02',
        ],
        [
            'id' => 'two-factor',
            'title' => __('profile.sidebar.two_factor'),
            'href' => url("/{$adminDir}/account/two-factor"),
            'icon' => 'finger-access',
        ],
        [
            'id' => 'social-connections',
            'title' => __('profile.sidebar.social'),
            'href' => url("/{$adminDir}/account/social-connections"),
            'icon' => 'share-01',
        ],
        [
            'id' => 'notifications',
            'title' => __('profile.sidebar.notifications'),
            'href' => url("/{$adminDir}/account/notifications"),
            'icon' => 'notification-01',
        ],
        [
            'id' => 'appearance',
            'title' => __('appearance.title'),
            'href' => url("/{$adminDir}/account/appearance"),
            'icon' => 'paint-board',
        ],
        [
            'id' => 'delete',
            'title' => __('profile.sidebar.delete_account'),
            'href' => url("/{$adminDir}/account/delete"),
            'icon' => 'delete-02',
        ],
    ];

    if (!$socialEnabled) {
        $navItems = array_values(array_filter($navItems, fn($i) => $i['id'] !== 'social-connections'));
    }

    // Merge dynamic plugin profile settings
    $pluginProfileSettings = $pluginProfileSettings ?? [];
    if (!empty($pluginProfileSettings) && is_array($pluginProfileSettings)) {
        foreach ($pluginProfileSettings as $pps) {
            $navItems[] = [
                'id' => $pps['id'] ?? 'plugin-profile-' . uniqid(),
                'title' => $pps['title'] ?? '',
                'href' => $pps['href'] ?? '#',
                'icon' => $pps['icon'] ?? 'settings-01',
            ];
        }
    }

    $currentUrl = url()->current();
@endphp

<div class="container py-6 px-4 mx-auto">
    <x-heading
        :title="$title ?? (__('profile.account_settings'))"
        :description="$description ?? (__('profile.account_settings_description'))" />

    <div class="flex flex-col lg:flex-row lg:space-x-12">
        <aside class="w-full lg:w-64 shrink-0">
            <x-ui.card>
                <x-ui.card-content class="p-1 sm:p-2">
                    <nav class="flex flex-col space-y-1 space-x-0" aria-label="{{ __('settings.title') }}">
                        @foreach($navItems as $item)
                            @php
                                $isActive = ($current === $item['id']) || ($currentUrl === $item['href']) || str_starts_with($currentUrl, $item['href']);
                            @endphp
                            <a
                                href="{{ $item['href'] }}"
                                wire:navigate
                                @class([
                                    'inline-flex items-center w-full justify-start rounded-md text-sm font-medium transition-colors h-9 px-3 py-2 gap-2 cursor-pointer',
                                    'bg-muted text-foreground font-semibold' => $isActive,
                                    'text-muted-foreground hover:bg-accent hover:text-accent-foreground' => !$isActive,
                                ])
                            >
                                <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-4 w-4 shrink-0" />
                                <span class="truncate">{{ $item['title'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </x-ui.card-content>
            </x-ui.card>
        </aside>

        <div class="h-px bg-border my-6 lg:hidden"></div>

        <div class="flex-1 min-w-0">
            @if($noCard)
                <section class="space-y-6">
                    {{ $slot }}
                </section>
            @else
                <section class="space-y-12">
                    <x-ui.card>
                        <x-ui.card-content>
                            {{ $slot }}
                        </x-ui.card-content>
                    </x-ui.card>
                </section>
            @endif
        </div>
    </div>
</div>
