@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => null,
    'size' => 'default',
    'class' => '',
    'placeholder' => null,
    'searchPlaceholder' => 'Pesquisar...',
    'emptyText' => 'Nenhum resultado encontrado.',
    'searchable' => null,
    'disabled' => false,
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

    $isSearchable = is_null($searchable) 
        ? (!empty($finalOptions) && count($finalOptions) > 7) 
        : (bool) $searchable;
@endphp

<x-ui.combobox
    :name="$name"
    :id="$id"
    :value="$selectedVal"
    :options="$finalOptions ?? []"
    :placeholder="$placeholder ?? __('client.select_option')"
    :search-placeholder="$searchPlaceholder"
    :empty-text="$emptyText"
    :searchable="$isSearchable"
    :disabled="$disabled"
    :class="$class"
    {{ $attributes }}
/>
