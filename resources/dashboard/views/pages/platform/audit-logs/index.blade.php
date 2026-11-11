@props([
    'table',
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $user = auth()->user();
    $canManage = $user && (
        (method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin'))) ||
        (method_exists($user, 'can') && $user->can('audit_logs.manage'))
    );
@endphp

<x-layouts.app
    :title="__('platform.audit.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => url('/' . $adminDir . '/platform')],
        ['title' => __('platform.audit.title'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            detail: null,
            showDeleteDialog: false,
            showReportDialog: false,
            reportEmail: @js($user?->email ?? ''),
            isDeleting: false,
            isSendingReport: false,

            openDetail(row) {
                this.detail = row;
            }
        }"
        @open-audit-detail.window="openDetail($event.detail)"
        @keydown.escape.window="detail = null; if (!isDeleting) showDeleteDialog = false; if (!isSendingReport) showReportDialog = false;"
    >
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('platform.audit.title')"
                :description="__('platform.audit.description')"
                no-margin />

            <div class="flex items-center gap-2">
                <x-ui.button
                    variant="outline"
                    type="button"
                    @click.stop="showReportDialog = true"
                >
                    <x-hugeicons-sent class="mr-2 h-4 w-4" />
                    <span>{{ __('platform.audit.send_report') }}</span>
                </x-ui.button>

                @if($canManage)
                    <x-ui.button
                        variant="outline"
                        size="icon"
                        type="button"
                        @click.stop="showDeleteDialog = true"
                        aria-label="{{ __('common.delete') }}"
                    >
                        <x-hugeicons-delete-02 class="h-4 w-4 text-destructive" />
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-smart-table :payload="$table" :wrap-in-card="true" />

        {{-- Details Modal Dialog --}}
        <template x-teleport="body">
            <div
                x-show="detail !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div
                    x-show="detail !== null"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="detail = null"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="detail !== null"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.stop
                    class="relative z-50 w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-muted/40 dark:bg-muted/20 text-foreground p-1.5 sm:p-2 shadow-2xl backdrop-blur-sm overflow-hidden"
                >
                    <div class="relative flex-1 min-h-0 flex flex-col rounded-xl border border-border/80 bg-card shadow-2xs overflow-hidden">
                        <div class="flex items-center justify-between p-5 border-b border-border/80">
                            <div>
                                <h3 class="text-xl font-bold text-foreground">{{ __('platform.audit.details_title') }}</h3>
                                <p class="text-xs text-muted-foreground" x-show="detail">
                                    <span>{{ __('platform.audit.details_desc') }}</span>
                                    <span x-text="detail ? detail.created_at : ''"></span>
                                </p>
                            </div>
                            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground" type="button" @click="detail = null">
                                <x-hugeicons-cancel-01 class="h-4 w-4" />
                            </x-ui.button>
                        </div>

                        <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6" x-show="detail">
                            {{-- Info Grid --}}
                            <div class="grid grid-cols-2 gap-y-6 rounded-xl border border-border/80 bg-neutral-50/50 p-5 dark:bg-neutral-900/50">
                                <div class="space-y-1.5 px-2">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-user class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.user') }}</span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <template x-if="detail?.user?.avatar">
                                            <img :src="detail.user.avatar" class="size-8 rounded-full object-cover border shadow-2xs shrink-0" />
                                        </template>
                                        <template x-if="!detail?.user?.avatar && (detail?.user?.name || detail?.user_name)">
                                            <div class="size-8 rounded-full bg-muted border flex items-center justify-center text-xs font-semibold shrink-0" x-text="(detail?.user?.name || detail?.user_name || 'U').charAt(0).toUpperCase()"></div>
                                        </template>
                                        <div class="text-sm font-medium text-foreground">
                                            <span x-text="detail?.user ? detail.user.name : (detail?.user_name || '—')"></span>
                                            <div class="text-xs text-muted-foreground font-normal italic" x-show="detail?.user?.email" x-text="`(${detail?.user?.email})`"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-1.5 px-2">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-location-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.ip_address') }}</span>
                                    </div>
                                    <div class="font-mono text-sm tracking-tight text-foreground" x-text="detail?.ip_address || '—'"></div>
                                </div>

                                <div class="space-y-1.5 px-2">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-cursor-pointer-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.event') }}</span>
                                    </div>
                                    <div>
                                        <x-ui.badge variant="primary" class="gap-1.5" x-text="detail?.event"></x-ui.badge>
                                    </div>
                                </div>

                                <div class="space-y-1.5 px-2">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-package class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.model') }}</span>
                                    </div>
                                    <div>
                                        <x-ui.badge variant="neutral" class="font-mono" x-text="`${detail?.auditable_type || '—'} #${detail?.auditable_id || ''}`"></x-ui.badge>
                                    </div>
                                </div>
                            </div>

                            {{-- Metadata Fields --}}
                            <div class="space-y-4">
                                <div class="space-y-1.5" x-show="detail?.url">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-link-square-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.url') }}</span>
                                    </div>
                                    <div class="rounded-lg bg-neutral-100 px-3 py-2 text-xs font-mono break-all text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400 border border-neutral-200/50 dark:border-neutral-700/50" x-text="detail?.url"></div>
                                </div>

                                <div class="space-y-1.5" x-show="detail?.user_agent">
                                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                                        <x-hugeicons-terminal class="h-3.5 w-3.5" />
                                        <span>{{ __('platform.audit.user_agent') }}</span>
                                    </div>
                                    <div class="text-xs text-neutral-500 leading-relaxed italic pr-4" x-text="detail?.user_agent"></div>
                                </div>
                            </div>

                            {{-- Data Changes (Old vs New Values) --}}
                            <div class="space-y-4 pt-2">
                                <template x-if="detail?.old_values && Object.keys(detail.old_values).length > 0">
                                    <div class="rounded-xl border overflow-hidden shadow-2xs">
                                        <div class="bg-neutral-50 px-4 py-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground border-b dark:bg-neutral-900/50">
                                            {{ __('platform.audit.old_values') }}
                                        </div>
                                        <pre class="text-[11px] bg-neutral-100 text-neutral-800 dark:bg-neutral-900 dark:text-neutral-100 p-4 overflow-x-auto font-mono scrollbar-thin scrollbar-thumb-neutral-700 leading-relaxed" x-text="JSON.stringify(detail.old_values, null, 2)"></pre>
                                    </div>
                                </template>

                                <template x-if="detail?.new_values && Object.keys(detail.new_values).length > 0">
                                    <div class="rounded-xl border overflow-hidden shadow-2xs">
                                        <div class="bg-neutral-50 px-4 py-2 text-[10px] font-bold uppercase tracking-wider text-muted-foreground border-b dark:bg-neutral-900/50">
                                            {{ __('platform.audit.new_values') }}
                                        </div>
                                        <pre class="text-[11px] bg-neutral-100 text-neutral-800 dark:bg-neutral-900 dark:text-neutral-100 p-4 overflow-x-auto font-mono scrollbar-thin scrollbar-thumb-neutral-700 leading-relaxed" x-text="JSON.stringify(detail.new_values, null, 2)"></pre>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex justify-end p-4 border-t border-border bg-muted/10 shrink-0">
                            <x-ui.button variant="outline" @click="detail = null">
                                {{ __('common.close') }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal de Confirmação: Limpar Todos os Registros --}}
        <template x-teleport="body">
            <div
                x-show="showDeleteDialog"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div
                    x-show="showDeleteDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="if (!isDeleting) showDeleteDialog = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="showDeleteDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.stop
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive">
                                <x-hugeicons-delete-02 class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-base font-semibold text-foreground">{{ __('common.are_you_sure') }}</h4>
                                <p class="text-xs text-muted-foreground leading-relaxed">
                                    {{ __('platform.audit.delete_all_warning') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                        <x-ui.button variant="outline" type="button" ::disabled="isDeleting" @click="showDeleteDialog = false">
                            {{ __('common.cancel') }}
                        </x-ui.button>
                        <form method="POST" action="{{ route('audit-logs.destroy-all') }}" @submit="isDeleting = true">
                            @csrf
                            @method('DELETE')
                            <x-ui.button variant="destructive" type="submit" ::loading="isDeleting" loading-text="Apagando...">
                                <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                                <span>{{ __('platform.audit.delete_all_records') }}</span>
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal: Enviar Relatório por E-mail --}}
        <template x-teleport="body">
            <div
                x-show="showReportDialog"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div
                    x-show="showReportDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="if (!isSendingReport) showReportDialog = false"
                    class="fixed inset-0 backdrop-blur-sm transition-opacity"
                ></div>

                <div
                    x-show="showReportDialog"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    @click.stop
                    class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                >
                    <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                <x-hugeicons-sent class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-base font-semibold text-foreground">{{ __('platform.audit.send_report_title') }}</h4>
                                <p class="text-xs text-muted-foreground leading-relaxed">
                                    {{ __('platform.audit.send_report_description') }}
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('audit-logs.report') }}" @submit="isSendingReport = true" class="space-y-4 pt-2">
                            @csrf
                            <div class="space-y-1.5">
                                <label for="report_email" class="text-xs font-bold uppercase tracking-wider text-muted-foreground">{{ __('common.email') }}</label>
                                <x-ui.input
                                    id="report_email"
                                    name="email"
                                    type="email"
                                    x-model="reportEmail"
                                    placeholder="admin@example.com"
                                    required
                                />
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2">
                                <x-ui.button variant="outline" type="button" ::disabled="isSendingReport" @click="showReportDialog = false">
                                    {{ __('common.cancel') }}
                                </x-ui.button>
                                <x-ui.button type="submit" ::loading="isSendingReport" loading-text="Enviando...">
                                    <x-hugeicons-sent class="h-4 w-4 mr-2" />
                                    <span>{{ __('platform.audit.send_report') }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
