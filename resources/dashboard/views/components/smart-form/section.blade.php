@props([
    'section',
    'values' => [],
    'errors' => null,
])

@php
    $title = $section['title'] ?? null;
    $description = $section['description'] ?? null;
    $icon = $section['icon'] ?? 'sliders-horizontal';
    $fields = $section['fields'] ?? [];
    $visibleFields = array_filter($fields, fn($f) => empty($f['hidden']) || ($f['type'] ?? '') === 'hidden');
@endphp

<x-ui.card>
    @if($title || $description)
        <x-card-head
            :icon="$icon"
            :title="$title ?? ''"
            :description="$description" />
    @endif

    <x-ui.card-content>
        <div class="grid grid-cols-12 gap-4">
            @foreach($visibleFields as $field)
                @php
                    $fieldName = $field['name'];
                    $fieldVal = old($fieldName, $values[$fieldName] ?? $field['default'] ?? null);
                    $fieldError = null;
                    if (isset($errors) && $errors->has($fieldName)) {
                        $fieldError = $errors->first($fieldName);
                    }
                @endphp
                <x-smart-form.field
                    :field="$field"
                    :value="$fieldVal"
                    :error="$fieldError" />
            @endforeach
        </div>
    </x-ui.card-content>
</x-ui.card>
