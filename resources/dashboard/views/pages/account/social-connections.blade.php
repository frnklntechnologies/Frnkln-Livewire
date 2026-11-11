@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $providers = $providers ?? [];
    $connectedCount = count(array_filter($providers, fn($p) => !empty($p['connected'])));
@endphp

<x-layouts.app
    :title="__('profile.social_title')"
    :breadcrumbs="[
        ['title' => __('profile.social_title'), 'href' => '/' . $adminDir . '/account/social-connections'],
    ]"
>
    <x-layouts.account current="social-connections">
        <div
            class="space-y-6"
            x-data="{
                confirmModalOpen: false,
                disconnectProvider: null,
                disconnectUrl: '',
                openDisconnect(provider) {
                    this.disconnectProvider = provider;
                    this.disconnectUrl = '/auth/' + provider.id + '/disconnect';
                    this.confirmModalOpen = true;
                }
            }"
        >
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="share-08"
                    title="{{ __('profile.social_title') }}"
                    description="{{ __('profile.social_description') }}"
                >
                    <x-slot:action>
                        @if(count($providers) > 0)
                            <x-ui.badge variant="outline">
                                {{ $connectedCount }} / {{ count($providers) }} {{ __('profile.social_connected_count') }}
                            </x-ui.badge>
                        @endif
                    </x-slot:action>
                </x-ui.card-head>

                <x-ui.card-content>
                    @if(count($providers) > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($providers as $provider)
                                @php
                                    $isConnected = !empty($provider['connected']);
                                    $id = $provider['id'];
                                    $name = $provider['name'];
                                @endphp

                                <div
                                    @class([
                                        'relative flex flex-col justify-between rounded-xl border p-5 transition-all duration-200 hover:border-primary/50 hover:shadow-xs',
                                        'border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/5' => $isConnected,
                                        'border-border bg-card' => !$isConnected,
                                    ])
                                >
                                    <div>
                                        {{-- Header: Brand Icon + Status Badge --}}
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-border/80 bg-background p-2.5 shadow-2xs">
                                                @if($id === 'google')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24">
                                                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.8-2.4 3.65v3.03h3.88c2.27-2.09 3.665-5.17 3.665-9.12z" />
                                                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.03c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.26v3.13C3.25 21.37 7.34 24 12 24z" />
                                                        <path fill="#FBBC05" d="M5.28 14.29c-.25-.72-.38-1.49-.38-2.29s.13-1.57.38-2.29V6.57H1.26C.46 8.16 0 9.98 0 12s.46 3.84 1.26 5.43l4.02-3.14z" />
                                                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.34 0 3.25 2.63 1.26 6.57l4.02 3.14c.95-2.83 3.6-4.96 6.72-4.96z" />
                                                    </svg>
                                                @elseif($id === 'facebook')
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="#1877F2">
                                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                                    </svg>
                                                @elseif($id === 'twitter' || $id === 'x')
                                                    <svg class="h-6 w-6 fill-foreground" viewBox="0 0 24 24">
                                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                                    </svg>
                                                @elseif($id === 'apple')
                                                    <svg class="h-6 w-6 fill-foreground" viewBox="0 0 24 24">
                                                        <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.61-.75 1.04-1.8 0.92-2.85-.9.04-2 .6-2.65 1.35-.56.63-.97 1.7-.84 2.73 1.01.08 2.06-.52 2.57-1.23" />
                                                    </svg>
                                                @else
                                                    <x-hugeicons-share-08 class="h-6 w-6 text-muted-foreground" />
                                                @endif
                                            </div>

                                            @if($isConnected)
                                                <x-ui.badge variant="success">
                                                    <x-hugeicons-checkmark-badge-01 />
                                                    <span>{{ __('profile.social_connected') }}</span>
                                                </x-ui.badge>
                                            @else
                                                <x-ui.badge variant="neutral">
                                                    <x-hugeicons-link-01 />
                                                    <span>{{ __('profile.social_not_connected') }}</span>
                                                </x-ui.badge>
                                            @endif
                                        </div>

                                        {{-- Body --}}
                                        <div class="mt-4 space-y-1">
                                            <h3 class="text-base font-semibold text-foreground">
                                                {{ $name }}
                                            </h3>
                                            <p class="text-xs sm:text-sm text-muted-foreground leading-relaxed">
                                                @if($isConnected)
                                                    {{ __('profile.social_connected_description', ['provider' => $name]) }}
                                                @else
                                                    {{ __('profile.social_connect_description', ['provider' => $name]) }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Actions --}}
                                    <div class="mt-5 pt-4 border-t border-border/60 flex items-center justify-end">
                                        @if($isConnected)
                                            <x-ui.button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="openDisconnect({{ json_encode($provider) }})"
                                                class="text-destructive hover:text-destructive hover:bg-destructive/10 border-destructive/30 hover:border-destructive/50"
                                            >
                                                <x-hugeicons-link-01 class="h-4 w-4" />
                                                <span>{{ __('profile.disconnect') }}</span>
                                            </x-ui.button>
                                        @else
                                            <a href="{{ route('social.redirect', $id) }}">
                                                <x-ui.button size="sm">
                                                    <x-hugeicons-link-01 class="h-4 w-4" />
                                                    <span>{{ __('profile.connect') }}</span>
                                                </x-ui.button>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center p-8 text-center border-2 border-dashed rounded-xl">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground mb-3">
                                <x-hugeicons-share-08 class="h-6 w-6" />
                            </div>
                            <h4 class="text-sm font-semibold text-foreground">
                                {{ __('profile.social_empty_title') }}
                            </h4>
                            <p class="text-xs text-muted-foreground mt-1 max-w-sm">
                                {{ __('profile.social_empty_description') }}
                            </p>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>

            {{-- Disconnect Confirmation Dialog --}}
            <x-ui.alert-dialog x-model="confirmModalOpen">
                <div class="space-y-3">
                    <h3 class="text-lg font-semibold leading-none tracking-tight">
                        <span x-text="@js(__('profile.confirm_disconnect_title', ['provider' => ''])) + (disconnectProvider ? disconnectProvider.name : '')"></span>
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        <span x-text="@js(__('profile.confirm_disconnect_description', ['provider' => '']))"></span>
                    </p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
                    <x-ui.button variant="outline" @click="confirmModalOpen = false">
                        {{ __('profile.cancel') }}
                    </x-ui.button>

                    <form :action="disconnectUrl" method="POST" class="inline" x-data="{ disconnecting: false }" @submit="disconnecting = true">
                        @csrf
                        <x-ui.button variant="destructive" type="submit" x-bind:loading="disconnecting" loadingText="Desconectando...">
                            {{ __('profile.disconnect') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.alert-dialog>
        </div>
    </x-layouts.account>
</x-layouts.app>
