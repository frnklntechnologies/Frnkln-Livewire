@props([
    'blueprints' => [],
    'model' => null,
    'placement' => 'main',
    'entityType' => 'page',
    'template' => 'default',
    'context' => [],
])

@php
    $isSidebarSlot = str_contains($placement, 'sidebar');
@endphp

@once
    <script>
        (function () {
            if (typeof window.frnklnBlueprintVisibility !== 'undefined') {
                return;
            }

            window.frnklnBlueprintVisibility = function (el) {
                let rules = [];
                let entityType = '';
                let initialTemplate = 'default';

                if (el && el.dataset) {
                    try {
                        rules = JSON.parse(el.dataset.rules || '[]');
                    } catch (e) {
                        rules = [];
                    }
                    entityType = el.dataset.entityType || '';
                    initialTemplate = el.dataset.initialTemplate || 'default';
                } else if (typeof el === 'object') {
                    rules = el.rules || [];
                    entityType = el.entityType || '';
                    initialTemplate = el.initialTemplate || 'default';
                }

                return {
                    rules: rules,
                    entityType: entityType,
                    currentTemplate: initialTemplate,
                    selectedCategories: [],

                    init() {
                        const rootEl = this.$el || el;
                        if (rootEl && rootEl.dataset) {
                            try {
                                if (!this.rules || this.rules.length === 0) {
                                    this.rules = JSON.parse(rootEl.dataset.rules || '[]');
                                }
                            } catch (e) {}
                            if (!this.entityType) {
                                this.entityType = rootEl.dataset.entityType || '';
                            }
                            if (!this.currentTemplate) {
                                this.currentTemplate = rootEl.dataset.initialTemplate || 'default';
                            }
                        }

                        const readCurrent = () => {
                            const tplEl = document.querySelector('input[name="template"], select[name="template"]');
                            if (tplEl && tplEl.value) {
                                this.currentTemplate = String(tplEl.value);
                            }
                            this.syncCategories();
                        };

                        readCurrent();
                        if (typeof this.$nextTick === 'function') {
                            this.$nextTick(readCurrent);
                        }
                        setTimeout(readCurrent, 50);
                        setTimeout(readCurrent, 150);

                        window.addEventListener('combobox-changed', (e) => {
                            if (e.detail && e.detail.name === 'template') {
                                this.currentTemplate = String(e.detail.value ?? '');
                            }
                        });

                        document.addEventListener('change', (e) => {
                            if (e.target && e.target.name === 'template') {
                                this.currentTemplate = String(e.target.value ?? '');
                            }
                            if (e.target && (e.target.name === 'categories[]' || e.target.name === 'category_id')) {
                                this.syncCategories();
                            }
                        });

                        document.addEventListener('input', (e) => {
                            if (e.target && e.target.name === 'template') {
                                this.currentTemplate = String(e.target.value ?? '');
                            }
                        });
                    },

                    syncCategories() {
                        const catInputs = document.querySelectorAll('input[name="categories[]"]:checked, input[name="category_id"]:checked');
                        const vals = [];
                        catInputs.forEach((i) => vals.push(String(i.value)));
                        this.selectedCategories = vals;
                    },

                    get isVisible() {
                        if (!this.rules || this.rules.length === 0) {
                            return true;
                        }

                        const groups = {};
                        this.rules.forEach((r) => {
                            const grp = r.rule_group ?? 0;
                            if (!groups[grp]) {
                                groups[grp] = [];
                            }
                            groups[grp].push(r);
                        });

                        const groupKeys = Object.keys(groups);
                        if (groupKeys.length === 0) {
                            return true;
                        }

                        return groupKeys.some((grpKey) => {
                            const groupRules = groups[grpKey];

                            return groupRules.every((rule) => {
                                const subject = rule.subject;
                                const op = rule.operator;
                                const targetVal = String(rule.value ?? '').trim().toLowerCase();

                                if (subject === 'page_template') {
                                    const cur = String(this.currentTemplate || 'default').trim().toLowerCase();
                                    return op === '==' ? (cur === targetVal) : (cur !== targetVal);
                                }

                                if (subject === 'model_name') {
                                    const cur = String(this.entityType || '').trim().toLowerCase();
                                    const norm = (v) => {
                                        v = (v || '').trim().toLowerCase();
                                        if (v === 'post' || v === 'blog_post' || v === 'posts') return 'blog_post';
                                        if (v === 'page' || v === 'pages') return 'page';
                                        return v;
                                    };
                                    return op === '==' ? (norm(cur) === norm(targetVal)) : (norm(cur) !== norm(targetVal));
                                }

                                if (subject === 'blog_category') {
                                    if (!this.selectedCategories || this.selectedCategories.length === 0) {
                                        return true;
                                    }
                                    const contains = this.selectedCategories.map(c => String(c).trim().toLowerCase()).includes(targetVal);
                                    return op === '==' ? contains : !contains;
                                }

                                return true;
                            });
                        });
                    },
                };
            };

            if (window.Alpine) {
                window.Alpine.data('frnklnBlueprintVisibility', window.frnklnBlueprintVisibility);
            } else {
                document.addEventListener('alpine:init', () => {
                    window.Alpine.data('frnklnBlueprintVisibility', window.frnklnBlueprintVisibility);
                });
            }
        })();
    </script>
