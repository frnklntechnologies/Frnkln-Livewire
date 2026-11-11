@props([
    'page',
    'registeredBlocks' => [],
    'lock' => null,
    'activeTheme' => 'default',
    'installedThemes' => [],
    'themeMode' => 'light',
    'themeManifest' => [],
    'theme' => [],
    'menuItems' => [],
    'footerMenuItems' => [],
    'breakingNews' => [],
    'sliders' => [],
    'categories' => [],
    'blogPosts' => [],
    'hasMediaManager' => false,
    'plugins' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $adminTitle = \Frnkln\Support\Helpers::adminTitle();
    $currentAppearance = request()->cookie('appearance', 'system');
    $isDarkServer = $currentAppearance === 'dark';

    $currentUserId = auth()->id();
    $lockData = is_object($lock) ? (array) $lock : ($lock ?: []);
    $isLockedByOther = !empty($lockData) && isset($lockData['user_id']) && (string) $lockData['user_id'] !== (string) $currentUserId;
    $lockedByName = $lockData['user_name'] ?? __('client.other_user');

    $heartbeatUrl = \Illuminate\Support\Facades\Route::has('edit-lock.heartbeat') ? route('edit-lock.heartbeat') : '';
    $releaseUrl = \Illuminate\Support\Facades\Route::has('edit-lock.release') ? route('edit-lock.release') : '';
    $takeoverUrl = \Illuminate\Support\Facades\Route::has('edit-lock.takeover') ? route('edit-lock.takeover') : '';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full{{ $isDarkServer ? ' dark' : '' }}" @if($isDarkServer) style="color-scheme: dark;" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @frnklnHead
    <x-client-i18n />
    {{-- Dark mode instant boot (matches x-layouts.app) --}}
    <script>
        (function() {
            var mode = localStorage.getItem('appearance') || localStorage.getItem('theme');
            if (!mode) {
                var cookieMatch = document.cookie.match(/(?:^|;\s*)appearance=([^;]+)/);
                if (cookieMatch) mode = cookieMatch[1];
            }
            mode = mode || 'system';
            var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = mode === 'dark' || (mode === 'system' && prefersDark);
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.documentElement.style.colorScheme = 'dark';
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>

    <title>{{ __('pages.builder.title') }}: {{ $page['title'] ?? '' }} — {{ $adminTitle }}</title>

    <x-favicon />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Outfit:400,500,600,700,800,900|Inter:400,500,600,700&display=swap" rel="stylesheet" />

    <x-critical-css />

    @livewireStyles
    @livewireScripts
    @frnklnAssets(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])
</head>
<body class="h-screen w-screen overflow-hidden font-sans antialiased bg-background text-foreground selection:bg-primary selection:text-primary-foreground">

    {{-- Global Toast Notifications --}}
    <x-ui.toast-group />

    {{-- Global Media Picker Modal --}}
    <x-ui.media-picker-modal id="builder-media-picker" />

    {{-- Main Visual Builder Application Root --}}
    <div
        x-ignore
        data-alpine-lazy="visualPageBuilder"
        x-data="visualPageBuilder({
            page: @js($page),
            currentUserId: @js($currentUserId),
            i18n: @js([
                'other_user' => __('client.other_user'),
                'builder_section_n' => __('client.builder_section_n'),
                'builder_copy_suffix' => __('client.builder_copy_suffix'),
                'builder_element_copied' => __('client.builder_element_copied'),
                'builder_element_cut' => __('client.builder_element_cut'),
                'builder_new_question' => __('client.builder_new_question'),
                'builder_new_answer' => __('client.builder_new_answer'),
                'builder_sample_quote' => __('client.builder_sample_quote'),
                'builder_sample_author' => __('client.builder_sample_author'),
                'builder_sample_role' => __('client.builder_sample_role'),
                'builder_new_quote' => __('client.builder_new_quote'),
                'builder_new_customer' => __('client.builder_new_customer'),
                'builder_feature_1' => __('client.builder_feature_1'),
                'builder_feature_2' => __('client.builder_feature_2'),
                'builder_feature_3' => __('client.builder_feature_3'),
                'builder_feature_4' => __('client.builder_feature_4'),
                'url_copied' => __('pages.builder.sidebar.url_copied'),
                'page_updated' => __('pages.flash_page_updated'),
                'save_failed' => __('pages.messages.save_failed'),
                'unavailable_theme_block' => __('pages.builder.unavailable.inactive_theme'),
                'unavailable_block' => __('pages.builder.unavailable.missing'),
            ]),
            registeredBlocks: @js(array_values($registeredBlocks)),
            sliders: @js($sliders ?? []),
            categories: @js($categories ?? []),
            blogPosts: @js($blogPosts ?? []),
            activeTheme: @js($activeTheme),
            installedThemes: @js((object) $installedThemes),
            themeMode: @js($themeMode),
            saveUrl: @js(route('pages.builder.update', $page['uuid'] ?? $page['id'])),
            blockPreviewUrl: @js(route('pages.builder.block_preview')),
            csrfToken: @js(csrf_token()),
            isLockedByOther: @js($isLockedByOther),
            lockedByName: @js($lockedByName),
            heartbeatUrl: @js($heartbeatUrl),
            releaseUrl: @js($releaseUrl),
            takeoverUrl: @js($takeoverUrl),
            categoryLabels: @js([
                'theme' => __('pages.builder.categories.theme'),
                'basic' => __('pages.builder.categories.basic'),
                'layout' => __('pages.builder.categories.layout'),
                'media' => __('pages.builder.categories.media'),
                'interactive' => __('pages.builder.categories.interactive'),
                'plugins' => __('pages.builder.categories.plugins'),
                'plugin' => __('pages.builder.categories.plugin'),
            ]),
            emptyCanvasPresets: @js([
                ['key' => '1', 'label' => __('pages.builder.empty_canvas.one_col'), 'sub' => __('pages.builder.empty_canvas.one_col_sub'), 'bars' => ['100%']],
                ['key' => '1/2+1/2', 'label' => __('pages.builder.empty_canvas.two_cols'), 'sub' => __('pages.builder.empty_canvas.two_cols_sub'), 'bars' => ['50%', '50%']],
                ['key' => '1/3+1/3+1/3', 'label' => __('pages.builder.empty_canvas.three_cols'), 'sub' => __('pages.builder.empty_canvas.three_cols_sub'), 'bars' => ['33.3%', '33.3%', '33.3%']],
                ['key' => '1/4+1/4+1/4+1/4', 'label' => __('pages.builder.empty_canvas.four_cols'), 'sub' => __('pages.builder.empty_canvas.four_cols_sub'), 'bars' => ['25%', '25%', '25%', '25%']],
                ['key' => '1/4+3/4', 'label' => __('pages.builder.empty_canvas.sidebar_content'), 'sub' => __('pages.builder.empty_canvas.sidebar_content_sub'), 'bars' => ['28%', '72%']],
                ['key' => '3/4+1/4', 'label' => __('pages.builder.empty_canvas.content_sidebar'), 'sub' => __('pages.builder.empty_canvas.content_sidebar_sub'), 'bars' => ['72%', '28%']],
            ])
        })"
        @keydown.window="handleKeydown($event)"
        class="h-screen w-screen flex flex-col bg-background text-foreground overflow-hidden font-sans antialiased"
    >
        {{-- Lock Takeover Banner --}}
        <template x-if="isLockedByOther">
            <div class="px-4 py-2 bg-amber-500/10 border-b border-amber-500/20 text-xs text-amber-600 dark:text-amber-400 flex items-center justify-between z-50 shrink-0">
                <span>
                    {{ __('pages.locked_by_user', ['user' => '__USER__']) }}
                </span>
                <div class="flex items-center gap-3">
                    <span class="font-semibold" x-text="'Editado por: ' + lockedByName"></span>
                    @if($takeoverUrl)
                        <button
                            type="button"
                            @click="forceTakeover()"
                            class="px-3 py-1 bg-amber-600 hover:bg-amber-500 text-white rounded font-semibold text-xs transition cursor-pointer"
                        >
                            {{ __('views.builder_index.take_over') }}
                        </button>
                    @endif
                </div>
            </div>
        </template>

        {{-- Topbar --}}
        @include('dashboard::pages.builder.partials.topbar')

        {{-- Main Workspace Body (Left Sidebar + Central Canvas + Right Floating Navigator) --}}
        <div class="flex-1 flex overflow-hidden min-h-0 relative">
            {{-- Left Sidebar --}}
            @include('dashboard::pages.builder.partials.sidebar')

            {{-- Central Canvas --}}
            @include('dashboard::pages.builder.partials.canvas')

            {{-- Right Floating Navigator --}}
            @include('dashboard::pages.builder.partials.navigator')
        </div>

        {{-- Revisions Dialog Modal (Standard <x-ui.dialog> Pattern) --}}
        <x-ui.dialog
            id="builder-revisions-dialog"
            x-model="revisionsModalOpen"
            max-width="sm:max-w-4xl"
            :title="__('revisions.title')"
            :description="__('revisions.description')"
        >
            <div class="max-h-[70vh] overflow-y-auto pr-1">
                <x-revisions-panel :entity-type="'page'" :entity-id="$page['uuid'] ?? $page['id']" />
            </div>
        </x-ui.dialog>

        {{-- Unsaved draft recovery (autosaved locally while editing) --}}
        <x-ui.dialog
            id="builder-draft-dialog"
            x-model="draft.available"
            max-width="sm:max-w-md"
            :show-close-button="false"
            :title="__('views.builder_index.recover_unsaved_changes')"
            :description="__('views.builder_index.we_found_a_local_draft_of')"
        >
            <p class="text-sm text-muted-foreground">
                {{ __('views.builder_index.last_draft') }}
                <span class="font-semibold text-foreground" x-text="draft.savedAt ? new Date(draft.savedAt).toLocaleString() : ''"></span>
            </p>
            <x-slot:footer>
                <button
                    type="button"
                    @click="discardDraft()"
                    class="h-9 px-4 rounded-lg border border-border text-sm font-semibold hover:bg-accent cursor-pointer"
                >
                    {{ __('views.builder_index.discard') }}
                </button>
                <x-ui.button type="button" @click="restoreDraft()">
                    {{ __('views.builder_index.recover_draft') }}
                </x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    </div>


</body>
</html>
