@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();

    $items = [
        [
            'title' => __('themes.title'),
            'description' => __('themes.description'),
            'href' => "/{$adminDir}/themes",
            'icon' => 'paint-board',
        ],
        [
            'title' => __('appearance.menus'),
            'description' => __('appearance.menus_desc'),
            'href' => "/{$adminDir}/menus",
            'icon' => 'git-fork',
        ],
        [
            'title' => __('appearance.robots_txt'),
            'description' => __('appearance.robots_txt_desc'),
            'href' => "/{$adminDir}/settings/robots-txt",
            'icon' => 'ai-brain-01',
        ],
        [
            'title' => __('appearance.custom_html'),
            'description' => __('appearance.custom_html_desc'),
            'href' => "/{$adminDir}/settings/custom-html",
            'icon' => 'file-code',
        ],
        [
            'title' => __('appearance.custom_css'),
            'description' => __('appearance.custom_css_desc'),
            'href' => "/{$adminDir}/settings/custom-css",
            'icon' => 'file-code',
        ],
    ];
@endphp

<x-layouts.app
    :title="__('appearance.title')"
    :breadcrumbs="[
        ['title' => __('common.settings'), 'href' => '/' . $adminDir . '/settings'],
        ['title' => __('appearance.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto space-y-6">
        <x-heading
            :title="__('appearance.title')"
            :description="__('appearance.description')" />

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $item)
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    class="flex items-start gap-4 rounded-xl border bg-card p-4 text-card-foreground shadow-xs transition-all hover:bg-accent hover:text-accent-foreground group cursor-pointer"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-muted/60 border border-border/80 group-hover:border-primary/40 group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($item['icon'])" class="h-5 w-5 opacity-70 group-hover:opacity-100" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="font-medium text-sm leading-none text-foreground group-hover:text-primary transition-colors">
                            {{ $item['title'] }}
                        </h3>
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            {{ $item['description'] }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
