@props([
    'field',
    'value' => null,
    'error' => null,
])

@php
    $type = $field['type'] ?? 'text';
    $name = $field['name'];
    $label = $field['label'] ?? $name;
    $required = !empty($field['required']);
    $disabled = !empty($field['disabled']);
    $readonly = !empty($field['readonly']);
    $placeholder = $field['placeholder'] ?? null;
    $help = $field['help'] ?? null;
    $span = (int) ($field['span'] ?? 12);
    $extra = $field['extra'] ?? [];

    $spanClasses = [
        1 => 'col-span-12 md:col-span-1',
        2 => 'col-span-12 md:col-span-2',
        3 => 'col-span-12 md:col-span-3',
        4 => 'col-span-12 md:col-span-4',
        5 => 'col-span-12 md:col-span-5',
        6 => 'col-span-12 md:col-span-6',
        7 => 'col-span-12 md:col-span-7',
        8 => 'col-span-12 md:col-span-8',
        9 => 'col-span-12 md:col-span-9',
        10 => 'col-span-12 md:col-span-10',
        11 => 'col-span-12 md:col-span-11',
        12 => 'col-span-12 md:col-span-12',
    ];
    $colSpanClass = $spanClasses[$span] ?? 'col-span-12 md:col-span-12';
@endphp

@if($type === 'hidden')
    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
