@props([
    'blueprint' => [],
    'locationSchema' => ['subjects' => [], 'metadata' => []],
    'fieldTypes' => [],
    'action' => '',
    'method' => 'POST',
    'isEdit' => false,
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $defaultSubject = 'model_name';
    $firstSubject = null;
    foreach ($locationSchema['subjects'] ?? [] as $cat => $subs) {
        if (!empty($subs[0]['value'])) {
            $firstSubject = $subs[0]['value'];
            break;
        }
    }
    if ($firstSubject) {
        $defaultSubject = $firstSubject;
    }
    $defaultValue = $locationSchema['metadata'][$defaultSubject]['values'][0]['value'] ?? 'page';

    $initialRules = !empty($blueprint['rules']) ? $blueprint['rules'] : [
        [
            [
                'subject' => $defaultSubject,
                'operator' => '==',
                'value' => $defaultValue,
            ]
        ]
    ];

    $initialSections = !empty($blueprint['sections']) ? $blueprint['sections'] : [
        [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'title' => __('client.section'),
            'placement' => 'main',
            'order' => 0,
            'fields' => !empty($blueprint['fields']) ? $blueprint['fields'] : [],
        ]
    ];

    $title = old('title', $blueprint['title'] ?? '');
    $slug = old('slug', $blueprint['slug'] ?? '');
    $description = old('description', $blueprint['description'] ?? '');
    $status = old('status', $blueprint['status'] ?? 'active');
    $placement = old('placement', $blueprint['placement'] ?? 'main');
    $order = old('order', $blueprint['order'] ?? 0);
@endphp

<div
    x-ignore
    data-alpine-lazy="blueprintForm"
    x-data="blueprintForm({
        initialData: {
            title: @js($title),
            slug: @js($slug),
            description: @js($description),
            status: @js($status),
            placement: @js($placement),
            order: @js($order),
            rules: @js($initialRules),
            sections: @js($initialSections),
        },
        locationSchema: @js($locationSchema),
        fieldTypes: @js($fieldTypes),
        defaultSubject: @js($defaultSubject),
        defaultValue: @js($defaultValue),
    })"
    class="space-y-6"
