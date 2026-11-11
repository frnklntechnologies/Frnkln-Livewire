@props([
    'entityType',
    'entityId',
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<div
    x-data="{
        entityType: @js($entityType),
        entityId: @js($entityId),
        adminDir: @js($adminDir),
        revisions: [],
        loading: true,
        search: '',
        selectedIds: [],
        diffModalOpen: false,
        activeRevision: null,
        restoreConfirmOpen: false,
        revisionToRestore: null,
        deleteConfirmOpen: false,
        revisionToDeleteId: null,
        bulkDeleteConfirmOpen: false,
        clearConfirmOpen: false,
        csrfToken: '{{ csrf_token() }}',

        get filteredRevisions() {
            if (!this.search.trim()) return this.revisions;
            const q = this.search.toLowerCase();
            return this.revisions.filter(r => {
                const summary = (r.summary || '').toLowerCase();
                const userName = (r.user && r.user.name ? r.user.name : '').toLowerCase();
                return summary.includes(q) || userName.includes(q);
            });
        },

        get isAllSelected() {
            return this.filteredRevisions.length > 0 && this.selectedIds.length === this.filteredRevisions.length;
        },

        toggleSelectAll() {
            if (this.isAllSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = this.filteredRevisions.map(r => r.id);
            }
        },

        formatDateTime(dateStr) {
            try {
                const d = new Date(dateStr);
                return d.toLocaleString(document.documentElement.lang || undefined, { dateStyle: 'short', timeStyle: 'short' });
            } catch (e) {
                return dateStr;
            }
        },

        async fetchRevisions() {
            this.loading = true;
            try {
                const data = await window.http.get('/' + this.adminDir + '/revisions/' + this.entityType + '/' + this.entityId);
                this.revisions = data.revisions || [];
            } catch (e) {}
            this.loading = false;
        },

        async restoreRevision() {
            if (!this.revisionToRestore) return;
            const revId = this.revisionToRestore.id;
            try {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/' + this.adminDir + '/revisions/' + this.entityType + '/' + this.entityId + '/' + revId + '/restore';
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = this.csrfToken;
                form.appendChild(tokenInput);
                document.body.appendChild(form);
                form.submit();
            } catch (e) {}
        },

        confirmDeleteRevision(revId) {
            this.revisionToDeleteId = revId;
            this.deleteConfirmOpen = true;
        },

        async deleteRevision() {
            if (!this.revisionToDeleteId) return;
            const revId = this.revisionToDeleteId;
            this.deleteConfirmOpen = false;
            try {
                await window.http.delete('/' + this.adminDir + '/revisions/' + this.entityType + '/' + this.entityId + '/' + revId);
                this.revisions = this.revisions.filter(r => r.id !== revId);
                this.selectedIds = this.selectedIds.filter(id => id !== revId);
                if (window.$toast) window.$toast.success(@js(__('client.revision_deleted')));
            } catch (e) {}
            this.revisionToDeleteId = null;
        },

        confirmBulkDelete() {
            if (this.selectedIds.length === 0) return;
            this.bulkDeleteConfirmOpen = true;
        },

        async bulkDelete() {
            if (this.selectedIds.length === 0) return;
            this.bulkDeleteConfirmOpen = false;
            try {
                await window.http.request('/' + this.adminDir + '/revisions/' + this.entityType + '/' + this.entityId + '/bulk', {
                    method: 'DELETE',
                    body: { ids: this.selectedIds },
                });
                this.revisions = this.revisions.filter(r => !this.selectedIds.includes(r.id));
                this.selectedIds = [];
                if (window.$toast) window.$toast.success(@js(__('client.revisions_deleted')));
            } catch (e) {}
        },

        async clearAll() {
            try {
                await window.http.delete('/' + this.adminDir + '/revisions/' + this.entityType + '/' + this.entityId + '/clear');
                this.revisions = [];
                this.selectedIds = [];
                this.clearConfirmOpen = false;
                if (window.$toast) window.$toast.success(@js(__('client.history_cleared')));
            } catch (e) {}
        },

        showDiff(rev) {
            this.activeRevision = rev;
            this.diffModalOpen = true;
        },

        init() {
            this.fetchRevisions();
        }
    }"
    class="space-y-4"
>
    {{-- Action Toolbar --}}
    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1">
            <x-hugeicons-search-01 class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
            <x-ui.input type="search" x-model="search" placeholder="{{ __('views.revisions_panel.search_by_summary_or_author') }}" class="w-full pl-9" />
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <template x-if="selectedIds.length > 0">
                <x-ui.button type="button" variant="destructive" @click="confirmBulkDelete()">
                    <x-hugeicons-delete-02 class="h-3.5 w-3.5 mr-1.5" />
                    <span>{{ __('views.revisions_panel.delete') }}<span x-text="selectedIds.length"></span>)</span>
                </x-ui.button>
            </template>

            <x-ui.button type="button" variant="outline" x-show="revisions.length > 0" @click="clearConfirmOpen = true">
                <x-hugeicons-delete-02 class="h-3.5 w-3.5 mr-1.5" />
                <span>{{ __('views.revisions_panel.clear_history') }}</span>
            </x-ui.button>
        </div>
    </div>

    {{-- Revisions List --}}
    <div class="bg-card border rounded-xl overflow-hidden">
        <div x-show="loading" class="p-8 text-center text-sm text-muted-foreground">
            <x-hugeicons-refresh-03 class="h-5 w-5 animate-spin mx-auto text-primary mb-2" />
            <span>{{ __('views.revisions_panel.loading_revision_history') }}</span>
        </div>

        <div x-show="!loading && revisions.length === 0" x-cloak class="p-12 text-center text-muted-foreground">
            <x-hugeicons-clock-01 class="h-8 w-8 mx-auto text-muted-foreground/40 mb-2 stroke-1" />
            <p class="text-sm font-medium text-foreground">{{ __('views.revisions_panel.no_revisions_recorded') }}</p>
            <p class="text-xs text-muted-foreground mt-0.5">{{ __('views.revisions_panel.revisions_are_created_automatically_when') }}</p>
        </div>

        <div x-show="!loading && revisions.length > 0" x-cloak>
            {{-- Table Header --}}
            <div class="grid grid-cols-[1.25rem_minmax(0,1fr)_auto] sm:grid-cols-[1.25rem_minmax(0,1fr)_11rem_9.5rem] items-center gap-4 px-4 py-2.5 bg-muted/30 text-xs font-semibold text-muted-foreground border-b">
                <x-ui.checkbox ::checked="isAllSelected" @change="toggleSelectAll()" />
                <span>{{ __('views.revisions_panel.date_summary') }}</span>
                <span class="hidden sm:block">{{ __('views.revisions_panel.author') }}</span>
                <span class="text-right">{{ __('views.revisions_panel.actions') }}</span>
            </div>

            <div class="divide-y divide-border/60">
                <template x-for="rev in filteredRevisions" :key="rev.id">
                    <div class="grid grid-cols-[1.25rem_minmax(0,1fr)_auto] sm:grid-cols-[1.25rem_minmax(0,1fr)_11rem_9.5rem] items-center gap-4 px-4 py-3 hover:bg-accent/40 transition-colors">
                        <x-ui.checkbox ::value="rev.id" x-model="selectedIds" />

                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-semibold text-foreground" x-text="formatDateTime(rev.created_at)"></span>
                                <x-ui.badge variant="neutral" class="font-mono" x-text="'#' + rev.id"></x-ui.badge>
                            </div>
                            <p class="text-xs text-muted-foreground mt-0.5 truncate" x-text="rev.summary || @js(__('client.revision_no_summary'))"></p>
                        </div>

                        <div class="hidden sm:flex items-center gap-2 min-w-0">
                            <div class="size-6 rounded-full bg-muted flex items-center justify-center text-[10px] font-bold shrink-0 uppercase">
                                <span x-text="(rev.user ? rev.user.name : @js(__('common.system'))).charAt(0)"></span>
                            </div>
                            <span class="text-xs text-muted-foreground truncate" x-text="rev.user ? rev.user.name : @js(__('common.system'))"></span>
                        </div>

                        <div class="flex items-center justify-end gap-1.5">
                            <x-ui.button variant="outline" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                                type="button"
                                @click="showDiff(rev)"
                               
                                x-tooltip="{{ \Illuminate\Support\Js::from(__('views.revisions_panel.view_changes_diff')) }}">
                                <x-hugeicons-view class="h-3.5 w-3.5" />
                            </x-ui.button>

                            <x-ui.button variant="outline" size="sm"
                                type="button"
                                @click="revisionToRestore = rev; restoreConfirmOpen = true;"
                               
                                x-tooltip="{{ \Illuminate\Support\Js::from(__('views.revisions_panel.restore_this_revision')) }}">
                                <x-hugeicons-arrow-turn-backward class="h-3.5 w-3.5" />
                                <span class="hidden md:inline">{{ __('views.revisions_panel.restore') }}</span>
                            </x-ui.button>

                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                type="button"
                                @click="confirmDeleteRevision(rev.id)"
                               
                                x-tooltip="{{ \Illuminate\Support\Js::from(__('views.revisions_panel.delete_revision')) }}">
                                <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
    {{-- Diff View Modal (Standard <x-ui.dialog>) --}}
    <x-ui.dialog
        id="revision-diff-dialog"
        x-model="diffModalOpen"
        max-width="sm:max-w-3xl"
        :title="__('views.revisions_panel.view_revision')"
        :description="__('views.revisions_panel.inspect_the_data_recorded_in_this')"
    >
        <div class="max-h-[60vh] overflow-y-auto space-y-4">
            <template x-if="activeRevision">
                <div class="space-y-3">
                    <div class="p-3 bg-muted/40 border border-border/60 rounded-xl text-xs flex items-center justify-between">
                        <div>
                            <span class="text-muted-foreground">{{ __('views.revisions_panel.revision') }} </span>
                            <strong class="font-mono" x-text="'#' + activeRevision.id"></strong>
                            <span class="mx-1.5 text-muted-foreground">•</span>
                            <span class="text-muted-foreground">{{ __('views.revisions_panel.date') }} </span>
                            <strong x-text="formatDateTime(activeRevision.created_at)"></strong>
                        </div>
                        <div>
                            <span class="text-muted-foreground">{{ __('views.revisions_panel.author_2') }} </span>
                            <strong x-text="activeRevision.user ? activeRevision.user.name : @js(__('common.system'))"></strong>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">{{ __('views.revisions_panel.revision_data_snapshot') }}</h4>
                        <pre class="p-4 rounded-xl bg-neutral-900 text-neutral-100 font-mono text-xs overflow-x-auto max-h-96" x-text="JSON.stringify(activeRevision.data, null, 2)"></pre>
                    </div>
                </div>
            </template>
        </div>

        <x-slot:footer>
            <x-ui.button
                type="button"
                variant="outline"
                @click="diffModalOpen = false"
            >
                {{ __('views.shared.close') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                variant="default"
                @click="diffModalOpen = false; revisionToRestore = activeRevision; restoreConfirmOpen = true;"
            >
                <x-hugeicons-arrow-turn-backward class="h-4 w-4 mr-2" />
                {{ __('views.revisions_panel.restore_this_snapshot') }}
            </x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>

    {{-- Restore Confirmation Modal (Standard <x-ui.alert-dialog>) --}}
    <x-ui.alert-dialog
        id="revision-restore-confirm"
        x-model="restoreConfirmOpen"
        :title="__('views.revisions_panel.restore_revision')"
        :description="__('views.revisions_panel.the_current_content_of_this_item')"
        :confirm-text="__('client.revision_confirm_restore')"
        confirm-variant="default"
        @confirmed="restoreRevision()"
    />

    {{-- Single Delete Confirmation Modal (Standard <x-ui.alert-dialog>) --}}
    <x-ui.alert-dialog
        id="revision-delete-confirm"
        x-model="deleteConfirmOpen"
        :title="__('views.revisions_panel.delete_revision_2')"
        :description="__('views.revisions_panel.do_you_want_to_permanently_delete')"
        :confirm-text="__('client.revision_confirm_delete')"
        confirm-variant="destructive"
        @confirmed="deleteRevision()"
    />

    {{-- Bulk Delete Confirmation Modal (Standard <x-ui.alert-dialog>) --}}
    <x-ui.alert-dialog
        id="revision-bulk-delete-confirm"
        x-model="bulkDeleteConfirmOpen"
        :title="__('views.revisions_panel.delete_selected_revisions')"
        :description="__('views.revisions_panel.are_you_sure_you_want_to')"
        :confirm-text="__('client.revision_confirm_bulk')"
        confirm-variant="destructive"
        @confirmed="bulkDelete()"
    />

    {{-- Clear All Confirmation Modal (Standard <x-ui.alert-dialog>) --}}
    <x-ui.alert-dialog
        id="revision-clear-all-confirm"
        x-model="clearConfirmOpen"
        :title="__('views.revisions_panel.clear_the_entire_history')"
        :description="__('views.revisions_panel.are_you_sure_you_want_to_2')"
        :confirm-text="__('client.revision_confirm_clear')"
        confirm-variant="destructive"
        @confirmed="clearAll()"
    />
</div>

