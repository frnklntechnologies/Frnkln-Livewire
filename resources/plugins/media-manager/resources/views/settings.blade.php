@props([
    'settings' => [],
    'server_max_upload_size' => '128M',
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $breadcrumbs = [
        ['title' => __('common.sidebar.settings'), 'href' => url("/{$adminDir}/settings")],
        ['title' => __('media::media.settings.title'), 'href' => '#'],
    ];

    $driver = old('driver', $settings['driver'] ?? 'local');
    $useOriginalName = (bool) old('use_original_name', $settings['use_original_name'] ?? true);
    $convertToUuid = (bool) old('convert_to_uuid', $settings['convert_to_uuid'] ?? false);
    $convertToWebp = (bool) old('convert_to_webp', $settings['convert_to_webp'] ?? false);
    $ownMediaOnly = (bool) old('own_media_only', $settings['own_media_only'] ?? false);
    $maxUploadSize = (int) old('max_upload_size', $settings['max_upload_size'] ?? 10);
    $customizePath = (bool) old('customize_path', $settings['customize_path'] ?? false);
    $uploadPath = old('upload_path', $settings['upload_path'] ?? 'storage');

    $thumbnailsEnabled = (bool) old('thumbnails_enabled', $settings['thumbnails_enabled'] ?? false);
    $thumbnailsSizes = old('thumbnails_sizes', $settings['thumbnails_sizes'] ?? [
        ['name' => 'Featured', 'width' => 565, 'height' => 375],
        ['name' => 'Medium', 'width' => 540, 'height' => 360],
        ['name' => 'Small', 'width' => 375, 'height' => 250],
    ]);
    if (is_string($thumbnailsSizes)) {
        $thumbnailsSizes = json_decode($thumbnailsSizes, true) ?: [];
    }
    $thumbnailsCropPosition = old('thumbnails_crop_position', $settings['thumbnails_crop_position'] ?? 'center');

    $chunkUploadEnabled = (bool) old('chunk_upload_enabled', $settings['chunk_upload_enabled'] ?? false);
    $chunkSizeMb = (int) old('chunk_size_mb', $settings['chunk_size_mb'] ?? 2);
    $chunkMaxFileSizeMb = (int) old('chunk_max_file_size_mb', $settings['chunk_max_file_size_mb'] ?? 500);
    $chunkRetentionHours = (int) old('chunk_retention_hours', $settings['chunk_retention_hours'] ?? 24);
    $serverMaxChunkMb = (int) ($settings['server_max_chunk_size_mb'] ?? 100);

    $drivers = [
        [
            'id' => 'local',
            'title' => __('media::media.settings.driver_local'),
            'description' => __('media::media.settings.driver_local_desc'),
            'icon' => 'database-01',
        ],
        [
            'id' => 's3',
            'title' => __('media::media.settings.driver_s3'),
            'description' => __('media::media.settings.driver_s3_desc'),
            'icon' => 'cloud',
            'logo' => 'amazon-s3',
        ],
        [
            'id' => 'wasabi',
            'title' => __('media::media.settings.driver_wasabi'),
            'description' => __('media::media.settings.driver_wasabi_desc'),
            'icon' => 'cloud',
            'logo' => 'wasabi',
        ],
        [
            'id' => 'r2',
            'title' => __('media::media.settings.driver_r2'),
            'description' => __('media::media.settings.driver_r2_desc'),
            'icon' => 'cloud',
            'logo' => 'cloudflare-r2',
        ],
        [
            'id' => 'do_spaces',
            'title' => __('media::media.settings.driver_do_spaces'),
            'description' => __('media::media.settings.driver_do_spaces_desc'),
            'icon' => 'cloud',
            'logo' => 'digitalocean-spaces',
        ],
        [
            'id' => 'bunny',
            'title' => __('media::media.settings.driver_bunny'),
            'description' => __('media::media.settings.driver_bunny_desc'),
            'icon' => 'cloud',
            'logo' => 'bunnycdn',
        ],
    ];

    // Brand logos (see resources/svg/storage/NOTICE.txt), rendered inline: trusted local files, sized via class.
    $driverLogo = function (?string $logo): ?string {
        $file = $logo ? \Frnkln\Support\Paths::plugins("media-manager/resources/svg/storage/{$logo}.svg") : null;
        if (! $file || ! is_file($file)) {
            return null;
        }

        $svg = trim((string) preg_replace('/<\?xml[^>]*>\s*/', '', (string) file_get_contents($file)));

        return preg_replace_callback('/<svg\b[^>]*>/', fn (array $tag): string => str_replace(
            '<svg',
            '<svg class="h-5 w-5" aria-hidden="true" focusable="false"',
            (string) preg_replace('/\s(width|height)="[^"]*"/', '', $tag[0]),
        ), $svg, 1);
    };
@endphp

<x-layouts.system-settings
    :breadcrumbs="$breadcrumbs"
    :title="__('media::media.settings.title')"
    :description="__('media::media.settings.description')"
>


    <div
        class="space-y-6"
        x-data="{
            driver: '{{ $driver }}',
            useOriginalName: {{ $useOriginalName ? 'true' : 'false' }},
            convertToUuid: {{ $convertToUuid ? 'true' : 'false' }},
            convertToWebp: {{ $convertToWebp ? 'true' : 'false' }},
            ownMediaOnly: {{ $ownMediaOnly ? 'true' : 'false' }},
            customizePath: {{ $customizePath ? 'true' : 'false' }},
            uploadPath: '{{ $uploadPath }}',
            maxUploadSize: {{ $maxUploadSize }},
            thumbnailsEnabled: {{ $thumbnailsEnabled ? 'true' : 'false' }},
            thumbnailsSizes: @js($thumbnailsSizes),
            thumbnailsCropPosition: '{{ $thumbnailsCropPosition }}',
            chunkUploadEnabled: {{ $chunkUploadEnabled ? 'true' : 'false' }},
            chunkSizeMb: {{ $chunkSizeMb }},
            chunkMaxFileSizeMb: {{ $chunkMaxFileSizeMb }},
            chunkRetentionHours: {{ $chunkRetentionHours }},
            showSecret: false,
            testingConnection: false,
            testStatus: null,
            testMessage: '',

            addThumbnailSize() {
                this.thumbnailsSizes.push({ name: 'Custom', width: 300, height: 200 });
            },
            removeThumbnailSize(index) {
                this.thumbnailsSizes.splice(index, 1);
            },
            testStorage() {
                this.testingConnection = true;
                this.testStatus = null;
                const form = document.getElementById('media-settings-form');
                const formData = new FormData(form);

                window.http.raw('{{ url("/{$adminDir}/settings/media/test") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    this.testingConnection = false;
                    this.testStatus = data.success ? 'success' : 'error';
                    this.testMessage = data.message || (data.success ? 'Conexão bem sucedida!' : 'Falha na conexão.');
                })
                .catch(err => {
                    this.testingConnection = false;
                    this.testStatus = 'error';
                    this.testMessage = 'Erro de comunicação ao testar conexão.';
                });
            }
        }"
    >
        <form id="media-settings-form" method="POST" action="{{ url("/{$adminDir}/settings/media") }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Hidden input for driver and serialized arrays --}}
            <input type="hidden" name="driver" :value="driver">
            <input type="hidden" name="thumbnails_sizes" :value="JSON.stringify(thumbnailsSizes)">

            {{-- 1. Storage Driver Selection Card --}}
            <x-ui.card>
                <x-card-head
                    icon="database-01"
                    :title="__('media::media.settings.storage_driver')"
                    :description="__('media::media.settings.storage_driver_desc')" />

                <x-ui.card-content class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($drivers as $d)
                            <div
                                @click="driver = '{{ $d['id'] }}'"
                                class="relative flex flex-col p-4 rounded-xl border transition-all cursor-pointer hover:bg-accent/40"
                                :class="driver === '{{ $d['id'] }}' ? 'bg-primary/5 border-primary ring-1 ring-primary/20 shadow-xs' : 'bg-card border-border/70 opacity-85 hover:opacity-100'"
                            >
                                <span x-show="driver === '{{ $d['id'] }}'" class="absolute top-3 right-3 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                    <x-hugeicons-tick-02 class="h-2.5 w-2.5 stroke-[3]" />
                                </span>

                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg mb-2.5 transition-transform"
                                    :class="driver === '{{ $d['id'] }}' ? 'bg-primary/10 text-primary scale-105' : 'bg-muted text-muted-foreground'"
                                >
                                    @if($logoSvg = $driverLogo($d['logo'] ?? null))
                                        {!! $logoSvg !!}
                                    @else
                                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($d['icon'])" class="h-4.5 w-4.5" />
                                    @endif
                                </div>

                                <span class="text-sm font-semibold text-foreground">
                                    {{ $d['title'] }}
                                </span>
                                <span class="text-xs text-muted-foreground mt-1 leading-snug">
                                    {{ $d['description'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- 2. Cloud Credentials Card (Visible when not local) --}}
            <div x-show="driver !== 'local'" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-card-head
                        icon="shield-01"
                        :title="__('media::media.settings.credentials_title')"
                        :description="__('media::media.settings.credentials_desc')"
                    >
                        <x-slot:action>
                            <x-ui.button variant="outline" size="sm" class="text-foreground"
                                type="button"
                                @click="testStorage()"
                                x-bind:disabled="testingConnection">
                                <x-hugeicons-plug class="h-3.5 w-3.5" x-bind:class="testingConnection ? 'animate-spin' : ''" />
                                <span x-text="testingConnection ? 'Testando...' : 'Testar Conexão'"></span>
                            </x-ui.button>
                        </x-slot:action>
                    </x-card-head>

                    <x-ui.card-content class="space-y-4">
                        {{-- Connection test feedback alert --}}
                        <template x-if="testStatus">
                            <div
                                class="p-3 rounded-xl border text-xs flex items-center gap-2"
                                :class="testStatus === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-500' : 'bg-destructive/10 border-destructive/20 text-destructive'"
                            >
                                <x-hugeicons-tick-02 class="h-4 w-4 shrink-0" x-show="testStatus === 'success'" />
                                <x-hugeicons-alert-02 class="h-4 w-4 shrink-0" x-show="testStatus === 'error'" />
                                <span x-text="testMessage"></span>
                            </div>
                        </template>

                        {{-- S3 Credentials --}}
                        <div x-show="driver === 's3'" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_key') }}</label>
                                    <x-ui.input name="s3_key" value="{{ $settings['s3_key'] ?? '' }}" placeholder="AKIAIOSFODNN7EXAMPLE" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_secret') }}</label>
                                    <x-ui.input name="s3_secret" type="password" value="{{ $settings['s3_secret'] ?? '' }}" placeholder="••••••••••••••••" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_bucket') }}</label>
                                    <x-ui.input name="s3_bucket" value="{{ $settings['s3_bucket'] ?? '' }}" placeholder="meu-bucket-s3" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_region') }}</label>
                                    <x-ui.input name="s3_region" value="{{ $settings['s3_region'] ?? 'us-east-1' }}" placeholder="us-east-1" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_endpoint') }}</label>
                                    <x-ui.input name="s3_endpoint" value="{{ $settings['s3_endpoint'] ?? '' }}" placeholder="https://s3.custom.endpoint.com" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.s3_url') }}</label>
                                    <x-ui.input name="s3_url" value="{{ $settings['s3_url'] ?? '' }}" placeholder="https://cdn.meudominio.com" class="w-full text-xs" />
                                </div>
                            </div>
                        </div>

                        {{-- Wasabi Credentials --}}
                        <div x-show="driver === 'wasabi'" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.wasabi_key') }}</label>
                                    <x-ui.input name="wasabi_key" value="{{ $settings['wasabi_key'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.wasabi_secret') }}</label>
                                    <x-ui.input name="wasabi_secret" type="password" value="{{ $settings['wasabi_secret'] ?? '' }}" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.wasabi_bucket') }}</label>
                                    <x-ui.input name="wasabi_bucket" value="{{ $settings['wasabi_bucket'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.wasabi_region') }}</label>
                                    <x-ui.input name="wasabi_region" value="{{ $settings['wasabi_region'] ?? 'us-east-1' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1 sm:col-span-2">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.wasabi_endpoint') }}</label>
                                    <x-ui.input name="wasabi_endpoint" value="{{ $settings['wasabi_endpoint'] ?? 'https://s3.wasabisys.com' }}" class="w-full text-xs" />
                                </div>
                            </div>
                        </div>

                        {{-- R2 Credentials --}}
                        <div x-show="driver === 'r2'" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.r2_key') }}</label>
                                    <x-ui.input name="r2_key" value="{{ $settings['r2_key'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.r2_secret') }}</label>
                                    <x-ui.input name="r2_secret" type="password" value="{{ $settings['r2_secret'] ?? '' }}" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.r2_bucket') }}</label>
                                    <x-ui.input name="r2_bucket" value="{{ $settings['r2_bucket'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.r2_account_id') }}</label>
                                    <x-ui.input name="r2_account_id" value="{{ $settings['r2_account_id'] ?? '' }}" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1 sm:col-span-2">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.r2_url') }}</label>
                                    <x-ui.input name="r2_url" value="{{ $settings['r2_url'] ?? '' }}" placeholder="https://pub-xxx.r2.dev" class="w-full text-xs" />
                                </div>
                            </div>
                        </div>

                        {{-- DO Spaces Credentials --}}
                        <div x-show="driver === 'do_spaces'" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.do_spaces_key') }}</label>
                                    <x-ui.input name="do_spaces_key" value="{{ $settings['do_spaces_key'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.do_spaces_secret') }}</label>
                                    <x-ui.input name="do_spaces_secret" type="password" value="{{ $settings['do_spaces_secret'] ?? '' }}" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.do_spaces_bucket') }}</label>
                                    <x-ui.input name="do_spaces_bucket" value="{{ $settings['do_spaces_bucket'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.do_spaces_region') }}</label>
                                    <x-ui.input name="do_spaces_region" value="{{ $settings['do_spaces_region'] ?? 'nyc3' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1 sm:col-span-2">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.do_spaces_endpoint') }}</label>
                                    <x-ui.input name="do_spaces_endpoint" value="{{ $settings['do_spaces_endpoint'] ?? 'https://nyc3.digitaloceanspaces.com' }}" class="w-full text-xs" />
                                </div>
                            </div>
                        </div>

                        {{-- BunnyCDN Credentials --}}
                        <div x-show="driver === 'bunny'" class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.bunny_key') }}</label>
                                    <x-ui.input name="bunny_key" value="{{ $settings['bunny_key'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.bunny_secret') }}</label>
                                    <x-ui.input name="bunny_secret" type="password" value="{{ $settings['bunny_secret'] ?? '' }}" class="w-full text-xs font-mono" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.bunny_bucket') }}</label>
                                    <x-ui.input name="bunny_bucket" value="{{ $settings['bunny_bucket'] ?? '' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.bunny_region') }}</label>
                                    <x-ui.input name="bunny_region" value="{{ $settings['bunny_region'] ?? 'de' }}" class="w-full text-xs" />
                                </div>
                                <div class="space-y-1 sm:col-span-2">
                                    <label class="text-xs font-medium text-foreground">{{ __('media::media.settings.bunny_url') }}</label>
                                    <x-ui.input name="bunny_url" value="{{ $settings['bunny_url'] ?? '' }}" placeholder="https://meu-app.b-cdn.net" class="w-full text-xs" />
                                </div>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- 3. General Options Card --}}
            <x-ui.card>
                <x-card-head
                    icon="sliders-horizontal"
                    :title="__('media::media.settings.general_settings')"
                    :description="__('media::media.settings.general_settings_desc')" />

                <x-ui.card-content class="space-y-4">
                    {{-- Use Original Name --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="use_original_name" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::media.settings.use_original_name') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::media.settings.use_original_name_desc') }}
                            </p>
                        </div>
                        <x-ui.switch id="use_original_name" name="use_original_name" x-model="useOriginalName" />
                    </div>

                    {{-- Convert to UUID --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="convert_to_uuid" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::media.settings.convert_to_uuid') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::media.settings.convert_to_uuid_desc') }}
                            </p>
                        </div>
                        <x-ui.switch id="convert_to_uuid" name="convert_to_uuid" x-model="convertToUuid" />
                    </div>

                    {{-- Convert to WebP --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="convert_to_webp" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::media.settings.convert_to_webp') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::media.settings.convert_to_webp_desc') }}
                            </p>
                        </div>
                        <x-ui.switch id="convert_to_webp" name="convert_to_webp" x-model="convertToWebp" />
                    </div>

                    {{-- Own Media Only --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="own_media_only" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::media.settings.own_media_only') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::media.settings.own_media_only_desc') }}
                            </p>
                        </div>
                        <x-ui.switch id="own_media_only" name="own_media_only" x-model="ownMediaOnly" />
                    </div>

                    {{-- Max Upload Size --}}
                    <div class="p-3.5 rounded-xl border bg-card/60 space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="max_upload_size" class="text-sm font-semibold text-foreground">
                                {{ __('media::media.settings.max_upload_size') }}
                            </label>
                            <x-ui.badge variant="primary" class="font-mono">
                                <span x-text="maxUploadSize"></span> MB
                            </x-ui.badge>
                        </div>
                        <x-ui.input
                            id="max_upload_size"
                            name="max_upload_size"
                            type="number"
                            min="1"
                            x-model="maxUploadSize"
                            class="w-full text-xs font-mono" />
                        <p class="text-[11px] text-muted-foreground">
                            {{ __('media::views.settings.server_max_limit') }} <strong>{{ $server_max_upload_size }}</strong>
                        </p>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- 4. Thumbnails Card --}}
            <x-ui.card>
                <x-card-head
                    icon="image-01"
                    :title="__('media::views.settings.thumbnails_title')"
                    :description="__('media::views.settings.thumbnails_description')" />

                <x-ui.card-content class="space-y-4">
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="thumbnails_enabled" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::views.settings.auto_thumbnails') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::views.settings.auto_thumbnails_description') }}
                            </p>
                        </div>
                        <x-ui.switch id="thumbnails_enabled" name="thumbnails_enabled" x-model="thumbnailsEnabled" />
                    </div>

                    <div x-show="thumbnailsEnabled" class="space-y-3 pt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-foreground">{{ __('media::views.settings.thumbnail_sizes') }}</span>
                            <x-ui.button variant="ghost" size="sm" class="text-primary"
                                type="button"
                                @click="addThumbnailSize()">
                                <x-hugeicons-add-01 class="h-3.5 w-3.5" />
                                <span>{{ __('media::views.settings.add_size') }}</span>
                            </x-ui.button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(size, sIndex) in thumbnailsSizes" :key="sIndex">
                                <div class="flex items-center gap-2 p-2.5 rounded-lg border bg-background">
                                    <div class="flex-1">
                                        <x-ui.input type="text" x-model="size.name" placeholder="{{ __('media::views.settings.name_e_g_medium') }}" class="w-full text-xs" />
                                    </div>
                                    <div class="w-24">
                                        <x-ui.input type="number" x-model="size.width" placeholder="{{ __('media::views.settings.width_px') }}" class="w-full text-xs font-mono" />
                                    </div>
                                    <span class="text-muted-foreground text-xs">×</span>
                                    <div class="w-24">
                                        <x-ui.input type="number" x-model="size.height" placeholder="{{ __('media::views.settings.height_px') }}" class="w-full text-xs font-mono" />
                                    </div>
                                    <x-ui.button variant="ghost-destructive" size="icon-sm"
                                        type="button"
                                        @click="removeThumbnailSize(sIndex)"
                                       
                                        data-tooltip="{{ __('Remover') }}" aria-label="{{ __('Remover') }}">
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </x-ui.button>
                                </div>
                            </template>
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- 5. Chunk Upload Card --}}
            <x-ui.card>
                <x-card-head
                    icon="layers-01"
                    :title="__('media::views.settings.chunk_upload_title')"
                    :description="__('media::views.settings.chunk_upload_description')" />

                <x-ui.card-content class="space-y-4">
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="chunk_upload_enabled" class="text-sm font-semibold cursor-pointer text-foreground">
                                {{ __('media::views.settings.enable_chunk_upload') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ __('media::views.settings.enable_chunk_upload_description') }}
                            </p>
                        </div>
                        <x-ui.switch id="chunk_upload_enabled" name="chunk_upload_enabled" x-model="chunkUploadEnabled" />
                    </div>

                    <div x-show="chunkUploadEnabled" class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">{{ __('media::views.settings.chunk_size') }}</label>
                            <x-ui.input
                                name="chunk_size_mb"
                                type="number"
                                min="1"
                                max="{{ $serverMaxChunkMb }}"
                                x-model="chunkSizeMb"
                                class="w-full text-xs font-mono" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">{{ __('media::views.settings.max_total_size') }}</label>
                            <x-ui.input
                                name="chunk_max_file_size_mb"
                                type="number"
                                min="10"
                                x-model="chunkMaxFileSizeMb"
                                class="w-full text-xs font-mono" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium text-foreground">{{ __('media::views.settings.partial_retention') }}</label>
                            <x-ui.input
                                name="chunk_retention_hours"
                                type="number"
                                min="1"
                                x-model="chunkRetentionHours"
                                class="w-full text-xs font-mono" />
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Submit Row --}}
            <div class="flex items-center justify-start">
                <x-ui.button type="submit">
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('media::media.settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
