@props([
    'name' => 'social_links',
    'value' => [],
    'title' => null,
    'description' => null,
])

@php
    $commonSocialIcons = [
        ['value' => 'facebook', 'label' => 'Facebook', 'svg' => \App\Services\IconService::render('facebook', 16)],
        ['value' => 'x', 'label' => 'X (Twitter)', 'svg' => \App\Services\IconService::render('twitter', 16)],
        ['value' => 'instagram', 'label' => 'Instagram', 'svg' => \App\Services\IconService::render('instagram', 16)],
        ['value' => 'linkedin', 'label' => 'LinkedIn', 'svg' => \App\Services\IconService::render('linkedin', 16)],
        ['value' => 'youtube', 'label' => 'YouTube', 'svg' => \App\Services\IconService::render('youtube', 16)],
        ['value' => 'tiktok', 'label' => 'TikTok', 'svg' => \App\Services\IconService::render('tiktok', 16)],
        ['value' => 'threads', 'label' => 'Threads', 'svg' => \App\Services\IconService::render('threads', 16)],
        ['value' => 'whatsapp', 'label' => 'WhatsApp', 'svg' => \App\Services\IconService::render('whatsapp', 16)],
        ['value' => 'telegram', 'label' => 'Telegram', 'svg' => \App\Services\IconService::render('telegram', 16)],
        ['value' => 'pinterest', 'label' => 'Pinterest', 'svg' => \App\Services\IconService::render('pinterest', 16)],
        ['value' => 'reddit', 'label' => 'Reddit', 'svg' => \App\Services\IconService::render('reddit', 16)],
        ['value' => 'snapchat', 'label' => 'Snapchat', 'svg' => \App\Services\IconService::render('snapchat', 16)],
        ['value' => 'discord', 'label' => 'Discord', 'svg' => \App\Services\IconService::render('discord', 16)],
        ['value' => 'twitch', 'label' => 'Twitch', 'svg' => \App\Services\IconService::render('twitch', 16)],
        ['value' => 'bluesky', 'label' => 'Bluesky', 'svg' => \App\Services\IconService::render('bluesky', 16)],
        ['value' => 'mastodon', 'label' => 'Mastodon', 'svg' => \App\Services\IconService::render('mastodon', 16)],
        ['value' => 'tumblr', 'label' => 'Tumblr', 'svg' => \App\Services\IconService::render('tumblr', 16)],
        ['value' => 'behance', 'label' => 'Behance', 'svg' => \App\Services\IconService::render('behance', 16)],
        ['value' => 'dribbble', 'label' => 'Dribbble', 'svg' => \App\Services\IconService::render('dribbble', 16)],
        ['value' => 'medium', 'label' => 'Medium', 'svg' => \App\Services\IconService::render('medium', 16)],
        ['value' => 'github', 'label' => 'GitHub', 'svg' => \App\Services\IconService::render('github', 16)],
        ['value' => 'gitlab', 'label' => 'GitLab', 'svg' => \App\Services\IconService::render('gitlab', 16)],
        ['value' => 'deviantart', 'label' => 'DeviantArt', 'svg' => \App\Services\IconService::render('deviantart', 16)],
        ['value' => 'flickr', 'label' => 'Flickr', 'svg' => \App\Services\IconService::render('flickr', 16)],
        ['value' => 'vimeo', 'label' => 'Vimeo', 'svg' => \App\Services\IconService::render('vimeo', 16)],
        ['value' => 'soundcloud', 'label' => 'SoundCloud', 'svg' => \App\Services\IconService::render('soundcloud', 16)],
        ['value' => 'spotify', 'label' => 'Spotify', 'svg' => \App\Services\IconService::render('spotify', 16)],
        ['value' => 'messenger', 'label' => 'Messenger', 'svg' => \App\Services\IconService::render('messenger', 16)],
        ['value' => 'wechat', 'label' => 'WeChat', 'svg' => \App\Services\IconService::render('wechat', 16)],
        ['value' => 'slack', 'label' => 'Slack', 'svg' => \App\Services\IconService::render('slack', 16)],
        ['value' => 'skype', 'label' => 'Skype', 'svg' => \App\Services\IconService::render('skype', 16)],
        ['value' => 'xing', 'label' => 'Xing', 'svg' => \App\Services\IconService::render('xing', 16)],
        ['value' => 'codepen', 'label' => 'CodePen', 'svg' => \App\Services\IconService::render('codepen', 16)],
        ['value' => 'vk', 'label' => 'VK', 'svg' => \App\Services\IconService::render('vk', 16)],
        ['value' => 'quora', 'label' => 'Quora', 'svg' => \App\Services\IconService::render('quora', 16)],
    ];

    $rawValues = old($name, $value ?? []);
    if (!is_array($rawValues)) {
        $rawValues = [];
    }

    $normalizedLinks = [];
    foreach ($rawValues as $sl) {
        if (!is_array($sl)) continue;
        $iconVal = $sl['icon'] ?? $sl['provider'] ?? 'facebook';
        if ($iconVal === 'twitter') $iconVal = 'x';
        $nameVal = $sl['name'] ?? ucfirst($iconVal);
        $urlVal = $sl['url'] ?? '';
        $normalizedLinks[] = [
            'name' => $nameVal,
            'icon' => $iconVal,
            'url' => $urlVal,
        ];
    }
