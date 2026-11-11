@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('platform.cron.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => '/' . $adminDir . '/platform'],
        ['title' => __('platform.cron.title'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            copied: false,
            activeTab: 'cpanel',
            copyCommand() {
                navigator.clipboard.writeText('{{ addslashes($cronCommand) }}');
                this.copied = true;
                if (window.$toast) {
                    window.$toast.success('{{ __('platform.cron.copied') }}');
                }
                setTimeout(() => this.copied = false, 2000);
            }
        }"
        class="container py-6 px-4 mx-auto space-y-6"
    >
        <x-page-header
            :title="__('platform.cron.title')"
            :description="__('platform.cron.description')"
            :back-href="'/' . $adminDir . '/platform'"
        />

        {{-- Status Alert --}}
        @if($isCronRunning)
            <x-ui.alert variant="success">
                <x-hugeicons-tick-02 class="h-4 w-4" />
                <x-ui.alert-title>{{ __('platform.cron.active_title') }}</x-ui.alert-title>
                <x-ui.alert-description>{{ __('platform.cron.active_desc') }}</x-ui.alert-description>
            </x-ui.alert>
        @else
            <x-ui.alert variant="warning">
                <x-hugeicons-alert-02 class="h-4 w-4" />
                <x-ui.alert-title>{{ __('platform.cron.not_configured') }}</x-ui.alert-title>
                <x-ui.alert-description>{{ __('platform.cron.not_configured_desc') }}</x-ui.alert-description>
            </x-ui.alert>
        @endif

        {{-- Cron Command Box --}}
        <x-ui.card>
            <x-ui.card-content class="space-y-4">
                <x-heading
                    variant="xsmall"
                    :title="__('platform.cron.command_title')"
                    :description="__('platform.cron.command_desc')"
                />
                <div class="flex items-center space-x-2">
                    <div class="flex-1 bg-muted border py-2 px-3 rounded-md font-mono text-sm break-all">
                        {{ $cronCommand }}
                    </div>
                    <x-ui.button
                        type="button"
                        @click="copyCommand()"
                        variant="ghost"
                        size="icon"
                        class="shrink-0"
                    >
                        <x-hugeicons-tick-02 class="h-4 w-4 text-emerald-600" x-show="copied" />
                        <x-hugeicons-copy-01 class="h-4 w-4 text-muted-foreground" x-show="!copied" />
                    </x-ui.button>
                </div>
            </x-ui.card-content>
        </x-ui.card>

        {{-- Setup Instructions Tabs --}}
        <x-ui.card>
            <x-ui.card-content class="space-y-4">
                <x-heading
                    variant="xsmall"
                    :title="__('platform.cron.setup_title')"
                    :description="__('platform.cron.setup_desc')"
                />

                {{-- Tabs List --}}
                <div class="inline-flex h-9 items-center justify-center rounded-lg bg-muted p-1 text-muted-foreground">
                    <button
                        type="button"
                        @click="activeTab = 'cpanel'"
                        :class="activeTab === 'cpanel' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-sm font-medium transition-all cursor-pointer"
                    >
                        cPanel
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'plesk'"
                        :class="activeTab === 'plesk' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-sm font-medium transition-all cursor-pointer"
                    >
                        Plesk
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'directadmin'"
                        :class="activeTab === 'directadmin' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-sm font-medium transition-all cursor-pointer"
                    >
                        DirectAdmin
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'ssh'"
                        :class="activeTab === 'ssh' ? 'bg-background text-foreground shadow-xs' : 'hover:text-foreground'"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-sm font-medium transition-all cursor-pointer"
                    >
                        SSH/Terminal
                    </button>
                </div>

                <div class="space-y-4">
                    {{-- cPanel Content --}}
                    <div x-show="activeTab === 'cpanel'" class="space-y-4 border p-4 rounded-md mb-0">
                        <ol class="list-decimal list-outside pl-4 space-y-4 text-sm text-muted-foreground">
                            @foreach([1, 2, 3, 4, 5] as $i)
                                @if(\Illuminate\Support\Facades\Lang::has("platform.cron.cpanel_{$i}"))
                                    <li>{!! __("platform.cron.cpanel_{$i}") !!}</li>
                                @endif
                            @endforeach
                        </ol>
                    </div>

                    {{-- Plesk Content --}}
                    <div x-show="activeTab === 'plesk'" x-cloak class="space-y-4 border p-4 rounded-md mb-0">
                        <ol class="list-decimal list-outside pl-4 space-y-4 text-sm text-muted-foreground">
                            @foreach([1, 2, 3, 4, 5] as $i)
                                @if(\Illuminate\Support\Facades\Lang::has("platform.cron.plesk_{$i}"))
                                    <li>{!! __("platform.cron.plesk_{$i}") !!}</li>
                                @endif
                            @endforeach
                        </ol>
                    </div>

                    {{-- DirectAdmin Content --}}
                    <div x-show="activeTab === 'directadmin'" x-cloak class="space-y-4 border p-4 rounded-md mb-0">
                        <ol class="list-decimal list-outside pl-4 space-y-4 text-sm text-muted-foreground">
                            @foreach([1, 2, 3, 4, 5] as $i)
                                @if(\Illuminate\Support\Facades\Lang::has("platform.cron.directadmin_{$i}"))
                                    <li>{!! __("platform.cron.directadmin_{$i}") !!}</li>
                                @endif
                            @endforeach
                        </ol>
                    </div>

                    {{-- SSH Content --}}
                    <div x-show="activeTab === 'ssh'" x-cloak class="space-y-4 border p-4 rounded-md mb-0">
                        <ol class="list-decimal list-outside pl-4 space-y-4 text-sm text-muted-foreground">
                            @foreach([1, 2, 3, 4, 5] as $i)
                                @if(\Illuminate\Support\Facades\Lang::has("platform.cron.ssh_{$i}"))
                                    <li>{!! __("platform.cron.ssh_{$i}") !!}</li>
                                @endif
                            @endforeach
                        </ol>
                    </div>
                </div>
            </x-ui.card-content>
        </x-ui.card>

        <div class="flex items-center gap-2 text-sm text-muted-foreground bg-muted/50 border p-4 rounded-lg">
            <div class="shrink-0">
                <span class="flex h-5 w-5 items-center justify-center rounded-full border border-muted-foreground/30 text-xs text-muted-foreground">?</span>
            </div>
            <p>
                {{ __('platform.cron.help_text') }}
            </p>
        </div>
    </div>
</x-layouts.app>
