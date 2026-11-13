{{-- ==================== TAB 3: MODELOS DE E-MAIL ==================== --}}
<div x-show="activeTab === 'templates'" x-cloak class="space-y-6">
    <x-ui.card>
        <x-ui.card-head
            icon="mail-01"
            title="{{ __('settings.email_templates') }}"
            description="{{ __('settings.email_templates_desc') }}"
        >
            <x-slot:actions>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
                    {{-- Search Input with Search Icon --}}
                    <div class="relative w-full sm:w-72 md:w-80">
                        <x-hugeicons-search-01 class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            placeholder="{{ __('settings.search_templates_placeholder') }}"
                            x-model="searchQuery"
                            class="h-9 pl-9 pr-3 text-xs sm:text-sm" />
                    </div>

                    {{-- Category Filter Combobox --}}
                    <div class="w-full sm:w-48 shrink-0">
                        <x-ui.combobox
                            id="template_category_filter"
                            x-model="selectedCategory"
                            :options="$categoryOptions"
                            placeholder="{{ __('settings.all_categories') }}"
                            :searchable="false" />
                    </div>
                </div>
            </x-slot:actions>
        </x-ui.card-head>

        <x-ui.card-content class="space-y-6">
            @php
                // Group templates by category
                $groupedTemplates = [];
                foreach ($rawTemplates as $t) {
                    $cat = is_array($t) ? ($t['category'] ?? 'Geral') : ($t->category ?? 'Geral');
                    $groupedTemplates[$cat][] = $t;
                }
            @endphp

            @forelse($groupedTemplates as $categoryName => $catTemplates)
                <div
                    class="space-y-3"
                    x-show="(selectedCategory === 'all' || selectedCategory === '{{ addslashes($categoryName) }}')"
                >
                    <div class="flex items-center gap-2">
                        <h4 class="text-sm font-semibold text-foreground/90">
                            {{ $categoryName }}
                        </h4>
                        <x-ui.badge variant="neutral" class="font-mono">
                            {{ count($catTemplates) }}
                        </x-ui.badge>
                    </div>

                    <div class="rounded-lg border overflow-hidden shadow-xs">
                        <table class="w-full caption-bottom text-sm border-collapse">
                            <thead class="bg-muted/40 [&_tr]:border-b">
                                <tr class="border-b">
                                    <th class="h-9 px-4 text-left align-middle font-medium text-foreground w-[280px]">{{ __('settings.template') }}</th>
                                    <th class="h-9 px-4 text-left align-middle font-medium text-foreground w-[180px] hidden md:table-cell">Slug</th>
                                    <th class="h-9 px-4 text-left align-middle font-medium text-foreground">{{ __('settings.description') }}</th>
                                    <th class="h-9 px-4 text-right align-middle font-medium text-foreground w-[120px]">{{ __('settings.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="[&_tr:last-child]:border-0">
                                @foreach($catTemplates as $tmpl)
                                    @php
                                        $id = is_array($tmpl) ? $tmpl['id'] : $tmpl->id;
                                        $name = is_array($tmpl) ? $tmpl['name'] : $tmpl->name;
                                        $slug = is_array($tmpl) ? $tmpl['slug'] : $tmpl->slug;
                                        $desc = is_array($tmpl) ? ($tmpl['description'] ?? '') : ($tmpl->description ?? '');
                                    @endphp
                                    <tr
                                        class="border-b transition-colors hover:bg-accent/40"
                                        x-show="!searchQuery || '{{ strtolower(addslashes($name . ' ' . $slug . ' ' . $desc)) }}'.includes(searchQuery.toLowerCase().trim())"
                                    >
                                        <td class="px-4 py-2 align-middle font-medium">
                                            <a
                                                href="/{{ $adminDir }}/settings/mail/templates/{{ $id }}/edit"
                                                wire:navigate
                                                class="cursor-pointer hover:underline underline-offset-4 font-semibold text-sm text-foreground transition-all block"
                                            >
                                                {{ $name }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-2 align-middle hidden md:table-cell">
                                            <code class="text-xs bg-muted px-1.5 py-0.5 rounded text-muted-foreground font-mono">
                                                {{ $slug }}
                                            </code>
                                        </td>
                                        <td class="px-4 py-2 align-middle text-xs text-muted-foreground">
                                            {{ $desc }}
                                        </td>
                                        <td class="px-4 py-2 align-middle text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    class="text-muted-foreground hover:text-foreground"
                                                    data-tooltip="{{ __('settings.quick_preview') }}" aria-label="{{ __('settings.quick_preview') }}"
                                                    @click="openPreview({{ $id }}, '{{ addslashes($name) }}')"
                                                >
                                                    <x-hugeicons-view class="h-4 w-4" />
                                                </x-ui.button>
                                                <x-ui.button variant="outline" size="icon-sm" class="hover:text-accent-foreground text-foreground"
                                                    href="/{{ $adminDir }}/settings/mail/templates/{{ $id }}/edit"
                                                   
                                                    data-tooltip="{{ __('settings.edit_template') }}" aria-label="{{ __('settings.edit_template') }}">
                                                    <x-hugeicons-pencil-edit-01 class="h-4 w-4" />
                                                </x-ui.button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 border border-dashed rounded-lg">
                    <x-hugeicons-mail-01 class="h-8 w-8 mx-auto text-muted-foreground/50 mb-2" />
                    <p class="text-sm font-medium text-muted-foreground">
                        {{ __('settings.no_templates_found') }}
                    </p>
                </div>
            @endforelse
        </x-ui.card-content>
    </x-ui.card>
</div>