@endphp

<div
    class="space-y-4"
    x-data="{
        fieldName: '{{ $name }}',
        links: @js($normalizedLinks),
        availableIcons: @js($commonSocialIcons),

        addLink() {
            this.links.push({
                name: 'Facebook',
                icon: 'facebook',
                url: ''
            });
        },

        removeLink(index) {
            this.links.splice(index, 1);
        },

        getSocialLabel(iconValue) {
            const found = this.availableIcons.find(i => i.value === iconValue);
            return found ? found.label : (iconValue ? iconValue.charAt(0).toUpperCase() + iconValue.slice(1) : 'Selecione');
        },

        getSocialSvg(iconValue) {
            const found = this.availableIcons.find(i => i.value === iconValue);
            return found ? found.svg : '';
        },

        filterIcons(search) {
            if (!search) return this.availableIcons;
            const q = search.toLowerCase().trim();
            return this.availableIcons.filter(i =>
                i.label.toLowerCase().includes(q) || i.value.toLowerCase().includes(q)
            );
        }
    }"
>
    @if($title || $description)
        <div class="space-y-1 mb-2">
            @if($title)
                <h4 class="text-sm font-semibold text-foreground">{{ $title }}</h4>
            @endif
            @if($description)
                <p class="text-xs text-muted-foreground">{{ $description }}</p>
            @endif
        </div>
    @endif

    {{-- Empty State --}}
    <template x-if="links.length === 0">
        <div class="flex flex-col items-start justify-start p-4 border-2 border-dashed rounded-xl text-left text-muted-foreground">
            <p class="mb-2 text-sm">{{ __('settings.social_links.no_links') }}</p>
            <x-ui.button
                type="button"
                variant="outline"
                size="sm"
                @click="addLink()"
               
            >
                <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                <span>{{ __('settings.social_links.add_new') }}</span>
            </x-ui.button>
        </div>
    </template>

    {{-- Rows List --}}
    <template x-if="links.length > 0">
        <div class="space-y-3">
            <template x-for="(link, index) in links" :key="index">
                <div class="relative rounded-xl border border-border/80 bg-card p-4 shadow-2xs transition-all" x-data="{ open: false, search: '' }">
                    {{-- Remove Button (top-right) --}}
                    <button
                        type="button"
                        @click="removeLink(index)"
                        class="absolute right-3 top-3 h-7 w-7 text-muted-foreground hover:text-destructive hover:bg-destructive/10 inline-flex items-center justify-center rounded-md cursor-pointer transition-colors"
                        data-tooltip="{{ __('common.remove') }}" aria-label="{{ __('common.remove') }}"
                    >
                        <x-hugeicons-delete-02 class="h-4 w-4" />
                        <span class="sr-only">{{ __('common.remove') }}</span>
                    </button>

                    <div class="grid grid-cols-1 gap-4 pt-1 pr-8 md:grid-cols-12 md:pr-10">
                        {{-- 1. Rede Social (Ícone e Popover Command) --}}
                        <div class="space-y-1.5 md:col-span-4">
                            <label class="text-xs font-medium text-foreground">
                                {{ __('settings.social_links.icon') }}
                            </label>
                            <div class="flex gap-2">
                                {{-- Box with Icon Preview --}}
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-input bg-background text-muted-foreground shadow-2xs">
                                    <span class="size-4 shrink-0 flex items-center justify-center" x-html="getSocialSvg(link.icon)"></span>
                                </div>

                                {{-- Combobox Trigger with Command Search --}}
                                <div class="relative flex-1">
                                    <button
                                        type="button"
                                        @click="open = !open; if(open) $nextTick(() => $refs.iconSearch.focus())"
                                        class="flex h-9 w-full items-center justify-between rounded-lg border border-input bg-background px-3 py-2 text-xs sm:text-sm shadow-2xs hover:bg-accent/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                                    >
                                        <span class="truncate font-medium text-foreground" x-text="getSocialLabel(link.icon)"></span>
                                        <x-hugeicons-unfold-more class="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                    </button>

                                    {{-- Command Dropdown --}}
                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.away="open = false"
                                        @keydown.escape.window="open = false"
                                        class="absolute left-0 top-full mt-1.5 w-64 rounded-xl border border-border bg-popover text-popover-foreground shadow-xl z-50 overflow-hidden"
                                    >
                                        <div class="flex items-center border-b border-border/80 px-3 py-2 gap-2 bg-muted/20">
                                            <x-hugeicons-search-01 class="h-4 w-4 shrink-0 opacity-50" />
                                            <x-ui.input x-ref="iconSearch" type="text" x-model="search" placeholder="{{ __('views.social_links_repeater.search_network') }}" class="w-full text-xs" />
                                        </div>
                                        <div class="max-h-60 overflow-y-auto p-1 space-y-0.5">
                                            <template x-for="item in filterIcons(search)" :key="item.value">
                                                <button
                                                    type="button"
                                                    @click="link.icon = item.value; link.name = item.label; open = false; search = ''"
                                                    class="relative flex w-full cursor-pointer select-none items-center rounded-lg px-2.5 py-1.5 text-xs text-foreground hover:bg-accent hover:text-accent-foreground text-left transition-colors"
                                                    :class="link.icon === item.value ? 'bg-primary/10 text-primary font-medium' : ''"
                                                >
                                                    <div class="w-4 h-4 mr-2 flex items-center justify-center shrink-0">
                                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="link.icon === item.value" />
                                                    </div>
                                                    <span class="mr-2 size-4 shrink-0 flex items-center justify-center text-muted-foreground" x-html="item.svg"></span>
                                                    <span x-text="item.label" class="flex-1 truncate"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" :name="fieldName + '[' + index + '][icon]'" :value="link.icon" />
                            <input type="hidden" :name="fieldName + '[' + index + '][name]'" :value="link.name" />
                        </div>

                        {{-- 2. URL --}}
                        <div class="space-y-1.5 md:col-span-8">
                            <label class="text-xs font-medium text-foreground">
                                {{ __('settings.social_links.url') }}
                            </label>
                            <x-ui.input type="url" ::name="fieldName + '[' + index + '][url]'" x-model="link.url" placeholder="https://" class="w-full text-xs" />
                        </div>
                    </div>
                </div>
            </template>

            {{-- Add Social Link Button --}}
            <x-ui.button
                type="button"
                variant="outline"
                @click="addLink()"
                class="w-full"
            >
                <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                <span>{{ __('settings.social_links.add_new') }}</span>
            </x-ui.button>
        </div>
    </template>
</div>
