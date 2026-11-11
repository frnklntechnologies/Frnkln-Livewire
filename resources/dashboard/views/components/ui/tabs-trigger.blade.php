@props([
    'value' => '',
    'class' => '',
])

<button
    type="button"
    data-slot="tabs-trigger"
    @click="activeTab = '{{ $value }}'"
    :class="activeTab === '{{ $value }}' ? 'bg-background dark:text-foreground text-foreground shadow-sm' : 'text-foreground dark:text-muted-foreground'"
    {{ $attributes->merge(['class' => 'inline-flex h-[calc(100%-1px)] flex-1 items-center justify-center gap-1.5 rounded-md border border-transparent px-2 py-1 text-sm font-medium whitespace-nowrap transition-[color,box-shadow] cursor-pointer ' . $class]) }}
>
    {{ $slot }}
</button>

