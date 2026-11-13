@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $siteTitle = old('site_title', $settings['site_title'] ?? '');
    $siteDescription = old('site_description', $settings['site_description'] ?? '');
    $copyright = old('copyright', $settings['copyright'] ?? '');
    $dateFormat = old('date_format', $settings['date_format'] ?? 'F j, Y');
    $seoIndex = (bool) old('seo_index', $settings['seo_index'] ?? true);
    $siteLogo = old('site_logo', $settings['site_logo'] ?? '');
    $favicon = old('favicon', $settings['favicon'] ?? '');
    $seoOgImage = old('seo_og_image', $settings['seo_og_image'] ?? '');
    $socialLinks = old('social_links', $settings['social_links'] ?? []);
    if (!is_array($socialLinks)) {
        $socialLinks = json_decode((string) $socialLinks, true) ?: [];
    }
    $homepageId = old('homepage_id', $settings['homepage_id'] ?? '');
    $tab = $initialTab ?? 'theme-options';

    $pagesOptions = [
        ['value' => '', 'label' => __('views.settings_theme.none_default_route'), 'subtext' => null]
    ];
    if (isset($pages)) {
        foreach ($pages as $p) {
            $pId = is_array($p) ? $p['id'] : $p->id;
            $pTitle = is_array($p) ? $p['title'] : $p->title;
            $pSlug = is_array($p) ? ($p['slug'] ?? '') : ($p->slug ?? '');
            $pStatus = is_array($p) ? ($p['status'] ?? '') : ($p->status ?? '');
            $subtext = ($pSlug ? "/{$pSlug}" : '/') . ($pStatus === 'draft' ? ' (Rascunho)' : '');
            $pagesOptions[] = [
                'value' => (string) $pId,
                'label' => $pTitle,
                'subtext' => $subtext,
            ];
        }
    }

    $dateFormatOptions = [
        ['value' => 'F j, Y', 'label' => 'M d, Y (Feb 2, 2026)'],
        ['value' => 'Y-m-d', 'label' => 'Y-m-d (2026-02-02)'],
        ['value' => 'd/m/Y', 'label' => 'd/m/Y (02/02/2026)'],
        ['value' => 'm/d/Y', 'label' => 'm/d/Y (02/02/2026)'],
    ];
@endphp