@endonce

@if(!empty($blueprints))
    <div class="space-y-6">
        @foreach($blueprints as $blueprint)
            @php
                $allSections = $blueprint->sections ?? collect();
                // Filter sections strictly matching current slot placement (sidebar vs main)
                $sections = $allSections->filter(function ($section) use ($blueprint, $isSidebarSlot) {
                    $secPlacement = $section->placement ?: ($blueprint->placement ?: 'main');
                    return $isSidebarSlot ? str_contains($secPlacement, 'sidebar') : ! str_contains($secPlacement, 'sidebar');
                });

                $rulesData = ($blueprint->rules ?? collect())->map(fn ($r) => [
                    'rule_group' => (int) ($r->rule_group ?? 0),
                    'subject' => (string) $r->subject,
                    'operator' => (string) $r->operator,
                    'value' => (string) $r->value,
                ])->values()->all();
            @endphp

            @if($sections->isNotEmpty())
                @foreach($sections as $section)
                    @if($section->fields->isNotEmpty())
                        <div
                            class="blueprint-section-wrapper transition-all duration-200"
                            data-rules="{{ json_encode($rulesData) }}"
                            data-entity-type="{{ $entityType }}"
                            data-initial-template="{{ $template }}"
                            x-data="frnklnBlueprintVisibility($el)"
                            x-show="isVisible"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                        >
                            <x-ui.card class="gap-2">
                                @if($isSidebarSlot)
                                    <x-ui.card-header>
                                        <x-ui.card-title>{{ $section->title }}</x-ui.card-title>
                                        @if($section->description)
                                            <x-ui.card-description>{{ $section->description }}</x-ui.card-description>
                                        @endif
                                    </x-ui.card-header>
                                @else
                                    <x-card-head
                                        icon="layers-01"
                                        :title="$section->title"
                                        :description="$section->description" />
                                @endif
                                <x-ui.card-content :class="$isSidebarSlot ? 'space-y-4 p-3.5' : 'space-y-4'">
                                <div class="grid grid-cols-12 gap-4">
                                    @foreach($section->fields as $field)
                                        @php
                                            $width = (int) ($field->options['width'] ?? 100);
                                            $colSpan = match(true) {
                                                $width <= 25 => 'col-span-12 sm:col-span-3',
                                                $width <= 33 => 'col-span-12 sm:col-span-4',
                                                $width <= 50 => 'col-span-12 sm:col-span-6',
                                                $width <= 66 => 'col-span-12 sm:col-span-8',
                                                $width <= 75 => 'col-span-12 sm:col-span-9',
                                                default => 'col-span-12',
                                            };
                                            $fieldName = 'blueprints[' . $field->name . ']';

                                            $modelVal = null;
                                            if (is_object($model) && method_exists($model, 'getBlueprintValue')) {
                                                $modelVal = $model->getBlueprintValue($field->name);
                                            } elseif (is_array($model)) {
                                                $modelVal = $model['blueprints'][$field->name] ?? ($model[$field->name] ?? null);
                                                if ($modelVal === null && (!empty($model['numeric_id']) || !empty($model['_id']) || !empty($model['id']))) {
                                                    static $cachedValues = null;
                                                    if ($cachedValues === null) {
                                                        $numericModelId = $model['numeric_id'] ?? $model['_id'] ?? (isset($model['id']) && is_numeric($model['id']) ? (int) $model['id'] : null);
                                                        if ($numericModelId === null && !empty($model['id']) && is_string($model['id'])) {
                                                            $entityInfo = app(\Plugins\Blueprints\Registries\EntityRegistry::class)->get($entityType);
                                                            $entityModelClass = $entityInfo['model'] ?? null;
                                                            if ($entityModelClass && class_exists($entityModelClass) && method_exists($entityModelClass, 'findByIdentifier')) {
                                                                $numericModelId = $entityModelClass::findByIdentifier($model['id'])?->getKey();
                                                            }
                                                        }
                                                        if ($numericModelId !== null && is_numeric($numericModelId)) {
                                                            $cachedValues = \Plugins\Blueprints\Models\BlueprintValue::where('model_id', (int) $numericModelId)
                                                                ->pluck('value', 'field_name')
                                                                ->toArray();
                                                        } else {
                                                            $cachedValues = [];
                                                        }
                                                    }
                                                    $modelVal = $cachedValues[$field->name] ?? null;
                                                }
                                            }
                                            $fieldValue = old('blueprints.' . $field->name, $modelVal ?? $field->default_value);

                                            $rawChoices = $field->options['choices'] ?? $field->options['options'] ?? [];
                                            $choices = [];
                                            foreach ($rawChoices as $c) {
                                                if (is_array($c)) {
                                                    $val = (string) ($c['value'] ?? $c['key'] ?? '');
                                                    $lbl = (string) ($c['label'] ?? $val);
                                                } else {
                                                    $val = (string) $c;
                                                    $lbl = (string) $c;
                                                }
                                                $choices[] = ['value' => $val, 'label' => $lbl];
                                            }
                                        @endphp
                                        <div class="{{ $colSpan }} space-y-1.5">
                                            @if($field->type !== 'switch')
                                                <div class="flex items-center justify-between">
                                                    <label for="bp_{{ $field->name }}" class="text-xs font-medium text-foreground">
                                                        {{ $field->label }}
                                                        @if($field->is_required)
                                                            <span class="text-destructive font-bold">*</span>
                                                        @endif
                                                    </label>
                                                </div>
                                            @endif

                                            {{-- Field Types Handlers --}}
                                            @if($field->type === 'textarea')
                                                <x-ui.textarea
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :placeholder="$field->placeholder"
                                                    rows="3"
                                                    class="w-full text-xs"
                                                >{{ $fieldValue }}</x-ui.textarea>

                                            @elseif($field->type === 'rich_text')
                                                <x-ui.rich-text-editor
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    height="min-h-[220px]"
                                                    :placeholder="$field->placeholder" />

                                            @elseif($field->type === 'switch')
                                                <div class="flex items-center gap-3 p-3 rounded-xl border border-border/80 bg-card/60 transition-colors">
                                                    <x-ui.switch
                                                        id="bp_{{ $field->name }}"
                                                        name="{{ $fieldName }}"
                                                        value="1"
                                                        :checked="(bool)$fieldValue" />
                                                    <div class="space-y-0.5">
                                                        <label for="bp_{{ $field->name }}" class="text-sm font-medium text-foreground cursor-pointer block">
                                                            {{ $field->label }}
                                                            @if($field->is_required)
                                                                <span class="text-destructive font-bold">*</span>
                                                            @endif
                                                        </label>
                                                        @if($field->instructions)
                                                            <p class="text-xs text-muted-foreground">{{ $field->instructions }}</p>
                                                        @endif
                                                    </div>
                                                </div>

                                            @elseif($field->type === 'select')
                                                <x-ui.select id="bp_{{ $field->name }}" name="{{ $fieldName }}" class="w-full text-xs h-9">
                                                    <option value="">{{ $field->placeholder ?: 'Selecione uma opção' }}</option>
                                                    @foreach($choices as $choice)
                                                        <option value="{{ $choice['value'] }}" @selected((string)$fieldValue === (string)$choice['value'])>
                                                            {{ $choice['label'] }}
                                                        </option>
                                                    @endforeach
                                                </x-ui.select>

                                            @elseif($field->type === 'checkbox')
                                                @if(!empty($choices))
                                                    @php
                                                        $selectedChoices = is_array($fieldValue) ? $fieldValue : (is_string($fieldValue) ? json_decode($fieldValue, true) ?? [$fieldValue] : []);
                                                        $selectedChoices = array_map('strval', (array)$selectedChoices);
                                                    @endphp
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-0.5">
                                                        @foreach($choices as $choice)
                                                            @php
                                                                $isChoiceChecked = in_array((string)$choice['value'], $selectedChoices);
                                                            @endphp
                                                            <label class="flex items-center gap-3 p-3 rounded-xl border border-border/80 bg-card/60 hover:bg-muted/40 transition-all cursor-pointer text-sm">
                                                                <x-ui.checkbox
                                                                    name="{{ $fieldName }}[]"
                                                                    value="{{ $choice['value'] }}"
                                                                    :checked="$isChoiceChecked" />
                                                                <span class="font-medium text-foreground text-xs leading-none">{{ $choice['label'] }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <label class="flex items-center justify-between p-3 rounded-xl border border-border/80 bg-card/60 cursor-pointer transition-colors">
                                                        <div class="flex items-center gap-3">
                                                            <x-ui.checkbox
                                                                id="bp_{{ $field->name }}"
                                                                name="{{ $fieldName }}"
                                                                value="1"
                                                                :checked="(bool)$fieldValue" />
                                                            <span class="text-xs font-medium text-foreground">{{ $field->label }}</span>
                                                        </div>
                                                    </label>
                                                @endif

                                            @elseif($field->type === 'radio')
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-0.5">
                                                    @foreach($choices as $choice)
                                                        @php
                                                            $isRadioSelected = (string)$fieldValue === (string)$choice['value'];
                                                        @endphp
                                                        <div class="p-3 rounded-xl border border-border/80 bg-card/60 hover:bg-muted/40 transition-all text-xs [&>label]:w-full">
                                                            <x-ui.radio
                                                                :name="$fieldName"
                                                                :value="$choice['value']"
                                                                :checked="$isRadioSelected"
                                                                :label="$choice['label']" />
                                                        </div>
                                                    @endforeach
                                                </div>

                                            @elseif($field->type === 'range')
                                                @php
                                                    $min = (float) ($field->options['min'] ?? 0);
                                                    $max = (float) ($field->options['max'] ?? 100);
                                                    $step = (float) ($field->options['step'] ?? 1);
                                                    $currentRangeVal = (float) ($fieldValue ?: $min);
                                                @endphp
                                                <div class="space-y-2 pt-1" x-data="{ rangeVal: {{ $currentRangeVal }} }">
                                                    <div class="flex items-center justify-between text-xs text-muted-foreground">
                                                        <span>{{ $min }}</span>
                                                        <x-ui.badge variant="primary" x-text="rangeVal"></x-ui.badge>
                                                        <span>{{ $max }}</span>
                                                    </div>
                                                    <input
                                                        type="range"
                                                        id="bp_{{ $field->name }}"
                                                        name="{{ $fieldName }}"
                                                        min="{{ $min }}"
                                                        max="{{ $max }}"
                                                        step="{{ $step }}"
                                                        x-model="rangeVal"
                                                        class="w-full h-2 bg-muted rounded-lg appearance-none cursor-pointer accent-primary" />
                                                </div>

                                            @elseif($field->type === 'color')
                                                @php
                                                    $presetColors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4', '#64748b', '#0f172a', '#ffffff'];
                                                    $currentColor = $fieldValue ?: '#3b82f6';
                                                @endphp
                                                <div class="space-y-2.5" x-data="{ color: '{{ $currentColor }}' }">
                                                    <div class="flex items-center gap-3">
                                                        <input
                                                            type="color"
                                                            x-model="color"
                                                            class="h-9 w-9 rounded-md border border-input cursor-pointer p-0.5 bg-transparent" />
                                                        <x-ui.input
                                                            type="text"
                                                            id="bp_{{ $field->name }}"
                                                            name="{{ $fieldName }}"
                                                            x-model="color"
                                                            class="font-mono uppercase text-xs w-32 tracking-wider h-9"
                                                            maxlength="7" />
                                                        <span class="text-xs text-muted-foreground hidden sm:inline">
                                                            {{ __('blueprints::views.partials_slot_fields.color_hint') }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="text-[11px] text-muted-foreground mr-1">{{ __('blueprints::views.slot_fields.suggestions') }}</span>
                                                        @foreach($presetColors as $preset)
                                                            <x-ui.button variant="outline" size="icon-xs"
                                                                type="button"
                                                                @click="color = '{{ $preset }}'"
                                                               
                                                                style="background-color: {{ $preset }}"
                                                                data-tooltip="{{ $preset }}" aria-label="{{ $preset }}"></x-ui.button>
                                                        @endforeach
                                                    </div>
                                                </div>

                                            @elseif($field->type === 'media')
                                                <x-ui.media-image-input
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    :placeholder="$field->placeholder ?: __('client.select_media')" />

                                            @elseif($field->type === 'number')
                                                <x-ui.input
                                                    type="number"
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    :placeholder="$field->placeholder"
                                                    class="h-9 text-xs" />

                                            @elseif($field->type === 'date')
                                                <x-ui.date-picker
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    class="h-9 text-xs" />

                                            @elseif($field->type === 'datetime')
                                                <x-ui.date-picker
                                                    type="datetime"
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    class="h-9 text-xs" />

                                            @elseif($field->type === 'email')
                                                <x-ui.input
                                                    type="email"
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    :placeholder="$field->placeholder ?: 'exemplo@dominio.com'"
                                                    class="h-9 text-xs" />

                                            @elseif($field->type === 'url')
                                                <x-ui.input
                                                    type="url"
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    :placeholder="$field->placeholder ?: 'https://exemplo.com'"
                                                    class="h-9 text-xs" />

                                            @else
                                                <x-ui.input
                                                    type="text"
                                                    id="bp_{{ $field->name }}"
                                                    name="{{ $fieldName }}"
                                                    :value="$fieldValue"
                                                    :placeholder="$field->placeholder"
                                                    class="h-9 text-xs" />
                                            @endif

                                            @if($field->instructions && $field->type !== 'switch')
                                                <p class="text-[11px] text-muted-foreground">{{ $field->instructions }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </x-ui.card-content>
                        </x-ui.card>
                    </div>
                @endif
            @endforeach
        @endif
    @endforeach
</div>
@endif