>
    <form action="{{ $action }}" method="POST" class="space-y-6" @submit="beforeSubmit($event)">
        @csrf
        @if(strtoupper($method) === 'PUT')
            @method('PUT')
        @endif

        {{-- Serialized JSON inputs for rules and sections --}}
        <input type="hidden" name="rules" :value="JSON.stringify(rules)">
        <input type="hidden" name="sections" :value="JSON.stringify(sections)">
        <input type="hidden" name="placement" :value="placement">
        <input type="hidden" name="status" :value="status">

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Main Column (3 Cols) --}}
            <div class="lg:col-span-3 space-y-6">

                {{-- 1. General Information Card --}}
                <x-ui.card>
                    <x-card-head
                        icon="information-circle"
                        :title="__('blueprints::blueprints.create.general_info')"
                        :description="__('blueprints::blueprints.create.general_info_desc')"
                    />
                    <x-ui.card-content class="space-y-4">
                        <div class="grid gap-2">
                            <label for="blueprint-title" class="text-sm font-medium text-foreground">
                                {{ __('blueprints::blueprints.fields.title') }} <span class="text-destructive">*</span>
                            </label>
                            <x-ui.input
                                id="blueprint-title"
                                name="title"
                                x-model="title"
                                placeholder="{{ __('blueprints::blueprints.fields.title_placeholder') }}"
                                class="w-full"
                                required />
                            @error('title')
                                <p class="text-xs text-destructive">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-2">
                            <label for="blueprint-description" class="text-sm font-medium text-foreground">
                                {{ __('blueprints::blueprints.fields.description') }}
                            </label>
                            <x-ui.textarea
                                id="blueprint-description"
                                name="description"
                                x-model="description"
                                placeholder="{{ __('blueprints::blueprints.fields.description_placeholder') }}"
                                rows="2"
                                class="w-full" />
                            @error('description')
                                <p class="text-xs text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- 2. Location Rules Builder Card --}}
                <x-ui.card>
                    <x-card-head
                        icon="filter"
                        :description="__('blueprints::blueprints.rules.description')"
                    >
                        <x-slot:title>
                            <div class="flex items-center gap-2">
                                <span>{{ __('blueprints::blueprints.rules.title') }}</span>
                                <x-ui.badge variant="secondary">
                                    <span x-text="rules.length"></span>
                                    <span x-text="rules.length === 1 ? ' {{ __('blueprints::blueprints.rules.rule_group') }}' : ' {{ __('blueprints::blueprints.rules.rule_groups') }}'"></span>
                                </x-ui.badge>
                            </div>
                        </x-slot:title>
                    </x-card-head>

                    <x-ui.card-content class="space-y-4 pt-1">
                        <template x-for="(ruleGroup, groupIdx) in rules" :key="'group-' + groupIdx">
                            <div class="space-y-3">
                                {{-- OR Condition Divider between groups --}}
                                <template x-if="groupIdx > 0">
                                    <div class="relative flex items-center justify-center py-2.5">
                                        <div class="absolute inset-0 flex items-center">
                                            <div class="w-full border-t border-dashed border-border"></div>
                                        </div>
                                        <div class="relative z-10 flex h-6 items-center justify-center rounded-full border border-border bg-card px-3 shadow-xs">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground leading-none select-none">
                                                {{ __('blueprints::blueprints.rules.condition_or') }}
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <div class="rounded-xl border bg-muted/20 p-4 space-y-3">
                                    {{-- Group Header if multiple groups exist --}}
                                    <template x-if="rules.length > 1">
                                        <div class="flex items-center justify-between pb-2 border-b border-border/40">
                                            <span class="text-xs font-semibold text-muted-foreground flex items-center gap-1.5">
                                                <x-hugeicons-filter class="h-3.5 w-3.5 text-primary" />
                                                <span>{{ __('blueprints::blueprints.rules.condition_group') }} <span x-text="groupIdx + 1"></span></span>
                                            </span>
                                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                                type="button"
                                               
                                                @click="removeGroup(groupIdx)"
                                                data-tooltip="{{ __('blueprints::blueprints.rules.remove_group') }}" aria-label="{{ __('blueprints::blueprints.rules.remove_group') }}">
                                                <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                            </x-ui.button>
                                        </div>
                                    </template>

                                    {{-- Rules List --}}
                                    <div class="space-y-2.5">
                                        <template x-for="(rule, ruleIdx) in ruleGroup" :key="'rule-' + groupIdx + '-' + ruleIdx">
                                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                                {{-- Logic Badge: IF for first, AND for next --}}
                                                <span
                                                    class="inline-flex items-center justify-center w-12 h-9 rounded-md font-mono font-semibold text-xs shrink-0 select-none"
                                                    :class="ruleIdx === 0 ? 'bg-primary/10 text-primary border border-primary/20' : 'bg-muted text-muted-foreground border border-border'"
                                                    x-text="ruleIdx === 0 ? '{{ __('blueprints::blueprints.rules.condition_if') }}' : '{{ __('blueprints::blueprints.rules.condition_and') }}'"
                                                ></span>

                                                {{-- Balanced Inputs Grid --}}
                                                <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2">
                                                    {{-- Subject Custom Select (CommandSelect) --}}
                                                    <div class="sm:col-span-4" x-data="{ open: false, search: '' }" @click.outside="open = false" @keydown.escape.window="open = false">
                                                        <div class="relative w-full">
                                                            <button
                                                                type="button"
                                                                @click="open = !open"
                                                                class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-3 text-sm font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                                                            >
                                                                <span class="truncate" x-text="getSubjectLabel(rule.subject) || '{{ __('blueprints::blueprints.rules.select_parameter') }}'"></span>
                                                                <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50 ml-2" />
                                                            </button>

                                                            <div
                                                                x-show="open"
                                                                x-cloak
                                                                x-transition:enter="transition ease-out duration-100"
                                                                x-transition:enter-start="transform opacity-0 scale-95"
                                                                x-transition:enter-end="transform opacity-100 scale-100"
                                                                x-transition:leave="transition ease-in duration-75"
                                                                x-transition:leave-start="transform opacity-100 scale-100"
                                                                x-transition:leave-end="transform opacity-0 scale-95"
                                                                class="absolute left-0 top-full mt-1.5 w-full min-w-[220px] rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                                                            >
                                                                <div class="flex items-center border-b border-border/80 px-2.5 py-1.5 gap-2 bg-muted/20">
                                                                    <x-hugeicons-search-01 class="h-3.5 w-3.5 shrink-0 opacity-50" />
                                                                    <x-ui.input type="text" x-model="search" placeholder="{{ __('blueprints::blueprints.rules.search_parameter') }}" class="w-full text-xs" />
                                                                </div>
                                                                <div class="max-h-56 overflow-y-auto p-1 text-xs space-y-1">
                                                                    <template x-for="(subs, catName) in locationSchema.subjects" :key="catName">
                                                                        <div x-show="filterSubjects(subs, search).length > 0">
                                                                            <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-muted-foreground" x-text="catName"></div>
                                                                            <template x-for="sub in filterSubjects(subs, search)" :key="sub.value">
                                                                                <button
                                                                                    type="button"
                                                                                    @click="rule.subject = sub.value; onSubjectChange(groupIdx, ruleIdx, sub.value); open = false; search = ''"
                                                                                    class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground hover:bg-accent hover:text-accent-foreground text-left"
                                                                                    :class="rule.subject === sub.value ? 'bg-primary/10 text-primary font-medium' : ''"
                                                                                >
                                                                                    <div class="w-4 h-4 mr-1.5 flex items-center justify-center shrink-0">
                                                                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="rule.subject === sub.value" />
                                                                                    </div>
                                                                                    <span x-text="sub.label" class="flex-1 truncate"></span>
                                                                                </button>
                                                                            </template>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {{-- Operator Custom Select --}}
                                                    <div class="sm:col-span-3" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                                                        <div class="relative w-full">
                                                            <button
                                                                type="button"
                                                                @click="open = !open"
                                                                class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-3 text-sm font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                                                            >
                                                                <span class="truncate" x-text="rule.operator === '!=' ? '{{ __('blueprints::blueprints.rules.operators.not_equals') }}' : '{{ __('blueprints::blueprints.rules.operators.equals') }}'"></span>
                                                                <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50 ml-2" />
                                                            </button>

                                                            <div
                                                                x-show="open"
                                                                x-cloak
                                                                class="absolute left-0 top-full mt-1.5 w-full rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                                                            >
                                                                <div class="p-1 text-xs space-y-0.5">
                                                                    <button
                                                                        type="button"
                                                                        @click="rule.operator = '=='; open = false"
                                                                        class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground hover:bg-accent text-left"
                                                                        :class="rule.operator === '==' ? 'bg-primary/10 text-primary font-medium' : ''"
                                                                    >
                                                                        <div class="w-4 h-4 mr-1.5 flex items-center justify-center shrink-0">
                                                                            <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="rule.operator === '=='" />
                                                                        </div>
                                                                        <span>{{ __('blueprints::blueprints.rules.operators.equals') }}</span>
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        @click="rule.operator = '!='; open = false"
                                                                        class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground hover:bg-accent text-left"
                                                                        :class="rule.operator === '!=' ? 'bg-primary/10 text-primary font-medium' : ''"
                                                                    >
                                                                        <div class="w-4 h-4 mr-1.5 flex items-center justify-center shrink-0">
                                                                            <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="rule.operator === '!='" />
                                                                        </div>
                                                                        <span>{{ __('blueprints::blueprints.rules.operators.not_equals') }}</span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {{-- Target Value Custom Select or Input --}}
                                                    <div class="sm:col-span-5">
                                                        <template x-if="getAvailableValues(rule.subject).length > 0">
                                                            <div class="relative w-full" x-data="{ open: false, search: '' }" @click.outside="open = false" @keydown.escape.window="open = false">
                                                                <button
                                                                    type="button"
                                                                    @click="open = !open"
                                                                    class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-3 text-sm font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                                                                >
                                                                    <span class="truncate" x-text="getValueLabel(rule.subject, rule.value) || '{{ __('blueprints::blueprints.rules.select_value') }}'"></span>
                                                                    <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50 ml-2" />
                                                                </button>

                                                                <div
                                                                    x-show="open"
                                                                    x-cloak
                                                                    class="absolute left-0 top-full mt-1.5 w-full min-w-[200px] rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                                                                >
                                                                    <div class="flex items-center border-b border-border/80 px-2.5 py-1.5 gap-2 bg-muted/20">
                                                                        <x-hugeicons-search-01 class="h-3.5 w-3.5 shrink-0 opacity-50" />
                                                                        <x-ui.input type="text" x-model="search" placeholder="{{ __('blueprints::blueprints.rules.search_value') }}" class="w-full text-xs" />
                                                                    </div>
                                                                    <div class="max-h-56 overflow-y-auto p-1 text-xs space-y-0.5">
                                                                        <template x-for="valOpt in filterValues(getAvailableValues(rule.subject), search)" :key="valOpt.value">
                                                                            <button
                                                                                type="button"
                                                                                @click="rule.value = valOpt.value; open = false; search = ''"
                                                                                class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground hover:bg-accent text-left"
                                                                                :class="String(rule.value) === String(valOpt.value) ? 'bg-primary/10 text-primary font-medium' : ''"
                                                                            >
                                                                                <div class="w-4 h-4 mr-1.5 flex items-center justify-center shrink-0">
                                                                                    <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="String(rule.value) === String(valOpt.value)" />
                                                                                </div>
                                                                                <span x-text="valOpt.label" class="flex-1 truncate"></span>
                                                                            </button>
                                                                        </template>
                                                                        <template x-if="filterValues(getAvailableValues(rule.subject), search).length === 0">
                                                                            <div class="py-4 text-center text-xs text-muted-foreground">
                                                                                {{ __('blueprints::blueprints.rules.no_values') }}
                                                                            </div>
                                                                        </template>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </template>

                                                        <template x-if="getAvailableValues(rule.subject).length === 0">
                                                            <x-ui.input
                                                                type="text"
                                                                class="h-9 text-xs w-full"
                                                                x-model="rule.value"
                                                                placeholder="{{ __('blueprints::blueprints.rules.search_value') }}" />
                                                        </template>
                                                    </div>
                                                </div>

                                                {{-- Remove Rule Button --}}
                                                <x-ui.button variant="ghost-destructive" size="icon" class="shrink-0"
                                                    type="button"
                                                   
                                                    @click="removeRule(groupIdx, ruleIdx)"
                                                    data-tooltip="{{ __('blueprints::blueprints.rules.remove_rule') }}" aria-label="{{ __('blueprints::blueprints.rules.remove_rule') }}">
                                                    <x-hugeicons-delete-02 class="h-4 w-4" />
                                                </x-ui.button>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Add Rule (AND) inside Group --}}
                                    <div class="pt-1">
                                        <x-ui.button variant="ghost" size="sm" class="text-primary"
                                            type="button"
                                            @click="addRuleToGroup(groupIdx)">
                                            <x-hugeicons-add-01 class="h-3.5 w-3.5" />
                                            <span>{{ __('blueprints::blueprints.rules.add_rule') }}</span>
                                        </x-ui.button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Add Group (OR) Button --}}
                        <div class="pt-2">
                            <x-ui.button variant="outline" size="sm" class="text-foreground"
                                type="button"
                                @click="addRuleGroup()">
                                <x-hugeicons-add-01 class="h-4 w-4 text-primary" />
                                <span>{{ __('blueprints::blueprints.rules.add_group') }}</span>
                            </x-ui.button>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- 3. Field Items & Section Builder --}}
                <x-ui.card>
                    <x-card-head
                        icon="layers-01"
                        :description="__('blueprints::blueprints.section_builder.description')"
                    >
                        <x-slot:title>
                            <div class="flex items-center gap-2">
                                <span>{{ __('blueprints::blueprints.section_builder.title') }}</span>
                                <x-ui.badge variant="secondary">
                                    <span x-text="sections.length"></span>
                                    <span x-text="sections.length === 1 ? ' {{ __('blueprints::blueprints.section_builder.default_section_title') }}' : ' seções'"></span>
                                    <template x-if="totalFieldsCount > 0">
                                        <span> • <span x-text="totalFieldsCount"></span> campos</span>
                                    </template>
                                </x-ui.badge>
                            </div>
                        </x-slot:title>
                    </x-card-head>

                    <x-ui.card-content class="space-y-4">
                        {{-- Empty State when no sections exist --}}
                        <template x-if="sections.length === 0">
                            <div class="text-center py-12 px-4 border border-dashed rounded-lg bg-muted/10 flex flex-col items-center justify-center">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary ring-1 ring-primary/20 mb-3.5">
                                    <x-hugeicons-layers-01 class="h-6 w-6" />
                                </div>
                                <h4 class="text-sm font-semibold text-foreground">
                                    {{ __('blueprints::blueprints.section_builder.empty_sections_title') }}
                                </h4>
                                <p class="text-xs text-muted-foreground max-w-sm mt-1 mb-5">
                                    {{ __('blueprints::blueprints.section_builder.empty_sections_description') }}
                                </p>
                                <x-ui.button
                                    type="button"
                                    @click="openCreateSection()"
                                   
                                >
                                    <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                                    <span>{{ __('blueprints::blueprints.section_builder.add_first_section') }}</span>
                                </x-ui.button>
                            </div>
                        </template>

                        {{-- Section Cards List --}}
                        <template x-if="sections.length > 0">
                            <div
                                class="space-y-4"
                                x-init="
                                    $nextTick(() => {
                                        if (window.Sortable) {
                                            new window.Sortable($el, {
                                                handle: '.section-drag-handle',
                                                animation: 150,
                                                onEnd: (evt) => {
                                                    const moved = sections.splice(evt.oldIndex, 1)[0];
                                                    sections.splice(evt.newIndex, 0, moved);
                                                    sections.forEach((s, idx) => s.order = idx);
                                                }
                                            });
                                        }
                                    });
                                "
                            >
                                <template x-for="(section, sIdx) in sections" :key="section.uuid || sIdx">
                                    <div class="group/section relative rounded-xl border border-border/80 bg-card/60 p-4 sm:p-5 shadow-xs transition-all space-y-3.5">
                                        {{-- Section Header --}}
                                        <div class="flex items-center justify-between gap-3 pb-1 border-b border-border/40 select-none">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <x-ui.button variant="ghost" size="icon-sm" class="-ml-1 text-muted-foreground/50 hover:text-foreground shrink-0"
                                                    type="button"
                                                   
                                                    data-tooltip="{{ __('blueprints::blueprints.section_builder.drag_handle') }}" aria-label="{{ __('blueprints::blueprints.section_builder.drag_handle') }}">
                                                    <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                                </x-ui.button>

                                                <h4 class="font-semibold text-sm sm:text-base text-foreground tracking-tight truncate" x-text="section.title || '{{ __('blueprints::blueprints.section_builder.default_section_title') }}'"></h4>

                                                {{-- Placement Badge --}}
                                                <x-ui.badge
                                                    variant="outline"
                                                    class="gap-1 cursor-pointer shrink-0"
                                                    @click="openEditSection(sIdx)"
                                                    title="{{ __('blueprints::blueprints.section_builder.edit_section') }}"
                                                >
                                                    <template x-if="section.placement === 'sidebar'">
                                                        <span class="inline-flex items-center gap-1">
                                                            <x-hugeicons-sidebar-left class="h-3 w-3 text-muted-foreground" />
                                                            <span>{{ __('blueprints::blueprints.section_builder.placement_sidebar') }}</span>
                                                        </span>
                                                    </template>
                                                    <template x-if="section.placement !== 'sidebar'">
                                                        <span class="inline-flex items-center gap-1">
                                                            <x-hugeicons-align-left class="h-3 w-3 text-primary" />
                                                            <span>{{ __('blueprints::blueprints.section_builder.placement_main') }}</span>
                                                        </span>
                                                    </template>
                                                </x-ui.badge>

                                                <template x-if="section.fields && section.fields.length > 0">
                                                    <span class="text-xs text-muted-foreground font-mono hidden sm:inline-block" x-text="'(' + section.fields.length + ')'"></span>
                                                </template>
                                            </div>

                                            {{-- Section Actions --}}
                                            <div class="flex items-center gap-1 shrink-0">
                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    class="w-8 text-muted-foreground hover:text-foreground hover:bg-muted"
                                                    @click="openEditSection(sIdx)"
                                                    data-tooltip="{{ __('blueprints::blueprints.section_builder.edit_section') }}" aria-label="{{ __('blueprints::blueprints.section_builder.edit_section') }}"
                                                >
                                                    <x-hugeicons-pencil-edit-01 class="h-4 w-4" />
                                                </x-ui.button>

                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    class="w-8 text-muted-foreground hover:text-destructive hover:bg-destructive/10"
                                                    @click="confirmDeleteSection(sIdx)"
                                                    data-tooltip="{{ __('blueprints::blueprints.section_builder.delete_section') }}" aria-label="{{ __('blueprints::blueprints.section_builder.delete_section') }}"
                                                >
                                                    <x-hugeicons-delete-02 class="h-4 w-4" />
                                                </x-ui.button>
                                            </div>
                                        </div>

                                        {{-- Field Items inside this Section --}}
                                        <div>
                                            {{-- Empty fields in section --}}
                                            <template x-if="!section.fields || section.fields.length === 0">
                                                <div class="py-6 px-4 border border-dashed rounded-lg bg-muted/10 text-center my-2">
                                                    <p class="text-xs text-muted-foreground italic mb-3">
                                                        {{ __('blueprints::blueprints.section_builder.no_fields_in_section') }}
                                                    </p>
                                                    <x-ui.button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        @click="openCreateDrawer(sIdx)"
                                                       
                                                    >
                                                        <x-hugeicons-add-01 class="mr-2 h-3.5 w-3.5" />
                                                        <span>{{ __('blueprints::blueprints.section_builder.create_field') }}</span>
                                                    </x-ui.button>
                                                </div>
                                            </template>

                                            {{-- Field Grid in 12 Columns --}}
                                            <template x-if="section.fields && section.fields.length > 0">
                                                <div
                                                    class="grid grid-cols-12 gap-2.5"
                                                    x-init="
                                                        $nextTick(() => {
                                                            if (window.Sortable) {
                                                                new window.Sortable($el, {
                                                                    handle: '.field-drag-handle',
                                                                    animation: 150,
                                                                    group: 'blueprint-fields',
                                                                    onEnd: (evt) => {
                                                                        const moved = section.fields.splice(evt.oldIndex, 1)[0];
                                                                        section.fields.splice(evt.newIndex, 0, moved);
                                                                        section.fields.forEach((f, idx) => f.order = idx);
                                                                    }
                                                                });
                                                            }
                                                        });
                                                    "
                                                >
                                                    <template x-for="(field, fIdx) in section.fields" :key="field.uuid || fIdx">
                                                        <div
                                                            class="group relative rounded-xl border border-border/80 bg-card hover:border-primary/50 hover:bg-muted/30 transition-all shadow-xs"
                                                            :class="getWidthColSpan(field.options?.width)"
                                                        >
                                                            <div
                                                                class="flex items-center justify-between px-3.5 py-3 cursor-pointer select-none gap-2 sm:gap-3"
                                                                @click="openEditDrawer(sIdx, fIdx)"
                                                            >
                                                                {{-- Left side: Drag handle, Icon, Label & Identifier --}}
                                                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                                    <x-ui.button variant="ghost" size="icon-sm" class="-ml-1 text-muted-foreground/50 hover:text-foreground shrink-0"
                                                                        type="button"
                                                                       
                                                                        @click.stop
                                                                        data-tooltip="{{ __('blueprints::blueprints.field_builder.drag_handle') }}" aria-label="{{ __('blueprints::blueprints.field_builder.drag_handle') }}">
                                                                        <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                                                    </x-ui.button>

                                                                    <div class="text-muted-foreground group-hover:text-primary transition-colors shrink-0">
                                                                        <template x-if="field.type === 'rich_text'">
                                                                            <svg class="h-4 w-4" viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                                <path d="M 120,492 H 310 c 55.23,0 100,-44.77 100,-100 V 120 c 0,-55.23 -44.77,-100 -100,-100 H 120 c -55.23,0 -100,44.77 -100,100 v 272 c 0,55.23 44.77,100 100,100 Z" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                <path d="M 209,126 H 392" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                <path d="M 120,206 H 392" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                <path d="M 120,286 H 192" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                                                <circle cx="125" cy="126" r="25" fill="currentColor"/>
                                                                            </svg>
                                                                        </template>
                                                                        <template x-if="field.type === 'text'">
                                                                            <x-hugeicons-text-font class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'textarea'">
                                                                            <x-hugeicons-text-align-left class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'number'">
                                                                            <x-hugeicons-hashtag class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'select'">
                                                                            <x-hugeicons-unfold-more class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'checkbox'">
                                                                            <x-hugeicons-tick-02 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'switch'">
                                                                            <x-hugeicons-toggle-on class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'radio'">
                                                                            <x-hugeicons-circle-dot class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'range'">
                                                                            <x-hugeicons-sliders-horizontal class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'color'">
                                                                            <x-hugeicons-paint-board class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'email'">
                                                                            <x-hugeicons-mail-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'url'">
                                                                            <x-hugeicons-link-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'date'">
                                                                            <x-hugeicons-calendar-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'datetime'">
                                                                            <x-hugeicons-clock-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'media'">
                                                                            <x-hugeicons-image-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="field.type === 'repeater'">
                                                                            <x-hugeicons-layers-01 class="h-4 w-4" />
                                                                        </template>
                                                                        <template x-if="!['rich_text','text','textarea','number','select','checkbox','switch','radio','range','color','email','url','date','datetime','media','repeater'].includes(field.type)">
                                                                            <x-hugeicons-file-code class="h-4 w-4" />
                                                                        </template>
                                                                    </div>

                                                                    <div class="flex items-center gap-2 min-w-0 truncate">
                                                                        <span class="text-xs sm:text-sm font-medium text-foreground truncate group-hover:text-primary transition-colors" x-text="field.label || '{{ __('blueprints::blueprints.field_builder.field') }}'"></span>
                                                                        <template x-if="field.is_required">
                                                                            <span class="text-destructive font-bold text-xs shrink-0" data-tooltip="{{ __('blueprints::blueprints.field_builder.required') }}">*</span>
                                                                        </template>
                                                                        <span class="text-[11px] font-mono text-muted-foreground/60 truncate hidden sm:inline-block" x-text="'(' + field.name + ')'"></span>
                                                                    </div>
                                                                </div>

                                                                {{-- Right side: Statamic Width Scrubber, Duplicate, Delete --}}
                                                                <div class="flex items-center gap-2 shrink-0" @click.stop>
                                                                    {{-- Statamic Interactive Width Scrubber --}}
                                                                    <div
                                                                        x-data="{
                                                                            hoveredValue: null,
                                                                            widthOptions: [25, 33, 50, 66, 75, 100],
                                                                            get activeValue() {
                                                                                return this.hoveredValue !== null ? this.hoveredValue : (parseInt(field.options?.width) || 100);
                                                                            }
                                                                        }"
                                                                        @mouseleave="hoveredValue = null"
                                                                        class="group/scrubber relative flex h-7 w-[78px] rounded-md border overflow-hidden select-none cursor-pointer transition-all border-neutral-300 bg-white hover:border-neutral-400 hover:ring-1 hover:ring-primary/30 dark:border-neutral-800/80 dark:bg-neutral-900 dark:hover:border-neutral-500 dark:hover:ring-primary/40 active:scale-[0.98]"
                                                                        :title="'Largura: ' + activeValue + '%'"
                                                                    >
                                                                        <div class="flex w-full h-full">
                                                                            <template x-for="w in widthOptions" :key="w">
                                                                                <div
                                                                                    @mouseenter="hoveredValue = w"
                                                                                    @click.stop="setFieldWidth(sIdx, fIdx, String(w))"
                                                                                    class="flex-1 h-full border-r last:border-r-0 cursor-pointer transition-colors duration-75 border-neutral-300/80 dark:border-neutral-700/90"
                                                                                    :class="activeValue >= w ? 'bg-neutral-200/90 dark:bg-white/20' : 'bg-white dark:bg-neutral-950/70'"
                                                                                ></div>
                                                                            </template>
                                                                        </div>
                                                                        <span class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center text-center font-mono font-semibold text-[11px] text-neutral-900 dark:text-white drop-shadow-xs" x-text="activeValue + '%'"></span>
                                                                    </div>

                                                                    {{-- Duplicate Button --}}
                                                                    <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground/70 hover:text-foreground shrink-0"
                                                                        type="button"
                                                                       
                                                                        @click.stop="duplicateField(sIdx, fIdx)"
                                                                        data-tooltip="{{ __('blueprints::blueprints.field_builder.duplicate_field') }}" aria-label="{{ __('blueprints::blueprints.field_builder.duplicate_field') }}">
                                                                        <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                                                                    </x-ui.button>

                                                                    {{-- Delete Button --}}
                                                                    <x-ui.button variant="ghost-destructive" size="icon-sm" class="text-muted-foreground/70 shrink-0"
                                                                        type="button"
                                                                       
                                                                        @click.stop="removeField(sIdx, fIdx)"
                                                                        data-tooltip="{{ __('blueprints::blueprints.field_builder.delete_field') }}" aria-label="{{ __('blueprints::blueprints.field_builder.delete_field') }}">
                                                                        <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                                                    </x-ui.button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            {{-- Create Field Button at bottom of section --}}
                                            <template x-if="section.fields && section.fields.length > 0">
                                                <div class="pt-3">
                                                    <x-ui.button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        @click="openCreateDrawer(sIdx)"
                                                        class="border-border/80 bg-card hover:bg-muted/50 text-foreground"
                                                    >
                                                        <x-hugeicons-add-01 class="mr-2 h-3.5 w-3.5" />
                                                        <span>{{ __('blueprints::blueprints.section_builder.create_field') }}</span>
                                                    </x-ui.button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Add Section Dashed Button Box --}}
                            <button
                                type="button"
                                @click="openCreateSection()"
                                class="w-full border-2 border-dashed border-border/70 hover:border-primary/60 hover:bg-muted/20 transition-all rounded-xl py-7 flex items-center justify-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground cursor-pointer group mt-4 select-none"
                            >
                                <x-hugeicons-add-01 class="h-4 w-4 transition-transform group-hover:scale-125 text-muted-foreground group-hover:text-primary" />
                                <span>{{ __('blueprints::blueprints.section_builder.add_section') }}</span>
                            </button>
                        </template>

                        {{-- Reorder and Structure Hint --}}
                        <x-ui.alert variant="info" class="mt-4">
                            <x-hugeicons-arrow-up-down class="h-4 w-4" />
                            <x-ui.alert-description>
                                {{ __('blueprints::blueprints.field_builder.reorder_hint') }}
                            </x-ui.alert-description>
                        </x-ui.alert>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Sidebar Column (1 Col) --}}
            <div class="lg:col-span-1 space-y-6">
                {{-- Publishing Card --}}
                <x-ui.card class="gap-2">
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('blueprints::blueprints.create.publishing') }}</x-ui.card-title>
                    </x-ui.card-header>
                    <x-ui.card-content class="space-y-3 p-3.5">
                        <div class="flex items-center justify-start gap-2">
                            <x-save-button :label="$isEdit ? __('blueprints::blueprints.edit.save_button') : __('blueprints::blueprints.create.save_button')" />
                            <x-ui.button variant="outline" as-child>
                                <a href="{{ url("/{$adminDir}/blueprints") }}">
                                    {{ __('blueprints::blueprints.create.cancel_button') }}
                                </a>
                            </x-ui.button>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Status Selection Card (Rich Visual Match) --}}
                <x-ui.card class="gap-2">
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('blueprints::blueprints.fields.status') }}</x-ui.card-title>
                    </x-ui.card-header>
                    <x-ui.card-content class="p-3.5">
                        <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button
                                type="button"
                                @click="open = !open"
                                class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-3 text-sm font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <span class="h-2 w-2 rounded-full" :class="status === 'active' ? 'bg-green-500' : 'bg-amber-500'"></span>
                                    <span x-text="status === 'active' ? '{{ __('blueprints::blueprints.status.active') }}' : '{{ __('blueprints::blueprints.status.draft') }}'"></span>
                                </div>
                                <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50" />
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                class="absolute left-0 top-full mt-1.5 w-full rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                            >
                                <div class="p-1 text-sm space-y-0.5">
                                    <button
                                        type="button"
                                        @click="status = 'active'; open = false"
                                        class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2.5 py-2 text-foreground hover:bg-accent text-left"
                                        :class="status === 'active' ? 'bg-primary/10 text-primary font-medium' : ''"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-green-500 mr-2 shrink-0"></span>
                                        <span class="flex-1">{{ __('blueprints::blueprints.status.active') }}</span>
                                        <x-hugeicons-tick-02 class="h-4 w-4 text-primary" x-show="status === 'active'" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="status = 'draft'; open = false"
                                        class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2.5 py-2 text-foreground hover:bg-accent text-left"
                                        :class="status === 'draft' ? 'bg-primary/10 text-primary font-medium' : ''"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-amber-500 mr-2 shrink-0"></span>
                                        <span class="flex-1">{{ __('blueprints::blueprints.status.draft') }}</span>
                                        <x-hugeicons-tick-02 class="h-4 w-4 text-primary" x-show="status === 'draft'" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>
        </div>
    </form>

    {{-- ========================================================================= --}}
    {{-- MODAL: Section Settings Modal (Create & Edit Section) --}}
    {{-- ========================================================================= --}}
    <x-ui.dialog x-model="sectionModalOpen" max-width="sm:max-w-md" :show-close-button="true">
        <div class="space-y-1">
            <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground" x-text="sectionModalMode === 'create' ? '{{ __('blueprints::blueprints.section_builder.add_section') }}' : '{{ __('blueprints::blueprints.section_builder.edit_section') }}'"></h3>
            <p class="text-xs text-muted-foreground" x-text="sectionModalMode === 'create' ? '{{ __('blueprints::blueprints.section_builder.add_section_desc') }}' : '{{ __('blueprints::blueprints.section_builder.description') }}'"></p>
        </div>

        <div class="space-y-4 pt-1">
            <div class="space-y-2">
                <label for="modal-section-title" class="text-sm font-medium text-foreground">
                    {{ __('blueprints::blueprints.section_builder.section_title') }}
                </label>
                <x-ui.input
                    id="modal-section-title"
                    type="text"
                    x-model="sectionModalData.title"
                    placeholder="{{ __('blueprints::blueprints.section_builder.section_title_placeholder') }}"
                    @keydown.enter.prevent="saveSectionModal()"
                    class="w-full"
                    autofocus />
            </div>

            <div class="space-y-2">
                <label class="text-sm font-medium text-foreground">
                    {{ __('blueprints::blueprints.section_builder.placement') }}
                </label>
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <button
                        type="button"
                        @click="sectionModalData.placement = 'main'"
                        class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-xl border text-left transition-all cursor-pointer select-none"
                        :class="sectionModalData.placement === 'main' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary' : 'border-border/80 bg-card hover:border-muted-foreground/30 hover:bg-muted/30 text-muted-foreground'"
                    >
                        <x-hugeicons-align-left class="h-5 w-5" />
                        <div class="text-center">
                            <span class="text-xs font-semibold block text-foreground">{{ __('blueprints::blueprints.section_builder.placement_main') }}</span>
                            <span class="text-[10px] text-muted-foreground block">(main)</span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="sectionModalData.placement = 'sidebar'"
                        class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-xl border text-left transition-all cursor-pointer select-none"
                        :class="sectionModalData.placement === 'sidebar' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary' : 'border-border/80 bg-card hover:border-muted-foreground/30 hover:bg-muted/30 text-muted-foreground'"
                    >
                        <x-hugeicons-sidebar-left class="h-5 w-5" />
                        <div class="text-center">
                            <span class="text-xs font-semibold block text-foreground">{{ __('blueprints::blueprints.section_builder.placement_sidebar') }}</span>
                            <span class="text-[10px] text-muted-foreground block">(sidebar)</span>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <x-ui.button
                type="button"
                variant="outline"
                @click="sectionModalOpen = false"
               
            >
                {{ __('blueprints::blueprints.section_builder.cancel') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                @click="saveSectionModal()"
               
            >
                <template x-if="sectionModalMode === 'create'">
                    <span class="inline-flex items-center">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('blueprints::blueprints.section_builder.add_section') }}</span>
                    </span>
                </template>
                <template x-if="sectionModalMode !== 'create'">
                    <span class="inline-flex items-center">
                        <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                        <span>{{ __('blueprints::blueprints.section_builder.save_section') }}</span>
                    </span>
                </template>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>

    {{-- ========================================================================= --}}
    {{-- MODAL: Delete Section Confirmation Modal --}}
    {{-- ========================================================================= --}}
    <x-ui.alert-dialog
        x-model="deleteSectionModalOpen"
        title="{{ __('blueprints::blueprints.section_builder.delete_section') }}"
        description="{{ __('blueprints::blueprints.section_builder.delete_section_confirm') }}"
    >
        <x-slot:footer>
            <x-ui.button
                type="button"
                variant="outline"
                @click="deleteSectionModalOpen = false"
               
            >
                {{ __('blueprints::blueprints.section_builder.cancel') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                variant="destructive"
                @click="executeDeleteSection()"
               
            >
                <x-hugeicons-delete-02 class="mr-2 h-4 w-4" />
                <span>{{ __('blueprints::blueprints.table.delete') }}</span>
            </x-ui.button>
        </x-slot:footer>
    </x-ui.alert-dialog>

    {{-- ========================================================================= --}}
    {{-- DRAWER: Field Type Drawer (Slide-Over Picker & Configure) --}}
    {{-- ========================================================================= --}}
    <x-ui.drawer open="drawerOpen" max-width="sm:max-w-xl md:max-w-2xl" :show-close-button="false">
        {{-- Drawer Loading Spinner Overlay --}}
        <div
            x-show="drawerLoading"
            x-cloak
            class="absolute inset-0 bg-card/90 backdrop-blur-xs z-50 flex flex-col items-center justify-center gap-3 transition-opacity"
        >
            <x-hugeicons-loading-03 class="h-8 w-8 text-primary animate-spin" />
            <span class="text-xs font-medium text-muted-foreground">{{ __('blueprints::views.partials_form.loading_settings') }}</span>
        </div>

        {{-- Drawer Header --}}
        <div class="px-6 py-4 border-b border-border flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                    type="button"
                    x-show="drawerStep === 'configure' && activeFieldIndex === null"
                    @click="drawerStep = 'picker'"
                   
                    data-tooltip="{{ __('blueprints::views.partials_form.back_to_type_picker') }}" aria-label="{{ __('blueprints::views.partials_form.back_to_type_picker') }}">
                    <x-hugeicons-arrow-left-01 class="h-4 w-4" />
                </x-ui.button>
                <div>
                    <h3 id="field-drawer-title" class="text-base font-semibold text-foreground" x-text="drawerStep === 'picker' ? '{{ __('blueprints::blueprints.field_builder.fieldtypes_title') }}' : (activeFieldIndex !== null ? '{{ __('blueprints::blueprints.field_builder.save_changes') }}' : '{{ __('blueprints::blueprints.field_builder.add_field') }}')"></h3>
                    <p class="text-xs text-muted-foreground" x-text="drawerStep === 'picker' ? '{{ __('blueprints::blueprints.field_builder.description') }}' : '{{ __('blueprints::blueprints.field_builder.review_settings_hint') }}'"></p>
                </div>
            </div>
            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                type="button"
                @click="drawerOpen = false">
                <x-hugeicons-cancel-01 class="h-5 w-5" />
            </x-ui.button>
        </div>

                {{-- Drawer Body --}}
                <div class="flex-1 overflow-y-auto p-6 space-y-6" x-ref="drawerBody">
                    {{-- STEP 1: PICKER --}}
                    <div x-show="drawerStep === 'picker'" class="space-y-4">
                        {{-- Search Input --}}
                        <div class="relative">
                            <x-hugeicons-search-01 class="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <x-ui.input type="text" x-model="drawerSearch" placeholder="{{ __('blueprints::blueprints.field_builder.search_fieldtypes') }}" class="w-full pl-9 pr-4 text-sm" />
                        </div>

                        {{-- Categories and Field Types Grid --}}
                        <div class="space-y-6">
                            <template x-for="(groupTypes, catName) in fieldTypes" :key="catName">
                                <div class="space-y-2" x-show="filteredGroupTypes(groupTypes).length > 0">
                                    <h4 class="text-sm font-semibold text-foreground" x-text="catName"></h4>
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        <template x-for="t in filteredGroupTypes(groupTypes)" :key="t.value || t.type">
                                            <button
                                                type="button"
                                                @click="selectDrawerType(t.value || t.type)"
                                                class="group flex w-full cursor-pointer items-center gap-3 rounded-lg border bg-card p-2.5 text-left transition-colors hover:border-primary/40 hover:bg-accent/50 focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                <div class="h-9 w-9 rounded-md bg-muted flex items-center justify-center text-muted-foreground group-hover:text-primary group-hover:bg-primary/10 transition-colors shrink-0">
                                                    <template x-if="(t.value || t.type) === 'rich_text'">
                                                        <svg class="h-4 w-4" viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M 120,492 H 310 c 55.23,0 100,-44.77 100,-100 V 120 c 0,-55.23 -44.77,-100 -100,-100 H 120 c -55.23,0 -100,44.77 -100,100 v 272 c 0,55.23 44.77,100 100,100 Z" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M 209,126 H 392" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M 120,206 H 392" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M 120,286 H 192" stroke="currentColor" stroke-width="40" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <circle cx="125" cy="126" r="25" fill="currentColor"/>
                                                        </svg>
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'text'">
                                                        <x-hugeicons-text-font class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'textarea'">
                                                        <x-hugeicons-text-align-left class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'number'">
                                                        <x-hugeicons-hashtag class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'select'">
                                                        <x-hugeicons-unfold-more class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'checkbox'">
                                                        <x-hugeicons-tick-02 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'switch'">
                                                        <x-hugeicons-toggle-on class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'radio'">
                                                        <x-hugeicons-circle-dot class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'range'">
                                                        <x-hugeicons-sliders-horizontal class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'color'">
                                                        <x-hugeicons-paint-board class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'email'">
                                                        <x-hugeicons-mail-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'url'">
                                                        <x-hugeicons-link-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'date'">
                                                        <x-hugeicons-calendar-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'datetime'">
                                                        <x-hugeicons-clock-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'media'">
                                                        <x-hugeicons-image-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="(t.value || t.type) === 'repeater'">
                                                        <x-hugeicons-layers-01 class="h-4 w-4" />
                                                    </template>
                                                    <template x-if="!['rich_text','text','textarea','number','select','checkbox','switch','radio','range','color','email','url','date','datetime','media','repeater'].includes(t.value || t.type)">
                                                        <x-hugeicons-file-code class="h-4 w-4" />
                                                    </template>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-sm font-medium text-foreground truncate" x-text="t.label"></p>
                                                    <p class="text-[11px] font-mono text-muted-foreground truncate" x-text="t.value || t.type"></p>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- STEP 2: CONFIGURE --}}
                    <div x-show="drawerStep === 'configure'" class="space-y-6">
                        {{-- Tabs --}}
                        <div class="flex border-b border-border gap-4">
                            <button
                                type="button"
                                @click="drawerTab = 'settings'"
                                :class="drawerTab === 'settings' ? 'border-primary text-primary font-semibold' : 'border-transparent text-muted-foreground hover:text-foreground'"
                                class="pb-2.5 text-xs font-medium border-b-2 transition-colors cursor-pointer"
                            >
                                {{ __('blueprints::blueprints.field_builder.tabs.settings') }}
                            </button>
                            <button
                                type="button"
                                @click="drawerTab = 'validation'"
                                :class="drawerTab === 'validation' ? 'border-primary text-primary font-semibold' : 'border-transparent text-muted-foreground hover:text-foreground'"
                                class="pb-2.5 text-xs font-medium border-b-2 transition-colors cursor-pointer"
                            >
                                {{ __('blueprints::blueprints.field_builder.tabs.validation') }}
                            </button>
                        </div>

                        {{-- Tab: Settings --}}
                        <div x-show="drawerTab === 'settings'" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-foreground">
                                        {{ __('blueprints::blueprints.field_builder.field_label') }} <span class="text-destructive">*</span>
                                    </label>
                                    <x-ui.input
                                        type="text"
                                        x-model="currentField.label"
                                        @input="onFieldLabelChange($event.target.value)"
                                        :placeholder="__('blueprints::views.form.e_g_secondary_title')"
                                        class="w-full text-xs h-9"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-foreground">
                                        {{ __('blueprints::blueprints.field_builder.field_name') }} <span class="text-destructive">*</span>
                                    </label>
                                    <x-ui.input
                                        type="text"
                                        x-model="currentField.name"
                                        @input="currentField._customName = true"
                                        :placeholder="__('blueprints::views.form.e_g_subtitle')"
                                        class="w-full text-xs font-mono h-9"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Standard Custom Select for Field Type --}}
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-foreground">
                                        {{ __('blueprints::blueprints.field_builder.field_type') }}
                                    </label>
                                    <div class="relative w-full" x-data="{ open: false, search: '' }" @click.outside="open = false" @keydown.escape.window="open = false">
                                        <button
                                            type="button"
                                            @click="open = !open; if (open) $nextTick(() => $refs.typeSearch?.focus())"
                                            class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-card px-3 text-xs font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer transition-colors"
                                        >
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="truncate font-medium text-foreground" x-text="getFieldTypeLabel(currentField.type)"></span>
                                                <span class="text-[11px] font-mono text-muted-foreground/60 truncate" x-text="'(' + currentField.type + ')'"></span>
                                            </div>
                                            <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50 ml-2" />
                                        </button>

                                        <div
                                            x-show="open"
                                            x-cloak
                                            x-transition:enter="transition ease-out duration-100"
                                            x-transition:enter-start="transform opacity-0 scale-95"
                                            x-transition:enter-end="transform opacity-100 scale-100"
                                            x-transition:leave="transition ease-in duration-75"
                                            x-transition:leave-start="transform opacity-100 scale-100"
                                            x-transition:leave-end="transform opacity-0 scale-95"
                                            class="absolute left-0 top-full mt-1.5 w-full min-w-[240px] rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                                        >
                                            <div class="flex items-center border-b border-border/80 px-2.5 py-1.5 gap-2 bg-muted/20">
                                                <x-hugeicons-search-01 class="h-3.5 w-3.5 shrink-0 opacity-50" />
                                                <x-ui.input x-ref="typeSearch" type="text" x-model="search" placeholder="{{ __('blueprints::blueprints.field_builder.search_fieldtypes') }}" class="w-full text-xs" />
                                            </div>
                                            <div class="max-h-56 overflow-y-auto p-1 text-xs space-y-1">
                                                <template x-for="(groupTypes, catName) in fieldTypes" :key="catName">
                                                    <div x-show="filterTypeOptions(groupTypes, search).length > 0">
                                                        <div class="px-2 pt-1.5 pb-0.5 text-xs font-medium text-muted-foreground" x-text="catName"></div>
                                                        <template x-for="t in filterTypeOptions(groupTypes, search)" :key="t.value || t.type">
                                                            <button
                                                                type="button"
                                                                @click="changeFieldTypeInConfigure(t.value || t.type); open = false"
                                                                class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground hover:bg-accent hover:text-accent-foreground text-left transition-colors"
                                                                :class="currentField.type === (t.value || t.type) ? 'bg-primary/10 text-primary font-medium' : ''"
                                                            >
                                                                <div class="w-4 h-4 mr-2 flex items-center justify-center shrink-0">
                                                                    <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="currentField.type === (t.value || t.type)" />
                                                                </div>
                                                                <span x-text="t.label" class="flex-1 truncate"></span>
                                                                <span class="text-[10px] font-mono text-muted-foreground ml-2 shrink-0" x-text="t.value || t.type"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Standard Width Button Pills --}}
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="text-xs font-medium text-foreground">
                                            {{ __('blueprints::blueprints.field_builder.width') }}
                                        </label>
                                        <span class="text-[11px] font-mono font-semibold text-primary" x-text="(currentField.options?.width || '100') + '%'"></span>
                                    </div>
                                    <div class="grid grid-cols-6 gap-1 h-9">
                                        <template x-for="w in [
                                            { val: '100', label: '100%' },
                                            { val: '75', label: '75%' },
                                            { val: '66', label: '66%' },
                                            { val: '50', label: '50%' },
                                            { val: '33', label: '33%' },
                                            { val: '25', label: '25%' },
                                        ]" :key="w.val">
                                            <button
                                                type="button"
                                                @click="currentField.options.width = w.val"
                                                class="cursor-pointer h-full rounded-md border text-xs font-medium flex items-center justify-center transition-all select-none"
                                                :class="(currentField.options?.width || '100') === w.val ? 'border-primary bg-primary/10 text-primary font-semibold ring-1 ring-primary/30 shadow-xs' : 'border-border/70 bg-card hover:bg-muted/40 text-muted-foreground hover:text-foreground'"
                                                x-tooltip="w.label" :aria-label="w.label"
                                            >
                                                <span x-text="w.label"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-medium text-foreground">
                                    {{ __('blueprints::blueprints.field_builder.instructions') }}
                                </label>
                                <x-ui.input
                                    type="text"
                                    x-model="currentField.instructions"
                                    placeholder="{{ __('blueprints::blueprints.field_builder.instructions_placeholder') }}"
                                    class="w-full text-xs h-9"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-foreground">
                                        {{ __('blueprints::blueprints.field_builder.placeholder') }}
                                    </label>
                                    <x-ui.input
                                        type="text"
                                        x-model="currentField.placeholder"
                                        placeholder="{{ __('blueprints::blueprints.field_builder.placeholder_placeholder') }}"
                                        class="w-full text-xs h-9"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-xs font-medium text-foreground">
                                        {{ __('blueprints::blueprints.field_builder.default_value') }}
                                    </label>
                                    <x-ui.input
                                        type="text"
                                        x-model="currentField.default_value"
                                        placeholder="{{ __('blueprints::blueprints.field_builder.default_value_placeholder') }}"
                                        class="w-full text-xs h-9"
                                    />
                                </div>
                            </div>

                            {{-- Options Builder for Select / Radio / Checkbox (Visual + Bulk Sync) --}}
                            <div
                                x-show="['select', 'radio', 'checkbox'].includes(currentField.type)"
                                class="p-3.5 rounded-xl border border-border/80 bg-muted/20 space-y-3"
                            >
                                <div class="flex items-center justify-between pb-1">
                                    <span class="text-xs font-semibold text-foreground">{{ __('blueprints::blueprints.field_builder.choices_label') }}</span>
                                    <div class="flex items-center gap-1 bg-muted rounded-md p-0.5 text-[11px]">
                                        <button
                                            type="button"
                                            @click="choicesMode = 'visual'"
                                            class="px-2 py-0.5 rounded cursor-pointer transition-colors"
                                            :class="choicesMode === 'visual' ? 'bg-card text-foreground font-semibold shadow-xs' : 'text-muted-foreground'"
                                        >
                                            {{ __('blueprints::blueprints.field_builder.visual') }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="syncToBulk(); choicesMode = 'bulk'"
                                            class="px-2 py-0.5 rounded cursor-pointer transition-colors"
                                            :class="choicesMode === 'bulk' ? 'bg-card text-foreground font-semibold shadow-xs' : 'text-muted-foreground'"
                                        >
                                            {{ __('blueprints::blueprints.field_builder.bulk') }}
                                        </button>
                                    </div>
                                </div>

                                {{-- Visual Choices Tab --}}
                                <div x-show="choicesMode === 'visual'" class="space-y-2">
                                    <template x-for="(opt, oIdx) in (currentField.options.choices || [])" :key="oIdx">
                                        <div class="flex items-center gap-2">
                                            <x-ui.input type="text" x-model="opt.value" placeholder="{{ __('blueprints::blueprints.field_builder.key_placeholder') }}" class="w-1/2 text-xs font-mono" />
                                            <x-ui.input type="text" x-model="opt.label" placeholder="{{ __('blueprints::blueprints.field_builder.label_placeholder') }}" class="w-1/2 text-xs" />
                                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                                type="button"
                                                @click="removeDrawerOption(oIdx)">
                                                <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                            </x-ui.button>
                                        </div>
                                    </template>

                                    <x-ui.button variant="ghost" size="sm" class="text-primary"
                                        type="button"
                                        @click="addDrawerOption()">
                                        <x-hugeicons-add-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('blueprints::blueprints.field_builder.add_option') }}</span>
                                    </x-ui.button>
                                </div>

                                {{-- Bulk Choices Tab --}}
                                <div x-show="choicesMode === 'bulk'" class="space-y-1.5">
                                    <p class="text-[11px] text-muted-foreground">{{ __('blueprints::blueprints.field_builder.bulk_help') }}</p>
                                    <x-ui.textarea rows="4" x-model="choicesBulkText" @input="syncFromBulk()" placeholder="ativo: Ativo&#10;inativo: Inativo" class="font-mono text-xs" />
                                </div>
                            </div>

                            {{-- Repeater Sub-fields Builder --}}
                            <div
                                x-show="currentField.type === 'repeater'"
                                class="p-3.5 rounded-xl border border-border/80 bg-muted/20 space-y-3"
                            >
                                <div class="flex items-center justify-between pb-1">
                                    <span class="text-xs font-semibold text-foreground">{{ __('blueprints::blueprints.field_builder.repeater_subfields') }}</span>
                                    <x-ui.button variant="ghost" size="sm" class="text-primary"
                                        type="button"
                                        @click="addDrawerSubfield()">
                                        <x-hugeicons-add-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('blueprints::blueprints.field_builder.add_subfield') }}</span>
                                    </x-ui.button>
                                </div>

                                <div class="space-y-2">
                                    <template x-for="(sub, sIdx) in (currentField.sub_fields || [])" :key="sIdx">
                                        <div class="flex items-center gap-2 p-2 rounded-lg border border-border/60 bg-card">
                                            <x-ui.input type="text" x-model="sub.label" placeholder="{{ __('blueprints::blueprints.field_builder.table_label') }}" class="flex-1 text-xs" />
                                            <x-ui.input type="text" x-model="sub.name" placeholder="{{ __('blueprints::blueprints.field_builder.table_name') }}" class="w-32 text-xs font-mono" />
                                            <div class="relative w-36 shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                                                <button
                                                    type="button"
                                                    @click="open = !open"
                                                    class="flex h-8 w-full items-center justify-between rounded-md border border-input bg-background px-2.5 text-xs font-normal shadow-xs hover:border-primary/50 focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer"
                                                >
                                                    <span class="truncate" x-text="sub.type === 'textarea' ? 'Área de Texto' : (sub.type === 'number' ? 'Número' : (sub.type === 'media' ? 'Mídia' : (sub.type === 'url' ? 'URL' : 'Texto')))"></span>
                                                    <x-hugeicons-unfold-more class="h-3.5 w-3.5 shrink-0 opacity-50 ml-1" />
                                                </button>
                                                <div
                                                    x-show="open"
                                                    x-cloak
                                                    class="absolute left-0 top-full mt-1 w-full rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden p-1 text-xs space-y-0.5"
                                                >
                                                    <template x-for="st in [
                                                        { val: 'text', label: 'Texto' },
                                                        { val: 'textarea', label: 'Área de Texto' },
                                                        { val: 'number', label: 'Número' },
                                                        { val: 'media', label: 'Mídia / Imagem' },
                                                        { val: 'url', label: 'URL' },
                                                    ]" :key="st.val">
                                                        <button
                                                            type="button"
                                                            @click="sub.type = st.val; open = false"
                                                            class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1 text-foreground hover:bg-accent text-left"
                                                            :class="sub.type === st.val ? 'bg-primary/10 text-primary font-medium' : ''"
                                                        >
                                                            <div class="w-3.5 h-3.5 mr-1.5 flex items-center justify-center shrink-0">
                                                                <x-hugeicons-tick-02 class="h-3 w-3 text-primary" x-show="sub.type === st.val" />
                                                            </div>
                                                            <span x-text="st.label" class="flex-1 truncate"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <x-ui.button variant="ghost-destructive" size="icon-sm"
                                                type="button"
                                                @click="removeDrawerSubfield(sIdx)">
                                                <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                            </x-ui.button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Range Constraints (Min, Max, Step) --}}
                            <div x-show="currentField.type === 'range'" class="p-3.5 rounded-xl border border-border/80 bg-muted/20 space-y-3">
                                <span class="text-xs font-semibold text-foreground block">{{ __('blueprints::blueprints.field_builder.range_settings') }}</span>
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="space-y-1">
                                        <label class="text-[11px] text-muted-foreground">{{ __('blueprints::blueprints.field_builder.min') }}</label>
                                        <x-ui.input type="number" x-model="currentField.options.min" class="h-8 text-xs" />
                                    </div>
                                    <div class="space-y-1">
                                        <label class="text-[11px] text-muted-foreground">{{ __('blueprints::blueprints.field_builder.max') }}</label>
                                        <x-ui.input type="number" x-model="currentField.options.max" class="h-8 text-xs" />
                                    </div>
                                    <div class="space-y-1">
                                        <label class="text-[11px] text-muted-foreground">{{ __('blueprints::blueprints.field_builder.step') }}</label>
                                        <x-ui.input type="number" x-model="currentField.options.step" class="h-8 text-xs" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Tab: Validation & Rules --}}
                        <div x-show="drawerTab === 'validation'" class="space-y-4">
                            <div class="flex items-center justify-between p-3.5 rounded-xl border border-border/80 bg-card/60">
                                <div class="space-y-0.5">
                                    <span class="text-xs font-semibold text-foreground block">{{ __('blueprints::blueprints.field_builder.required') }}</span>
                                    <span class="text-[11px] text-muted-foreground">{{ __('blueprints::blueprints.field_builder.required_help') }}</span>
                                </div>
                                <x-ui.switch
                                    x-model="currentField.is_required"
                                    :checked="false"
                                />
                            </div>
                        </div>
                    </div>
                </div>

        {{-- Drawer Footer --}}
        <div class="px-6 py-4 border-t border-border flex items-center justify-between bg-card">
            <x-ui.button
                type="button"
                variant="outline"
                @click="drawerOpen = false"
               
            >
                {{ __('blueprints::blueprints.section_builder.cancel') }}
            </x-ui.button>
            <x-ui.button
                type="button"
                x-show="drawerStep === 'configure'"
                @click="saveDrawerField()"
               
            >
                <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                <span>{{ __('blueprints::blueprints.field_builder.save_field') }}</span>
            </x-ui.button>
        </div>
    </x-ui.drawer>
</div>