<x-layouts.system-settings>
    <div
        class="space-y-6"
        x-data="{
            activeTab: (new URLSearchParams(window.location.search).get('tab') || '{{ $tab }}'),
            seoIndex: '{{ $seoIndex ? '1' : '0' }}',
            isSubmitting: false,

            setTab(t) {
                this.activeTab = t;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', t);
                window.history.replaceState({}, '', url.toString());
            }
        }"
    >
        {{-- Tabs Navigation --}}
        <div class="flex items-center justify-between mb-4 overflow-x-auto pb-1">
            <div class="inline-flex h-auto p-1 bg-muted/80 rounded-lg shrink-0 gap-1">
                <button
                    type="button"
                    @click="setTab('theme-options')"
                    :class="activeTab === 'theme-options' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-paint-board class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.theme_options') }}</span>
                </button>
                <button
                    type="button"
                    @click="setTab('logo-favicon')"
                    :class="activeTab === 'logo-favicon' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-image-01 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.logo_favicon_title') }}</span>
                </button>
                <button
                    type="button"
                    @click="setTab('social-links')"
                    :class="activeTab === 'social-links' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-share-08 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.social_links_title') }}</span>
                </button>
                <button
                    type="button"
                    @click="setTab('pages')"
                    :class="activeTab === 'pages' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                    class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                >
                    <x-hugeicons-book-open-01 class="h-4 w-4 shrink-0" />
                    <span>{{ __('settings.pages_tab') }}</span>
                </button>
                {{-- Tabs declared by the active theme (config/settings_schema.json of the theme). --}}
                @foreach($themeTabs ?? [] as $themeTab)
                    <button
                        type="button"
                        @click="setTab(@js($themeTab['id']))"
                        :class="activeTab === @js($themeTab['id']) ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground'"
                        class="gap-2 px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md whitespace-nowrap transition-all flex items-center cursor-pointer"
                        data-theme-tab="{{ $themeTab['id'] }}"
                    >
                        <x-dynamic-component :component="'hugeicons-'.\App\Services\IconService::toHugeIcon($themeTab['icon'])" class="h-4 w-4 shrink-0" />
                        <span>{{ $themeTab['title'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- novalidate: fields live in tabs that are hidden while another is open, and the browser silently blocks
             the submit on an invalid hidden field. The server validates and the errors show under each field. --}}
        <form method="POST" action="/{{ $adminDir }}/settings/theme" novalidate @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Hidden SEO Index input --}}
            <input type="hidden" name="seo_index" :value="seoIndex" />

            {{-- Language of the site texts being edited (title, description, copyright). Theme options have no translations. --}}
            <input type="hidden" name="site_locale" value="{{ $siteLocale }}">

            {{-- Tab 1: Theme Options --}}
            <div x-show="activeTab === 'theme-options'" class="space-y-6">
                <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors" data-site-locale-switcher>
                    <div class="min-w-0">
                        <p class="text-sm font-medium">{{ __('settings.site_locale') }}</p>
                        <p class="text-xs text-muted-foreground">{{ __('settings.site_locale_help') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1 rounded-lg border bg-muted/40 p-1">
                        @foreach($siteLocales as $localeCode => $localeLabel)
                            <a
                                href="{{ route('settings.theme', ['locale' => $localeCode]) }}"
                                @class([
                                    'rounded-md px-2.5 py-1 text-xs font-medium transition-colors',
                                    'bg-background text-foreground shadow-xs' => $siteLocale === $localeCode,
                                    'text-muted-foreground hover:text-foreground' => $siteLocale !== $localeCode,
                                ])
                                @if($siteLocale === $localeCode) aria-current="true" @endif
                            >{{ $localeLabel }}@if($localeCode === $defaultSiteLocale) *@endif</a>
                        @endforeach
                    </div>
                </div>

                @if($isTranslating)
                    <x-ui.alert variant="info">
                        <x-hugeicons-translate class="size-4" />
                        <x-ui.alert-title>{{ __('settings.translating_title', ['locale' => $siteLocales[$siteLocale] ?? $siteLocale]) }}</x-ui.alert-title>
                        <x-ui.alert-description>{{ __('settings.translating_description') }}</x-ui.alert-description>
                    </x-ui.alert>
                @endif

                <x-ui.card>
                    <x-card-head
                        icon="paint-board"
                        :title="__('settings.theme_options_title')"
                        :description="__('settings.theme_options_description')" />
                    <x-ui.card-content class="space-y-6">
                        <div class="space-y-3">
                            <label for="site_title" class="text-sm font-medium text-foreground">
                                {{ __('settings.site_title') }}
                                <x-hugeicons-translate class="ml-1 inline h-3.5 w-3.5 text-muted-foreground" aria-label="{{ __('settings.translatable_field') }}" />
                            </label>
                            <x-ui.input
                                id="site_title"
                                name="site_title"
                                value="{{ $siteTitle }}"
                                placeholder="{{ $isTranslating ? ($siteTextDefaults['site_title'] ?? '') : __('settings.site_title_placeholder') }}" />
                        </div>

                        <div class="space-y-3">
                            <label for="site_description" class="text-sm font-medium text-foreground">
                                {{ __('settings.site_description') }}
                                <x-hugeicons-translate class="ml-1 inline h-3.5 w-3.5 text-muted-foreground" aria-label="{{ __('settings.translatable_field') }}" />
                            </label>
                            <x-ui.textarea
                                id="site_description"
                                name="site_description"
                                rows="3"
                                placeholder="{{ $isTranslating ? ($siteTextDefaults['site_description'] ?? '') : __('settings.site_description_placeholder') }}"
                                class="min-h-[100px]"
                            >{{ $siteDescription }}</x-ui.textarea>
                        </div>

                        <x-ui.alert variant="info">
                            <x-hugeicons-information-diamond class="size-4" />
                            <x-ui.alert-description class="text-sm">
                                {{ __('settings.meta_keywords_help') }}
                                <a
                                    href="https://yoast.com/meta-keywords"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-medium underline hover:text-foreground ml-1"
                                >
                                    https://yoast.com/meta-keywords
                                </a>
                            </x-ui.alert-description>
                        </x-ui.alert>

                        {{-- SEO Index Radio Group --}}
                        <div class="space-y-3">
                            <label class="text-sm font-medium text-foreground">
                                {{ __('settings.seo_index') }}
                            </label>
                            <div class="flex items-center space-x-6">
                                <x-ui.radio value="1" x-model="seoIndex" :label="__('settings.index')" />
                                <x-ui.radio value="0" x-model="seoIndex" :label="__('settings.no_index')" />
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.seo_index_help') }}
                            </p>
                        </div>

                        {{-- SEO OpenGraph Image (MediaPicker) --}}
                        <div class="space-y-3">
                            <label class="text-sm font-medium text-foreground">
                                {{ __('settings.seo_og_image') }}
                            </label>
                            <x-ui.media-image-input
                                name="seo_og_image"
                                :value="$seoOgImage"
                                trigger-text="{{ __('settings.select_image') }}" />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.seo_og_image_help') }}
                            </p>
                        </div>

                        {{-- Copyright --}}
                        <div class="space-y-3">
                            <label for="copyright" class="text-sm font-medium text-foreground">
                                {{ __('settings.copyright') }}
                                <x-hugeicons-translate class="ml-1 inline h-3.5 w-3.5 text-muted-foreground" aria-label="{{ __('settings.translatable_field') }}" />
                            </label>
                            <x-ui.input
                                id="copyright"
                                name="copyright"
                                value="{{ $copyright }}"
                                placeholder="{{ $isTranslating ? ($siteTextDefaults['copyright'] ?? '') : __('settings.copyright_placeholder') }}" />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.copyright_help') }}
                            </p>
                        </div>

                        {{-- Date Format (Combobox / Command) --}}
                        <div class="space-y-3">
                            <label for="date_format" class="text-sm font-medium text-foreground">
                                {{ __('settings.date_format') }}
                            </label>
                            <x-ui.combobox
                                name="date_format"
                                id="date_format"
                                :value="$dateFormat"
                                :options="$dateFormatOptions"
                                :searchable="false" />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.date_format_help') }}
                            </p>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Tab 2: Logo & Favicon (MediaPicker) --}}
            <div x-show="activeTab === 'logo-favicon'" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="image-01"
                        :title="__('settings.logo_favicon_title')"
                        :description="__('settings.logo_favicon_description')" />
                    <x-ui.card-content class="space-y-6">
                        {{-- Site Logo --}}
                        <div class="space-y-4 rounded-xl border p-4 bg-card/60">
                            <label class="text-sm font-medium text-foreground">
                                {{ __('settings.site_logo') }}
                            </label>
                            <div class="mt-2">
                                <x-ui.media-image-input
                                    name="site_logo"
                                    :value="$siteLogo"
                                    trigger-text="{{ __('settings.select_logo') }}" />
                            </div>
                        </div>

                        {{-- Favicon --}}
                        <div class="space-y-4 rounded-xl border p-4 bg-card/60">
                            <label class="text-sm font-medium text-foreground">
                                {{ __('settings.favicon') }}
                            </label>
                            <div class="mt-2">
                                <x-ui.media-image-input
                                    name="favicon"
                                    :value="$favicon"
                                    trigger-text="{{ __('settings.select_favicon') }}" />
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Tab 3: Social Links --}}
            <div x-show="activeTab === 'social-links'" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="share-08"
                        :title="__('settings.social_links_title')"
                        :description="__('settings.social_links_description')" />
                    <x-ui.card-content class="space-y-4">
                        <x-social-links-repeater
                            name="social_links"
                            :value="$socialLinks" />
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Panels of the active theme's tabs: one options section each, stored per theme (theme_options.{theme}.{field}). --}}
            @foreach($themeTabs ?? [] as $themeTab)
                <div x-show="activeTab === @js($themeTab['id'])" x-cloak class="space-y-6" data-theme-panel="{{ $themeTab['id'] }}">
                    <x-smart-form.section
                        :section="$themeTab['section']"
                        :values="$themeValues ?? []"
                        :errors="$errors ?? null" />
                </div>
            @endforeach
            {{-- Tab 4: Homepage Selector (Combobox / Command) --}}
            <div x-show="activeTab === 'pages'" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="bookopen01"
                        :title="__('settings.pages_title')"
                        :description="__('settings.pages_description')" />
                    <x-ui.card-content class="space-y-6">
                        <div class="space-y-3">
                            <label for="homepage_id" class="text-sm font-medium text-foreground">
                                {{ __('settings.homepage_select_label') }}
                            </label>
                            <x-ui.combobox
                                name="homepage_id"
                                id="homepage_id"
                                :value="$homepageId"
                                :options="$pagesOptions"
                                placeholder="{{ __('settings.homepage_select_placeholder') }}"
                                search-placeholder="{{ __('views.settings_theme.search_page') }}"
                                empty-text="{{ __('views.settings_theme.no_page_found') }}"
                                :searchable="true" />
                        </div>

                        <x-ui.alert variant="info">
                            <x-hugeicons-information-diamond class="size-4" />
                            <x-ui.alert-description class="text-sm">
                                {{ __('settings.homepage_select_help') }}
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Action Bar with Reactive Loading Button (ALWAYS aligned to left) --}}
            <div class="flex items-center justify-start gap-3 pt-4 border-t">
                <x-ui.button
                    type="submit"
                    ::loading="isSubmitting"
                    loading-text="{{ __('settings.saving') }}"
                >
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
