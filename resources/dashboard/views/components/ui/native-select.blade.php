@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => null,
    'size' => 'default',
    'class' => '',
    'placeholder' => null,
    'searchable' => null,
    'disabled' => false,
    'native' => false,
])

@php
    $finalOptions = $options;
    $slotHtml = trim((string) $slot);
    $selectedVal = $value;

    if (is_null($finalOptions) && !empty($slotHtml)) {
        $parsed = [];
        if (preg_match_all('/<option\b([^>]*)>(.*?)<\/option>/is', $slotHtml, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $attrs = $m[1];
                $label = trim(html_entity_decode(strip_tags($m[2])));
                $val = '';
                if (preg_match('/value=(["\'])(.*?)\1/i', $attrs, $vm)) {
                    $val = $vm[2];
                } elseif (preg_match('/value=([^\s>]+)/i', $attrs, $vm)) {
                    $val = $vm[1];
                } else {
                    $val = $label;
                }
                if (preg_match('/\bselected\b/i', $attrs) && is_null($selectedVal)) {
                    $selectedVal = $val;
                }
                $parsed[] = [
                    'value' => $val,
                    'label' => $label,
                ];
            }
            if (!empty($parsed)) {
                $finalOptions = $parsed;
            }
        }
    }

    $slotHasDynamicOptions = str_contains($slotHtml, '<template');
    $sizeClasses = $size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-9 px-3 text-sm';

    $isSearchable = is_null($searchable) 
        ? (!empty($finalOptions) && count($finalOptions) > 7) 
        : (bool) $searchable;
@endphp

@if($native)
    <div class="relative w-full">
        <select
            @if($name) name="{{ $name }}" @endif
            @if($id) id="{{ $id }}" @endif
            @disabled($disabled)
            {{ $attributes->whereStartsWith(['x-', ':', '@', 'wire:']) }}
            class="flex {{ $sizeClasses }} w-full rounded-md border border-input bg-card py-1 shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none pr-8 cursor-pointer {{ $class }}"
        >
            @if($placeholder)
                <option value="" disabled {{ is_null($selectedVal) || $selectedVal === '' ? 'selected' : '' }}>{{ $placeholder }}</option>
            @endif
            @if($slotHasDynamicOptions)
                {{ $slot }}
            @else
                @foreach($finalOptions ?? [] as $opt)
                    <option value="{{ $opt['value'] }}" {{ (string)$selectedVal === (string)$opt['value'] ? 'selected' : '' }}>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            @endif
        </select>
        <x-hugeicons-unfold-more class="pointer-events-none absolute right-2.5 top-1/2 h-4 w-4 -translate-y-1/2 opacity-50 text-muted-foreground" />
    </div>
@else
    <x-ui.combobox
        :name="$name"
        :id="$id"
        :value="$selectedVal"
        :options="$finalOptions ?? []"
        :size="$size"
        :placeholder="$placeholder ?? __('client.select_option')"
        :searchable="$isSearchable"
        :disabled="$disabled"
        :class="$class"
        {{ $attributes }}
    />
@endif
