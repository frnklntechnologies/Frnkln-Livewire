@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $rateLimitOptions = [
        ['value' => '30', 'label' => __('settings.rate_limit_30')],
        ['value' => '60', 'label' => __('settings.rate_limit_60')],
        ['value' => '120', 'label' => __('settings.rate_limit_120')],
        ['value' => '300', 'label' => __('settings.rate_limit_300')],
        ['value' => '1000', 'label' => __('settings.rate_limit_1000')],
    ];

    $expirationOptions = [
        ['value' => 'never', 'label' => __('settings.never_expires')],
        ['value' => '30_days', 'label' => __('settings.30_days')],
        ['value' => '60_days', 'label' => __('settings.60_days')],
        ['value' => '90_days', 'label' => __('settings.90_days')],
        ['value' => '1_year', 'label' => __('settings.1_year')],
    ];

    $appUrl = url('/');
    $initialKeyData = session('new_api_key');
@endphp

<x-layouts.system-settings
    current="api"
    :title="__('settings.api_settings_title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.settings'), 'href' => url('/' . $adminDir . '/settings')],
        ['title' => __('settings.api_settings_title'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            apiEnabled: {{ $enabled ? 'true' : 'false' }},
            isSubmitting: false,
            showCreateDialog: false,
            isCreatingKey: false,
            createKeyScopes: ['*'],
            allAvailableScopeIds: {{ json_encode(array_values(array_filter(array_column($availableScopes, 'id'), fn ($id) => $id !== '*'))) }},
            keyToDelete: null,
            confirmDeleteOpen: false,
            isDeleting: false,
            createdKeyData: {{ $initialKeyData ? json_encode($initialKeyData) : 'null' }},
            tokenCopied: false,
            prefixCopiedId: null,
            isTesting: false,
            testResult: { status: 'idle', message: '' },
            activeTab: 'curl',

            copyTokenToClipboard(tokenText, keyId = null) {
                if (!tokenText) return;
                navigator.clipboard.writeText(tokenText);
                if (keyId !== null) {
                    this.prefixCopiedId = keyId;
                    setTimeout(() => this.prefixCopiedId = null, 2000);
                } else {
                    this.tokenCopied = true;
                    setTimeout(() => this.tokenCopied = false, 2000);
                }
                if (window.$toast) {
                    window.$toast.success('{{ __('settings.api_key_copied') }}');
                }
            },

            isScopeChecked(scopeId) {
                if (scopeId === '*') {
                    return this.createKeyScopes.includes('*');
                }
                return this.createKeyScopes.includes('*') || this.createKeyScopes.includes(scopeId);
            },

            handleScopeToggle(scopeId, checked) {
                if (scopeId === '*') {
                    this.createKeyScopes = checked ? ['*'] : [];
                    return;
                }

                if (this.createKeyScopes.includes('*')) {
                    let expanded = [...this.allAvailableScopeIds];
                    if (!checked) {
                        expanded = expanded.filter(s => s !== scopeId);
                    }
                    this.createKeyScopes = expanded;
                    return;
                }

                let next = this.createKeyScopes.filter(s => s !== '*');
                if (checked) {
                    if (!next.includes(scopeId)) {
                        next.push(scopeId);
                    }
                } else {
                    next = next.filter(s => s !== scopeId);
                }

                const allSelected = this.allAvailableScopeIds.length > 0 &&
                    this.allAvailableScopeIds.every(id => next.includes(id));

                this.createKeyScopes = allSelected ? ['*'] : next;
            },

            get curlSnippet() {
                const sampleToken = this.createdKeyData?.token || 'frk_live_xxxxxxxxxxxxxxxxxxxxxxxx';
                return `curl -X GET &quot;{{ $appUrl }}/api/v1/pages&quot; \\\n  -H &quot;Accept: application/json&quot; \\\n  -H &quot;Authorization: Bearer ${sampleToken}&quot;`;
            },

            get jsSnippet() {
                const sampleToken = this.createdKeyData?.token || 'frk_live_xxxxxxxxxxxxxxxxxxxxxxxx';
                return `window.http.raw(&quot;{{ $appUrl }}/api/v1/pages&quot;, {\n    method: &quot;GET&quot;,\n    headers: {\n        &quot;Accept&quot;: &quot;application/json&quot;,\n        &quot;Authorization&quot;: &quot;Bearer ${sampleToken}&quot;\n    }\n})\n.then(response => response.json())\n.then(data => console.log(data));`;
            },

            get pythonSnippet() {
                const sampleToken = this.createdKeyData?.token || 'frk_live_xxxxxxxxxxxxxxxxxxxxxxxx';
                return `import requests\n\nurl = &quot;{{ $appUrl }}/api/v1/pages&quot;\nheaders = {\n    &quot;Accept&quot;: &quot;application/json&quot;,\n    &quot;Authorization&quot;: &quot;Bearer ${sampleToken}&quot;\n}\n\nresponse = requests.get(url, headers=headers)\nprint(response.json())`;
            },

            get phpSnippet() {
                const sampleToken = this.createdKeyData?.token || 'frk_live_xxxxxxxxxxxxxxxxxxxxxxxx';
                return `&lt;?php\n\nuse Illuminate\\Support\\Facades\\Http;\n\n$response = Http::acceptJson()\n    ->withToken(&quot;${sampleToken}&quot;)\n    ->get(&quot;{{ $appUrl }}/api/v1/pages&quot;);\n\nif ($response->successful()) {\n    dd($response->json());\n}`;
            },

            async testConnection() {
                this.isTesting = true;
                this.testResult = { status: 'idle', message: '' };
                try {
                    const headers = {
                        'Accept': 'application/json',
                    };
                    if (this.createdKeyData && this.createdKeyData.token) {
                        headers['Authorization'] = 'Bearer ' + this.createdKeyData.token;
                    }

                    const res = await window.http.raw('{{ $appUrl }}/api/v1/ping', { headers });
                    const json = await res.json().catch(() => null);

                    if (res.ok) {
                        const message = (json?.authenticated && json?.authenticated_as)
                            ? '{{ __('settings.connection_success') }} (' + json.authenticated_as + ' - v' + (json.version || '1.0') + ')'
                            : '{{ __('settings.connection_success') }} (v' + (json?.version || '1.0') + ')';

                        this.testResult = {
                            status: 'success',
                            message: message,
                        };
                        if (window.$toast) window.$toast.success('{{ __('settings.connection_success') }}');
                    } else {
                        const errorMessage = json?.error?.message || json?.message || ('HTTP ' + res.status + ': ' + res.statusText);
                        this.testResult = {
                            status: 'error',
                            message: errorMessage,
                        };
                        if (window.$toast) window.$toast.error(errorMessage);
                    }
                } catch (err) {
                    const errorMessage = err?.message || '{{ __('settings.connection_error') }}';
                    this.testResult = {
                        status: 'error',
                        message: errorMessage,
                    };
                    if (window.$toast) window.$toast.error(errorMessage);
                } finally {
                    this.isTesting = false;
                }
            }
        }"
        class="space-y-6"
    >
        {{-- Hidden Delete Form for Key Revocation --}}
        <form
            method="POST"
            data-ajax-refresh
            :action="'/{{ $adminDir }}/settings/api/keys/' + (keyToDelete ? keyToDelete.id : '')"
            x-ref="deleteKeyForm"
            class="hidden"
        >
            @csrf
            @method('DELETE')
        </form>

        {{-- Global Configuration Card (Exact CAPTCHA Reference Standard) --}}
        <form method="POST" action="/{{ $adminDir }}/settings/api" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            <input type="hidden" name="enabled" :value="apiEnabled ? '1' : '0'">

            <x-ui.card>
                <x-ui.card-content class="p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-0">
                        <div class="flex items-center gap-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <x-hugeicons-api class="h-5 w-5" />
                            </div>
                            <div>
                                <x-ui.label for="api_enabled" class="text-base font-medium cursor-pointer">
                                    {{ __('settings.enable_api_access') }}
                                </x-ui.label>
                                <p class="text-sm text-muted-foreground">
                                    <span x-show="apiEnabled">{{ __('settings.security_settings_desc') }}</span>
                                    <span x-show="!apiEnabled" x-cloak>{{ __('settings.api_warning_desc') }}</span>
                                </p>
                            </div>
                        </div>
                        <x-ui.switch
                            id="api_enabled"
                            x-model="apiEnabled"
                        />
                    </div>

                    <div x-show="apiEnabled" x-cloak class="space-y-4 pt-4 border-t border-border/60 mt-5">
                        <div class="space-y-2 w-full">
                            <x-ui.label for="default_rate_limit" class="text-sm font-medium">{{ __('settings.default_rate_limit') }}</x-ui.label>
                            <x-ui.combobox
                                id="default_rate_limit"
                                name="default_rate_limit"
                                :value="(string)$defaultRateLimit"
                                :options="$rateLimitOptions"
                                :searchable="false"
                                class="w-full"
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ __('settings.default_rate_limit_help') }}
                            </p>
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            <div class="flex justify-start">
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

        {{-- API Keys Management Card (Exact Standards Parity) --}}
        <div x-show="apiEnabled" x-cloak class="space-y-6">
            <x-ui.card>
                <x-ui.card-head
                    icon="key-01"
                    :title="__('settings.api_keys')"
                    :description="__('settings.api_keys_desc')"
                >
                    <x-slot:actions>
                        <x-ui.button type="button" @click="showCreateDialog = true">
                            <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                            <span>{{ __('settings.create_api_key') }}</span>
                        </x-ui.button>
                    </x-slot:actions>
                </x-ui.card-head>
                <x-ui.card-content class="space-y-4">
                    @if(count($apiKeys) === 0)
                        <div class="flex flex-col items-center justify-center py-12 px-4 text-center rounded-xl border border-dashed bg-accent/10">
                            <div class="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary mb-3">
                                <x-hugeicons-key-01 class="h-6 w-6" />
                            </div>
                            <h3 class="text-base font-medium">{{ __('settings.no_keys_found') }}</h3>
                            <p class="text-sm text-muted-foreground max-w-sm mt-1 mb-4">
                                {{ __('settings.no_keys_desc') }}
                            </p>
                            <x-ui.button type="button" @click="showCreateDialog = true">
                                <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                                <span>{{ __('settings.create_api_key') }}</span>
                            </x-ui.button>
                        </div>
                    @else
                        <div class="rounded-xl border overflow-hidden">
                            <table class="w-full caption-bottom text-sm border-collapse">
                                <thead class="[&_tr]:border-b">
                                    <tr class="border-b transition-colors hover:bg-muted/50">
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.key_name') }}</th>
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.api_key') }}</th>
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.scopes') }}</th>
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.last_used') }}</th>
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.expiration') }}</th>
                                        <th class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.status') }}</th>
                                        <th class="h-10 px-4 text-right align-middle text-xs font-medium text-muted-foreground whitespace-nowrap">{{ __('settings.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="[&_tr:last-child]:border-0">
                                    @foreach($apiKeys as $key)
                                        @php
                                            $isExpired = !empty($key['is_expired']);
                                            $isActive = !empty($key['is_active']);
                                        @endphp
                                        <tr class="border-b transition-colors hover:bg-muted/50">
                                            <td class="p-4 align-middle font-medium">
                                                <div>
                                                    <p class="text-sm font-semibold text-foreground">{{ $key['name'] }}</p>
                                                    @if(!empty($key['created_by']))
                                                        <p class="text-xs text-muted-foreground">{{ $key['created_by'] }}</p>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="p-4 align-middle">
                                                <div class="flex items-center gap-1.5 font-mono text-xs text-muted-foreground">
                                                    <span>{{ $key['key_prefix'] }}</span>
                                                    <x-ui.button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        class="w-6"
                                                        data-tooltip="{{ __('settings.copy_key') }}" aria-label="{{ __('settings.copy_key') }}"
                                                        @click="copyTokenToClipboard('{{ $key['key_prefix'] }}', {{ $key['id'] }})"
                                                    >
                                                        <template x-if="prefixCopiedId === {{ $key['id'] }}">
                                                            <x-hugeicons-tick-02 class="h-3 w-3 text-emerald-500" />
                                                        </template>
                                                        <template x-if="prefixCopiedId !== {{ $key['id'] }}">
                                                            <x-hugeicons-copy-01 class="h-3 w-3" />
                                                        </template>
                                                    </x-ui.button>
                                                </div>
                                            </td>
                                            <td class="p-4 align-middle">
                                                <div class="flex flex-wrap gap-1 max-w-xs">
                                                    @if(in_array('*', $key['scopes'] ?? []))
                                                        <x-ui.badge variant="outline">{{ __('settings.all_scopes') }}</x-ui.badge>
                                                    @else
                                                        @foreach(array_slice($key['scopes'] ?? [], 0, 2) as $scope)
                                                            <x-ui.badge variant="secondary">
                                                                {{ $scope }}
                                                            </x-ui.badge>
                                                        @endforeach
                                                        @if(count($key['scopes'] ?? []) > 2)
                                                            <x-ui.badge variant="outline">
                                                                +{{ count($key['scopes']) - 2 }}
                                                            </x-ui.badge>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="p-4 align-middle text-xs text-muted-foreground">
                                                @if(!empty($key['last_used_at']))
                                                    <div>
                                                        <p>{{ \Carbon\Carbon::parse($key['last_used_at'])->format('d/m/Y') }}</p>
                                                        @if(!empty($key['last_used_ip']))
                                                            <p class="font-mono text-[10px]">{{ $key['last_used_ip'] }}</p>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span>{{ __('settings.never_used') }}</span>
                                                @endif
                                            </td>
                                            <td class="p-4 align-middle text-xs">
                                                @if($isExpired)
                                                    <x-ui.badge variant="destructive">{{ __('settings.expired') }}</x-ui.badge>
                                                @elseif(!empty($key['expires_at']))
                                                    <span class="text-muted-foreground">
                                                        {{ \Carbon\Carbon::parse($key['expires_at'])->format('d/m/Y') }}
                                                    </span>
                                                @else
                                                    <span class="text-muted-foreground">
                                                        {{ __('settings.never_expires') }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="p-4 align-middle">
                                                <div class="flex items-center gap-2">
                                                    <form method="POST" action="/{{ $adminDir }}/settings/api/keys/{{ $key['id'] }}/toggle" class="inline" data-ajax-refresh>
                                                        @csrf
                                                        @method('PATCH')
                                                        <x-ui.switch
                                                            :checked="$isActive && !$isExpired"
                                                            :disabled="$isExpired"
                                                            @change="$el.closest('form').submit()"
                                                        />
                                                    </form>
                                                    <x-ui.badge :variant="$isActive && !$isExpired ? 'success' : 'outline'">
                                                        {{ $isActive && !$isExpired ? __('settings.active') : __('settings.inactive') }}
                                                    </x-ui.badge>
                                                </div>
                                            </td>
                                            <td class="p-4 align-middle text-right">
                                                <x-ui.button
                                                    type="button"
                                                    variant="destructive"
                                                    size="sm"
                                                    @click="keyToDelete = {{ json_encode($key) }}; confirmDeleteOpen = true"
                                                    data-tooltip="{{ __('settings.revoke_key') }}" aria-label="{{ __('settings.revoke_key') }}"
                                                >
                                                    <x-hugeicons-circle-lock-minus-01 class="h-4 w-4" />
                                                </x-ui.button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>

            {{-- Quickstart & Documentation Card (Exact Standards Parity) --}}
            <x-ui.card>
                <x-ui.card-head
                    icon="code"
                    :title="__('settings.interactive_quickstart')"
                    :description="__('settings.interactive_quickstart_desc')"
                />
                <x-ui.card-content class="space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-3 pb-2 border-b">
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="info">REST API v1</x-ui.badge>
                            <x-ui.badge variant="outline">HTTPS / JSON</x-ui.badge>
                        </div>
                        <x-ui.button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="testConnection()"
                            ::loading="isTesting"
                            loading-text="{{ __('settings.testing_connection') }}"
                        >
                            <x-hugeicons-activity class="mr-1.5 h-3.5 w-3.5 text-primary" />
                            <span>{{ __('settings.test_connection') }}</span>
                        </x-ui.button>
                    </div>

                    <div x-show="testResult.status !== 'idle'" x-cloak>
                        <x-ui.alert x-bind:variant="testResult.status === 'success' ? 'success' : 'destructive'">
                            <x-hugeicons-information-circle class="h-4 w-4" />
                            <x-ui.alert-title x-text="testResult.status === 'success' ? '{{ __('settings.connection_success') }}' : '{{ __('settings.connection_error') }}'"></x-ui.alert-title>
                            <x-ui.alert-description x-text="testResult.message"></x-ui.alert-description>
                        </x-ui.alert>
                    </div>

                    <div class="w-full space-y-4">
                        <div class="inline-flex h-9 items-center justify-center rounded-lg bg-muted p-1 text-muted-foreground">
                            <button
                                type="button"
                                @click="activeTab = 'curl'"
                                :class="activeTab === 'curl' ? 'bg-background text-foreground shadow-xs font-medium' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs transition-all cursor-pointer"
                            >
                                cURL
                            </button>
                            <button
                                type="button"
                                @click="activeTab = 'js'"
                                :class="activeTab === 'js' ? 'bg-background text-foreground shadow-xs font-medium' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs transition-all cursor-pointer"
                            >
                                JavaScript (Fetch)
                            </button>
                            <button
                                type="button"
                                @click="activeTab = 'python'"
                                :class="activeTab === 'python' ? 'bg-background text-foreground shadow-xs font-medium' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs transition-all cursor-pointer"
                            >
                                Python
                            </button>
                            <button
                                type="button"
                                @click="activeTab = 'php'"
                                :class="activeTab === 'php' ? 'bg-background text-foreground shadow-xs font-medium' : 'hover:text-foreground'"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1 text-xs transition-all cursor-pointer"
                            >
                                PHP (Laravel)
                            </button>
                        </div>

                        {{-- cURL Tab Content --}}
                        <div x-show="activeTab === 'curl'" class="relative rounded-xl bg-muted border p-4">
                            <pre class="text-xs font-mono whitespace-pre-wrap text-muted-foreground overflow-x-auto" x-text="curlSnippet"></pre>
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute top-2 right-2 w-7"
                                @click="copyTokenToClipboard(curlSnippet)"
                                data-tooltip="{{ __('settings.copy_key') }}" aria-label="{{ __('settings.copy_key') }}"
                            >
                                <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>

                        {{-- JS Tab Content --}}
                        <div x-show="activeTab === 'js'" x-cloak class="relative rounded-xl bg-muted border p-4">
                            <pre class="text-xs font-mono whitespace-pre-wrap text-muted-foreground overflow-x-auto" x-text="jsSnippet"></pre>
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute top-2 right-2 w-7"
                                @click="copyTokenToClipboard(jsSnippet)"
                                data-tooltip="{{ __('settings.copy_key') }}" aria-label="{{ __('settings.copy_key') }}"
                            >
                                <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>

                        {{-- Python Tab Content --}}
                        <div x-show="activeTab === 'python'" x-cloak class="relative rounded-xl bg-muted border p-4">
                            <pre class="text-xs font-mono whitespace-pre-wrap text-muted-foreground overflow-x-auto" x-text="pythonSnippet"></pre>
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute top-2 right-2 w-7"
                                @click="copyTokenToClipboard(pythonSnippet)"
                                data-tooltip="{{ __('settings.copy_key') }}" aria-label="{{ __('settings.copy_key') }}"
                            >
                                <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>

                        {{-- PHP / Laravel Tab Content --}}
                        <div x-show="activeTab === 'php'" x-cloak class="relative rounded-xl bg-muted border p-4">
                            <pre class="text-xs font-mono whitespace-pre-wrap text-muted-foreground overflow-x-auto" x-text="phpSnippet"></pre>
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute top-2 right-2 w-7"
                                @click="copyTokenToClipboard(phpSnippet)"
                                data-tooltip="{{ __('settings.copy_key') }}" aria-label="{{ __('settings.copy_key') }}"
                            >
                                <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>
        </div>

        {{-- Create API Key Drawer (Exact Standards Parity) --}}
        <x-ui.drawer
            open="showCreateDialog"
            :title="__('settings.create_api_key')"
            :description="__('settings.api_keys_desc')"
            max-width="sm:max-w-xl md:max-w-2xl"
        >
            <form
                method="POST"
                action="/{{ $adminDir }}/settings/api/keys"
                data-ajax-refresh
                @submit="isCreatingKey = true"
                class="flex flex-col flex-1 min-h-0 overflow-hidden"
            >
                @csrf

                {{-- Hidden dynamic scope inputs --}}
                <template x-for="sc in createKeyScopes" :key="sc">
                    <input type="hidden" name="scopes[]" :value="sc">
                </template>

                <div class="space-y-4 px-6 py-5 overflow-y-auto flex-1">
                    <div class="space-y-2">
                        <x-ui.label for="key_name" class="text-xs font-medium">{{ __('settings.key_name') }}</x-ui.label>
                        <x-ui.input
                            id="key_name"
                            name="name"
                            required
                            placeholder="{{ __('settings.key_name_placeholder') }}"
                        />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <x-ui.label for="key_expiration" class="text-xs font-medium">{{ __('settings.expiration') }}</x-ui.label>
                            <x-ui.combobox
                                id="key_expiration"
                                name="expiration"
                                value="never"
                                :options="$expirationOptions"
                                :searchable="false"
                                class="w-full"
                            />
                        </div>

                        <div class="space-y-2">
                            <x-ui.label for="rate_limit_override" class="text-xs font-medium">{{ __('settings.rate_limit_override') }}</x-ui.label>
                            <x-ui.input
                                id="rate_limit_override"
                                name="rate_limit"
                                type="number"
                                min="1"
                                max="5000"
                                placeholder="{{ __('settings.default_placeholder', ['value' => $defaultRateLimit]) }}"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <x-ui.label for="allowed_ips" class="text-xs font-medium">{{ __('settings.ip_whitelist') }}</x-ui.label>
                        <x-ui.tags-input
                            name="allowed_ips"
                            placeholder="{{ __('settings.ip_whitelist_placeholder') }}"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{ __('settings.ip_whitelist_help') }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <x-ui.label class="text-xs font-medium">{{ __('settings.scopes') }}</x-ui.label>
                        <div class="rounded-xl border p-3.5 space-y-3 max-h-96 overflow-y-auto">
                            @foreach($availableScopes as $scope)
                                <div class="flex items-start">
                                    <x-ui.checkbox
                                        id="scope-{{ $scope['id'] }}"
                                        value="{{ $scope['id'] }}"
                                        :label="$scope['name']"
                                        :description="$scope['description']"
                                        x-bind:checked="isScopeChecked('{{ $scope['id'] }}')"
                                        @change="handleScopeToggle('{{ $scope['id'] }}', $el.checked)"
                                        container-class="w-full"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="border-t border-border/70 bg-card/50 flex items-center justify-end gap-2 px-6 py-3.5">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="showCreateDialog = false"
                    >
                        {{ __('settings.cancel') }}
                    </x-ui.button>
                    <x-ui.button
                        type="submit"
                        ::loading="isCreatingKey"
                        loading-text="{{ __('settings.creating') }}"
                    >
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('settings.create_key') }}</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.drawer>

        {{-- Secret Key Generated Drawer (One-Time Display - Exact Standards Parity) --}}
        <x-ui.drawer
            open="createdKeyData !== null"
            close-action="createdKeyData = null"
            max-width="sm:max-w-xl"
        >
            <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                <div class="border-b border-border/70 bg-card flex shrink-0 flex-col gap-1 px-5 sm:px-6 py-3.5 sm:py-4 text-left pr-12">
                    <h3 class="flex items-center gap-2 text-base font-bold text-primary">
                        <x-hugeicons-tick-02 class="h-5 w-5 text-emerald-500" />
                        <span>{{ __('settings.key_created_title') }}</span>
                    </h3>
                    <p class="text-muted-foreground text-xs" x-text="createdKeyData?.name"></p>
                </div>

                <div class="space-y-4 px-6 py-5 overflow-y-auto flex-1">
                    <x-ui.alert variant="warning">
                        <x-hugeicons-alert-02 class="h-4 w-4" />
                        <x-ui.alert-title>{{ __('settings.warning') }}</x-ui.alert-title>
                        <x-ui.alert-description>
                            {{ __('settings.key_created_warning') }}
                        </x-ui.alert-description>
                    </x-ui.alert>

                    <div class="space-y-1.5">
                        <x-ui.label class="text-xs font-medium">{{ __('settings.api_key') }}</x-ui.label>
                        <div class="relative">
                            <x-ui.input
                                readonly
                                x-bind:value="createdKeyData?.token || ''"
                                class="font-mono text-xs pr-10 bg-muted/60 select-all"
                            />
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="absolute right-0 top-0 h-full"
                                @click="copyTokenToClipboard(createdKeyData?.token || '')"
                            >
                                <template x-if="tokenCopied">
                                    <x-hugeicons-tick-02 class="h-4 w-4 text-emerald-500" />
                                </template>
                                <template x-if="!tokenCopied">
                                    <x-hugeicons-copy-01 class="h-4 w-4" />
                                </template>
                            </x-ui.button>
                        </div>
                    </div>
                </div>

                <div class="border-t border-border/70 bg-card/50 flex items-center justify-end px-6 py-3.5">
                    <x-ui.button type="button" @click="createdKeyData = null">
                        {{ __('settings.done') }}
                    </x-ui.button>
                </div>
            </div>
        </x-ui.drawer>

        {{-- Revoke Key Confirmation Modal Dialog (Exact Standards Parity) --}}
        <x-ui.alert-dialog x-model="confirmDeleteOpen">
            <div class="space-y-4">
                <div class="flex items-center gap-2 text-destructive">
                    <x-hugeicons-delete-02 class="h-5 w-5 shrink-0" />
                    <h3 class="text-base font-semibold text-foreground">{{ __('settings.revoke_key') }}</h3>
                </div>

                <p class="text-sm text-muted-foreground leading-relaxed">
                    <span>{{ __('settings.revoke_key_confirm_prefix') }}</span>
                    <strong class="text-foreground font-semibold" x-text="'&quot;' + (keyToDelete?.name || '') + '&quot;?'"></strong>
                </p>

                <x-ui.alert variant="destructive">
                    <x-hugeicons-alert-02 class="h-4 w-4" />
                    <x-ui.alert-description>
                        {{ __('settings.revoke_key_warning') }}
                    </x-ui.alert-description>
                </x-ui.alert>
            </div>

            <x-slot:footer>
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="confirmDeleteOpen = false"
                >
                    {{ __('settings.cancel') }}
                </x-ui.button>
                <x-ui.button
                    type="button"
                    variant="destructive"
                    @click="isDeleting = true; $refs.deleteKeyForm.submit()"
                    ::loading="isDeleting"
                    loading-text="{{ __('settings.revoking') }}"
                >
                    <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                    <span>{{ __('settings.revoke_key') }}</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.alert-dialog>
    </div>
</x-layouts.system-settings>