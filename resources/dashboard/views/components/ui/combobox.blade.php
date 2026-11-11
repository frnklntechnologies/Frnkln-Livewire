{{--
    Combobox (select padrão do dashboard).

    Uso estático: :options="[...]" + name/value/x-model.
    Uso reativo (Alpine), ex. Builder:
        ::value="expr"          → valor selecionado acompanha a expressão Alpine
        @change="... $event.target.value ..."  → disparado ao escolher (também $event.detail)
        options-from="expr"     → opções dinâmicas (array de {value,label} ou {id,name}); somadas às :options estáticas
        size="sm"               → variante compacta
    `options-from` e `::value` não podem conter aspas duplas.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => [],
    'optionsFrom' => null,
    'size' => 'default',
    'placeholder' => __('client.select_option'),
    'searchPlaceholder' => 'Pesquisar...',
    'emptyText' => 'Nenhum resultado encontrado.',
    'searchable' => true,
    'disabled' => false,
    'class' => '',
])

@php
    $id = $id ?? ($name ? 'cb_' . str_replace(['[', ']', '.'], '_', $name) . '_' . uniqid() : 'cb_' . uniqid());
    $normalizedOptions = [];

    foreach ($options as $key => $opt) {
        if (is_array($opt)) {
            $normalizedOptions[] = [
                'value' => (string) ($opt['value'] ?? $opt['id'] ?? $key),
                'label' => (string) ($opt['label'] ?? $opt['title'] ?? $opt['name'] ?? $opt['value'] ?? $key),
                'subtext' => isset($opt['subtext']) ? (string) $opt['subtext'] : null,
                'icon' => $opt['icon'] ?? null,
            ];
        } elseif (is_object($opt)) {
            $normalizedOptions[] = [
                'value' => (string) ($opt->value ?? $opt->id ?? $key),
                'label' => (string) ($opt->label ?? $opt->title ?? $opt->name ?? $opt->value ?? $key),
                'subtext' => isset($opt->subtext) ? (string) $opt->subtext : null,
                'icon' => $opt->icon ?? null,
            ];
        } elseif (is_string($key) && !is_numeric($key)) {
            $normalizedOptions[] = [
                'value' => (string) $key,
                'label' => (string) $opt,
                'subtext' => null,
                'icon' => null,
            ];
        } else {
            $normalizedOptions[] = [
                'value' => (string) $opt,
                'label' => (string) $opt,
                'subtext' => null,
                'icon' => null,
            ];
        }
    }

    $initialVal = old($name, $value ?? '');
    if (is_array($initialVal)) {
        $initialVal = $initialVal[0] ?? '';
    }
    $initialVal = (string) $initialVal;

    $valueExpression = $attributes->get(':value') ?? $attributes->get('x-bind:value');
    $isChangeListener = fn ($attributeValue, string $attributeName): bool => str_starts_with($attributeName, '@change') || str_starts_with($attributeName, 'x-on:change');
    $changeListeners = $attributes->filter($isChangeListener);
    $buttonAttributes = $attributes
        ->except(['name', 'id', 'value', 'class', 'options', 'optionsFrom', 'options-from', 'size', 'searchable', 'disabled', 'placeholder', 'searchPlaceholder', 'emptyText', ':value', 'x-bind:value'])
        ->filter(fn ($attributeValue, string $attributeName): bool => ! $isChangeListener($attributeValue, $attributeName))
        ->whereDoesntStartWith(['x-model', 'wire:model']);

    $isSmall = $size === 'sm';
    $triggerSizeClasses = $isSmall ? 'h-8 px-2.5 text-xs' : 'h-9 px-3 text-sm';
    $listTextClass = $isSmall ? 'text-xs' : 'text-sm';
@endphp

<div
    class="relative w-full"
    x-modelable="selectedValue"
    {{ $attributes->whereStartsWith(['x-model', 'wire:model']) }}
    {{ $changeListeners }}
    x-data="{
        open: false,
        search: '',
        selectedValue: @js($initialVal),
        staticOptions: @js($normalizedOptions),
        disabled: @js($disabled),
        placement: 'bottom',

        normalizeOptions(list) {
            return (Array.isArray(list) ? list : []).map((o) => (o !== null && typeof o === 'object')
                ? {
                    value: String(o.value ?? o.id ?? ''),
                    label: String(o.label ?? o.title ?? o.name ?? o.value ?? o.id ?? ''),
                    subtext: o.subtext ?? null,
                    icon: o.icon ?? null,
                }
                : { value: String(o), label: String(o), subtext: null, icon: null });
        },

        get options() {
            @if ($optionsFrom)
                return this.staticOptions.concat(this.normalizeOptions({!! $optionsFrom !!}));
            @else
                return this.staticOptions;
            @endif
        },

        get selectedOption() {
            return this.options.find(o => String(o.value) === String(this.selectedValue)) || null;
        },

        get selectedLabel() {
            return this.selectedOption ? this.selectedOption.label : '';
        },

        get filteredOptions() {
            if (!this.search.trim()) return this.options;
            const q = this.search.toLowerCase().trim();
            return this.options.filter(o =>
                o.label.toLowerCase().includes(q) ||
                String(o.value).toLowerCase().includes(q) ||
                (o.subtext && o.subtext.toLowerCase().includes(q))
            );
        },

        toggleOpen() {
            if (this.disabled) return;
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => {
                    if (this.$refs.searchInput) {
                        this.$refs.searchInput.focus();
                    }
                    if (this.$refs.popover) {
                        const rect = this.$el.getBoundingClientRect();
                        const popHeight = this.$refs.popover.offsetHeight || 160;
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const spaceAbove = rect.top;
                        this.placement = (spaceBelow < popHeight && spaceAbove > spaceBelow) ? 'top' : 'bottom';
                    }
                });
            }
        },

        select(val) {
            if (this.disabled) return;
            this.selectedValue = val;
            this.open = false;
            this.search = '';
            const input = this.$refs.hiddenInput;
            input.value = val;
            input.dispatchEvent(new CustomEvent('input', { bubbles: true, detail: val }));
            input.dispatchEvent(new CustomEvent('change', { bubbles: true, detail: val }));
            window.dispatchEvent(new CustomEvent('combobox-changed', {
                detail: { name: @js($name), value: val }
            }));
        }
    }"
    @if ($valueExpression)
        x-effect="selectedValue = String(({!! $valueExpression !!}) ?? '')"
    @endif
    @keydown.escape.window="open = false"
    @click.away="open = false"
