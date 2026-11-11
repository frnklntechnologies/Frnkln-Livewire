@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.system-settings
    :title="__('settings.edit_email_template')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.settings'), 'href' => '/' . $adminDir . '/settings'],
        ['title' => __('settings.mail_title'), 'href' => '/' . $adminDir . '/settings/mail'],
        ['title' => $template->name, 'href' => '#'],
    ]"
>
    <div
        x-data="{
            name: @js($template->name),
            content: @js($template->content),
            previewOpen: false,
            resetOpen: false,
            isSubmitting: false,
            isResetting: false,
            previewHtml: @js($initialPreviewHtml ?? $template->content),

            insertCode(text) {
                this.content = (this.content || '') + text;
                window.dispatchEvent(new CustomEvent('insert-code-editor', { detail: { text: text } }));
            }
        }"
        class="space-y-6"
    >
        {{-- Header & Actions --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ $template->name }}</h2>
                <p class="text-xs font-mono text-muted-foreground">{{ $template->slug }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="/{{ $adminDir }}/settings/mail?tab=templates" wire:navigate>
                    <x-ui.button variant="outline" size="sm" type="button">
                        <x-hugeicons-arrow-left-01 class="h-4 w-4 mr-1" />
                        <span>{{ __('common.back') }}</span>
                    </x-ui.button>
                </a>

                <x-ui.button variant="outline" size="sm" type="button" @click="previewOpen = true">
                    <x-hugeicons-view class="h-4 w-4 mr-1 text-primary" />
                    <span>{{ __('settings.preview') }}</span>
                </x-ui.button>

                <x-ui.button variant="outline" size="sm" type="button" @click="resetOpen = true" class="text-muted-foreground hover:text-destructive">
                    <x-hugeicons-refresh class="h-4 w-4 mr-1" />
                    <span>{{ __('settings.reset_default') }}</span>
                </x-ui.button>
            </div>
        </div>

        <form method="POST" action="/{{ $adminDir }}/settings/mail/templates/{{ $template->id }}" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
                {{-- Editor Column --}}
                <div class="lg:col-span-3 space-y-4">
                    <x-ui.card>
                        <x-ui.card-content class="p-4 space-y-4">
                            <div class="space-y-2">
                                <x-ui.label for="template_name">{{ __('settings.template_name') }}</x-ui.label>
                                <x-ui.input id="template_name" name="name" x-model="name" required />
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <x-ui.label for="template_content">{{ __('settings.template_content') }}</x-ui.label>
                                    <span class="text-[11px] text-muted-foreground font-mono">{{ __('views.settings_mail_edit_template.codemirror_html_o_ctrl_s_saves') }}</span>
                                </div>

                                <x-ui.code-editor
                                    name="content"
                                    :value="$template->content"
                                    language="html"
                                    height="540px"
                                />
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    <div class="flex justify-start">
                        <x-ui.button
                            type="submit"
                           
                            ::loading="isSubmitting"
                            loading-text="{{ __('settings.saving') }}"
                        >
                            <x-hugeicons-floppy-disk class="h-4 w-4 mr-1" />
                            <span>{{ __('settings.save_template') }}</span>
                        </x-ui.button>
                    </div>
                </div>

                {{-- Variables & Snippets Sidebar --}}
                <div class="lg:col-span-1 space-y-4">
                    <x-ui.card>
                        <x-ui.card-head
                            icon="code"
                            title="{{ __('settings.variables') }}"
                            description="{{ __('settings.variables_desc') }}" />
                        <x-ui.card-content class="p-4 pt-0 space-y-4 text-xs">
                            @php
                                $normalizeVariable = function ($key, $val) {
                                    if (is_array($val)) {
                                        $tag = $val['key'] ?? (is_string($key) ? $key : '');
                                        $desc = $val['description'] ?? ($val['label'] ?? $tag);
                                    } else {
                                        $tag = is_string($key) && !is_numeric($key) ? $key : (string) $val;
                                        $desc = is_string($val) ? $val : '';
                                    }
                                    if (!str_starts_with($tag, '{{')) {
                                        $tag = '{{ ' . trim($tag) . ' }}';
                                    }
                                    return ['tag' => $tag, 'desc' => $desc];
                                };
                            @endphp

                            @if(!empty($templateVariables))
                                <div class="space-y-1.5">
                                    <h5 class="font-bold text-foreground uppercase tracking-wider text-[10px]">{{ __('settings.specific_variables') }}</h5>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($templateVariables as $k => $v)
                                            @php $n = $normalizeVariable($k, $v); @endphp
                                            <x-ui.button variant="outline" size="xs" class="hover:text-primary font-mono"
                                                type="button"
                                                @click="insertCode('{{ addslashes($n['tag']) }}')"
                                               
                                                data-tooltip="{{ $n['desc'] }}" aria-label="{{ $n['desc'] }}">
                                                {{ $n['tag'] }}
                                            </x-ui.button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if(!empty($globalVariables))
                                <div class="space-y-1.5 pt-2 border-t border-border/60">
                                    <h5 class="font-bold text-foreground uppercase tracking-wider text-[10px]">{{ __('settings.global_variables') }}</h5>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($globalVariables as $k => $v)
                                            @php $n = $normalizeVariable($k, $v); @endphp
                                            <x-ui.button variant="outline" size="xs" class="hover:text-primary font-mono"
                                                type="button"
                                                @click="insertCode('{{ addslashes($n['tag']) }}')"
                                               
                                                data-tooltip="{{ $n['desc'] }}" aria-label="{{ $n['desc'] }}">
                                                {{ $n['tag'] }}
                                            </x-ui.button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if(!empty($snippets))
                                <div class="space-y-1.5 pt-2 border-t border-border/60">
                                    <h5 class="font-bold text-foreground uppercase tracking-wider text-[10px]">{{ __('settings.snippets_components') }}</h5>
                                    <div class="space-y-1">
                                        @foreach($snippets as $snippet)
                                            <button
                                                type="button"
                                                @click="insertCode(@js($snippet['code'] ?? ''))"
                                                class="w-full text-left px-2.5 py-1.5 rounded bg-muted hover:bg-accent text-xs transition-colors cursor-pointer block"
                                            >
                                                <span class="font-medium text-foreground block">{{ $snippet['name'] ?? 'Snippet' }}</span>
                                                <span class="text-[10px] text-muted-foreground">{{ $snippet['description'] ?? '' }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </x-ui.card-content>
                    </x-ui.card>
                </div>
            </div>
        </form>

        {{-- Preview Modal --}}
        <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div @click.outside="previewOpen = false" class="w-full max-w-4xl max-h-[90vh] flex flex-col rounded-xl border border-border bg-card shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between p-4 border-b border-border">
                    <div class="flex items-center gap-2">
                        <x-hugeicons-view class="h-4 w-4 text-primary" />
                        <h4 class="font-bold text-sm text-foreground">{{ __('settings.preview_title') }}: {{ $template->name }}</h4>
                    </div>
                    <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground" type="button" @click="previewOpen = false">
                        <x-hugeicons-cancel-01 class="h-4 w-4" />
                    </x-ui.button>
                </div>
                <div class="flex-1 min-h-[450px] p-4 bg-muted/20 overflow-y-auto">
                    <iframe
                        :srcdoc="previewHtml"
                        class="w-full h-[500px] rounded-lg border bg-white shadow-xs"
                    ></iframe>
                </div>
                <div class="flex justify-end p-3 border-t border-border bg-muted/10">
                    <x-ui.button variant="outline" size="sm" @click="previewOpen = false">
                        {{ __('common.close') }}
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Modal de Confirmação: Restaurar Padrão --}}
        <div x-show="resetOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
            <div @click.outside="resetOpen = false" class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-xl space-y-4">
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                        <x-hugeicons-refresh class="h-5 w-5" />
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-base font-semibold text-foreground">{{ __('settings.reset_template_title') }}</h4>
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            {{ __('settings.reset_template_desc') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-ui.button variant="outline" size="sm" type="button" @click="resetOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <form method="POST" action="/{{ $adminDir }}/settings/mail/templates/{{ $template->id }}/reset" @submit="isResetting = true" data-ajax-refresh>
                        @csrf
                        <x-ui.button
                            variant="destructive"
                            size="sm"
                            type="submit"
                            ::loading="isResetting"
                            loading-text="{{ __('common.restoring') }}"
                        >
                            {{ __('settings.reset_default') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.system-settings>