@else
    <div class="{{ $colSpanClass }}">
        <div class="space-y-1.5">
            @if(!in_array($type, ['checkbox', 'toggle']))
                <label for="{{ $name }}" id="{{ $name }}-label" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    {{ $label }}
                    @if($required)
                        <span class="text-red-500 ml-1">*</span>
                    @endif
                </label>
            @endif

            {{-- Built-in field types --}}
            @switch($type)
                @case('text')
                @case('email')
                @case('password')
                @case('number')
                    <x-ui.input
                        :type="$type"
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder"
                        :disabled="$disabled"
                        :readonly="$readonly"
                        :required="$required" />
                    @break

                {{-- Links accept site paths (/contato), anchors and mailto:/tel:, which a native type="url" input
                     rejects (silently blocking the submit when the field sits in a hidden tab). The format is
                     validated on the server. --}}
                @case('url')
                    <x-ui.input
                        type="text"
                        inputmode="url"
                        autocomplete="off"
                        spellcheck="false"
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder"
                        :disabled="$disabled"
                        :readonly="$readonly"
                        :required="$required" />
                    @break

                @case('date')
                @case('datetime')
                    <x-ui.date-picker
                        :type="$type"
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder"
                        :disabled="$disabled"
                        :readonly="$readonly"
                        :required="$required" />
                    @break

                @case('slug')
                    <x-ui.slug-input
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :source="$field['source'] ?? null"
                        :prefix="$extra['prefix'] ?? null"
                        :placeholder="$placeholder ?: 'slug'"
                        :disabled="$disabled"
                        :readonly="$readonly" />
                    @break

                @case('textarea')
                    <x-ui.textarea
                        :name="$name"
                        :id="$name"
                        rows="4"
                        :placeholder="$placeholder"
                        :disabled="$disabled"
                        :readonly="$readonly"
                        :required="$required"
                    >{{ $value }}</x-ui.textarea>
                    @break

                @case('image_select')
                    {{-- Visual choice (theme options): one card per option, with its preview image. --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-1" role="radiogroup" aria-labelledby="{{ $name }}-label">
                        @foreach($field['options'] ?? [] as $opt)
                            @php
                                $val = (string) ($opt['value'] ?? '');
                                $isChecked = (string) $value === $val;
                                $optionId = $name.'_option_'.$loop->index;
                            @endphp
                            <div class="rounded-xl border bg-card/60 p-2 transition-colors has-checked:border-primary has-checked:ring-1 has-checked:ring-primary/30 hover:bg-muted/40">
                                @if(! empty($opt['image']))
                                    <label for="{{ $optionId }}" class="block cursor-pointer">
                                        <img src="{{ $opt['image'] }}" alt="" loading="lazy" class="mb-2 aspect-video w-full rounded-lg border object-cover bg-muted">
                                    </label>
                                @endif
                                <x-ui.radio :id="$optionId" :name="$name" :value="$val" :checked="$isChecked" :disabled="$disabled" :label="$opt['label'] ?? $val" />
                            </div>
                        @endforeach
                    </div>
                    @break

                @case('font')
                @case('select')
                    @php
                        $selectOptions = [];
                        foreach ($field['options'] ?? [] as $opt) {
                            $selectOptions[] = [
                                'value' => (string) ($opt['value'] ?? ''),
                                'label' => (string) ($opt['label'] ?? $opt['value'] ?? ''),
                            ];
                        }
                    @endphp
                    <x-ui.combobox
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :options="$selectOptions"
                        :placeholder="$placeholder ?: __('client.select_option')"
                        :searchable="count($selectOptions) > 7"
                        :disabled="$disabled"
                        :required="$required"
                    />
                    @break

                @case('multi_select')
                    @php
                        $arr = is_array($value) ? $value : ($value ? explode(',', (string) $value) : []);
                    @endphp
                    <div class="flex flex-wrap gap-2 rounded-md border border-input p-3">
                        @foreach($field['options'] ?? [] as $opt)
                            @php
                                $val = (string) ($opt['value'] ?? '');
                                $optLabel = $opt['label'] ?? $val;
                                $checked = in_array($val, $arr);
                            @endphp
                            <x-ui.checkbox
                                :name="$name.'[]'"
                                :value="$val"
                                :checked="$checked"
                                :disabled="$disabled"
                                :label="$optLabel" />
                        @endforeach
                    </div>
                    @break

                @case('checkbox')
                    <x-ui.checkbox
                        :name="$name"
                        :id="$name"
                        value="1"
                        :checked="!empty($value)"
                        :disabled="$disabled">
                        {{ $label }}
                        @if($required)
                            <span class="text-destructive ml-1">*</span>
                        @endif
                    </x-ui.checkbox>
                    @break

                @case('toggle')
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <span class="text-sm font-medium">
                                {{ $label }}
                                @if($required)
                                    <span class="text-red-500 ml-1">*</span>
                                @endif
                            </span>
                            @if($help)
                                <p class="text-xs text-muted-foreground">{{ $help }}</p>
                            @endif
                        </div>
                        <x-ui.switch
                            :name="$name"
                            :id="$name"
                            :checked="!empty($value)"
                            :disabled="$disabled" />
                    </div>
                    @break

                @case('radio')
                    <div class="space-y-2 pt-1">
                        @foreach($field['options'] ?? [] as $opt)
                            @php
                                $val = (string) ($opt['value'] ?? '');
                                $optLabel = $opt['label'] ?? $val;
                                $checked = (string) $value === $val;
                            @endphp
                            <x-ui.radio
                                :name="$name"
                                :value="$val"
                                :checked="$checked"
                                :disabled="$disabled"
                                :label="$optLabel" />
                        @endforeach
                    </div>
                    @break

                @case('range')
                    @php
                        $min = (int) ($extra['min'] ?? 0);
                        $max = (int) ($extra['max'] ?? 100);
                        $step = (int) ($extra['step'] ?? 1);
                        $currentVal = $value !== null && $value !== '' ? (int) $value : $min;
                    @endphp
                    <div x-data="{ currentVal: {{ $currentVal }} }" class="space-y-1.5 pt-1">
                        <div class="flex items-center justify-between text-xs text-muted-foreground">
                            <span>{{ $min }}</span>
                            <x-ui.badge variant="neutral" x-text="currentVal">
                                {{ $currentVal }}
                            </x-ui.badge>
                            <span>{{ $max }}</span>
                        </div>
                        <input
                            type="range"
                            name="{{ $name }}"
                            id="{{ $name }}"
                            min="{{ $min }}"
                            max="{{ $max }}"
                            step="{{ $step }}"
                            x-model="currentVal"
                            @disabled($disabled)
                            class="w-full h-2 bg-muted rounded-lg appearance-none cursor-pointer accent-primary" />
                    </div>
                    @break

                @case('color')
                    <div x-data="{ color: '{{ $value ?: '#000000' }}' }" class="flex items-center gap-3">
                        <input
                            type="color"
                            x-model="color"
                            @disabled($disabled)
                            class="h-10 w-14 rounded-md border border-border p-1 cursor-pointer bg-background" />
                        <x-ui.input
                            type="text"
                            :name="$name"
                            :id="$name"
                            x-model="color"
                            placeholder="#000000"
                            :disabled="$disabled"
                            class="font-mono uppercase text-xs w-32" />
                    </div>
                    @break

                @case('currency')
                    <x-ui.currency-input
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :currency-prefix="$extra['currencyPrefix'] ?? 'R$'"
                        :disabled="$disabled" />
                    @break

                @case('phone')
                    <x-ui.phone-input
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :disabled="$disabled" />
                    @break

                @case('rich_text')
                @case('editor')
                @case('wysiwyg')
                    <x-ui.rich-text-editor
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder" />
                    @break

                @case('tags')
                @case('tags_input')
                    <x-ui.tags-input
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder ?: 'Adicionar tag...'"
                        :disabled="$disabled" />
                    @break

                @case('image')
                @case('media')
                    <x-ui.media-image-input
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder ?: 'Selecionar imagem...'"
                        :disabled="$disabled" />
                    @break

                @default
                    <x-ui.input
                        type="text"
                        :name="$name"
                        :id="$name"
                        :value="$value"
                        :placeholder="$placeholder"
                        :disabled="$disabled" />
            @endswitch

            @if($help && $type !== 'toggle' && !$error)
                <p class="text-xs text-muted-foreground">{{ $help }}</p>
            @endif

            @if($error)
                <p class="text-xs text-red-600 font-medium">{{ $error }}</p>
            @endif
        </div>
    </div>
@endif