>
    <input
        type="hidden"
        @if ($name) name="{{ $name }}" @endif
        :value="selectedValue"
        value="{{ $initialVal }}"
        x-ref="hiddenInput" />

    {{-- Trigger Button --}}
    <button
        type="button"
        id="{{ $id }}"
        @click="toggleOpen()"
        :disabled="disabled"
        role="combobox"
        :aria-expanded="open"
        class="flex {{ $triggerSizeClasses }} w-full items-center justify-between rounded-md border border-input bg-transparent dark:bg-input/30 py-1 shadow-xs placeholder:text-muted-foreground focus:outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 text-left transition-[color,box-shadow] {{ $class }}"
        {{ $buttonAttributes }}
    >
        <span class="truncate flex items-center gap-2 flex-1 mr-2">
            <template x-if="selectedOption && selectedOption.icon">
                <span class="size-4 shrink-0 flex items-center justify-center opacity-80" x-html="selectedOption.icon"></span>
            </template>
            <span
                x-text="selectedLabel || @js($placeholder)"
                class="truncate"
                :class="!selectedLabel ? 'text-muted-foreground' : 'text-foreground font-medium'"
            ></span>
        </span>
        <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50" />
    </button>

    {{-- Popover Dropdown (Command) --}}
    <div
        x-ref="popover"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        :class="placement === 'top' ? 'bottom-full mb-1.5' : 'top-full mt-1.5'"
        class="absolute left-0 w-full min-w-0 rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
    >
        @if($searchable)
            {{-- Command Input Search --}}
            <div class="flex items-center border-b border-border/80 px-3 py-2 gap-2 bg-muted/20">
                <x-hugeicons-search-01 class="h-4 w-4 shrink-0 opacity-50" />
                <input
                    x-ref="searchInput"
                    type="text"
                    x-model="search"
                    @input.stop
                    @change.stop
                    placeholder="{{ $searchPlaceholder }}"
                    class="flex h-6 w-full rounded-md bg-transparent text-xs text-foreground placeholder:text-muted-foreground focus:outline-none"
                    @keydown.enter.prevent="if (filteredOptions.length > 0) select(filteredOptions[0].value)" />
                <button
                    type="button"
                    x-show="search.length > 0"
                    @click="search = ''; $refs.searchInput.focus()"
                    class="p-0.5 text-muted-foreground hover:text-foreground cursor-pointer"
                >
                    <x-hugeicons-cancel-01 class="h-3 w-3" />
                </button>
            </div>
        @endif

        {{-- Command List Items --}}
        <div class="max-h-60 overflow-y-auto p-1 {{ $listTextClass }} space-y-0.5">
            <template x-for="item in filteredOptions" :key="item.value">
                <button
                    type="button"
                    @click="select(item.value)"
                    class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground outline-none transition-colors hover:bg-accent hover:text-accent-foreground text-left"
                    :class="String(selectedValue) === String(item.value) ? 'bg-primary/10 text-primary font-medium' : ''"
                >
                    <div class="w-4 h-4 mr-2 flex items-center justify-center shrink-0">
                        <x-hugeicons-tick-02
                            class="h-3.5 w-3.5 text-primary"
                            x-show="String(selectedValue) === String(item.value)" />
                    </div>
                    <template x-if="item.icon">
                        <span class="mr-2 size-4 shrink-0 flex items-center justify-center text-muted-foreground" x-html="item.icon"></span>
                    </template>
                    <span x-text="item.label" class="flex-1 truncate"></span>
                    <template x-if="item.subtext">
                        <span x-text="item.subtext" class="text-[10px] text-muted-foreground ml-2 shrink-0"></span>
                    </template>
                </button>
            </template>

            {{-- Command Empty --}}
            <template x-if="filteredOptions.length === 0">
                <div class="py-6 text-center text-xs text-muted-foreground">
                    {{ $emptyText }}
                </div>
            </template>
        </div>
    </div>
</div>
