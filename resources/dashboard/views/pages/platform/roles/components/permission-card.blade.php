@props([
    'group',
    'selected' => [],
])

@php
    $groupId = is_array($group) ? ($group['id'] ?? '') : ($group->id ?? '');
    $groupLabel = is_array($group) ? ($group['label'] ?? '') : ($group->label ?? '');
    $items = is_array($group) ? ($group['items'] ?? []) : ($group->items ?? []);
    if (!is_array($items)) {
        $items = (array) $items;
    }
    $subgroups = is_array($group) ? ($group['subgroups'] ?? []) : ($group->subgroups ?? []);

    // Flatten all permission strings in this card
    $allItems = [];
    if (!empty($items)) {
        $allItems = array_values($items);
    } elseif (!empty($subgroups)) {
        foreach ($subgroups as $sg) {
            $sgItems = is_array($sg) ? ($sg['items'] ?? []) : ($sg->items ?? []);
            foreach ((array) $sgItems as $item) {
                $allItems[] = $item;
            }
        }
    }
@endphp

<div
    x-data="{
        isExpanded: false,
        items: {{ json_encode($allItems) }},
        isAllSelected() {
            return this.items.length > 0 && this.items.every(i => selectedPermissions.includes(i));
        },
        toggleAll() {
            if (this.isAllSelected()) {
                selectedPermissions = selectedPermissions.filter(p => !this.items.includes(p));
            } else {
                this.items.forEach(i => {
                    if (!selectedPermissions.includes(i)) selectedPermissions.push(i);
                });
            }
        },
        toggle(perm) {
            if (selectedPermissions.includes(perm)) {
                selectedPermissions = selectedPermissions.filter(p => p !== perm);
            } else {
                selectedPermissions.push(perm);
            }
        }
    }"
    @toggle-all-permission-cards.window="isExpanded = $event.detail.expanded"
    class="rounded-xl border border-border/80 bg-card overflow-hidden py-0 shadow-2xs"
>
    <div class="flex items-center justify-between p-4">
        <div class="flex items-center gap-3 flex-1 cursor-pointer select-none" @click="isExpanded = !isExpanded">
            <x-ui.button variant="ghost" size="icon-xs" class="text-muted-foreground shrink-0"
                type="button">
                <x-hugeicons-chevron-down class="h-4 w-4 transition-transform duration-200"
                    x-bind:class="isExpanded ? 'rotate-180' : ''" />
            </x-ui.button>
            <div class="flex flex-col">
                <span class="font-medium text-sm text-foreground">{{ $groupLabel }}</span>
                <span class="text-xs text-muted-foreground">
                    {{ count($allItems) }} {{ __('platform.role_management.permissions') }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <x-ui.checkbox
                id="select-all-{{ $groupId }}"
                x-bind:checked="isAllSelected()"
                @change="toggleAll()" />
        </div>
    </div>

    <div
        x-show="isExpanded"
        x-collapse x-cloak
        class="border-t border-border/60 p-4 bg-muted/20 space-y-3"
    >
        @if(!empty($items))
            <div class="space-y-2">
                @foreach($items as $item)
                    @php
                        $parts = explode('.', $item);
                        $itemLabel = ucwords(str_replace('_', ' ', end($parts)));
                    @endphp
                    <div class="flex items-center justify-between p-2 rounded-lg bg-card/60 hover:bg-card border border-border/40 transition-colors">
                        <label for="perm_{{ $item }}" class="text-xs font-medium text-foreground cursor-pointer flex-1">
                            {{ $itemLabel }}
                            <span class="text-[10px] text-muted-foreground block font-mono">{{ $item }}</span>
                        </label>
                        <x-ui.checkbox
                            name="permissions[]"
                            id="perm_{{ $item }}"
                            value="{{ $item }}"
                            x-bind:checked="selectedPermissions.includes('{{ $item }}')"
                            @change="toggle('{{ $item }}')" />
                    </div>
                @endforeach
            </div>
        @elseif(!empty($subgroups))
            @foreach($subgroups as $sg)
                @php
                    $sgLabel = is_array($sg) ? ($sg['label'] ?? '') : ($sg->label ?? '');
                    $sgItems = is_array($sg) ? ($sg['items'] ?? []) : ($sg->items ?? []);
                @endphp
                <div class="space-y-2">
                    <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wider">{{ $sgLabel }}</p>
                    @foreach((array)$sgItems as $item)
                        @php
                            $parts = explode('.', $item);
                            $itemLabel = ucwords(str_replace('_', ' ', end($parts)));
                        @endphp
                        <div class="flex items-center justify-between p-2 rounded-lg bg-card/60 hover:bg-card border border-border/40 transition-colors">
                            <label for="perm_{{ $item }}" class="text-xs font-medium text-foreground cursor-pointer flex-1">
                                {{ $itemLabel }}
                                <span class="text-[10px] text-muted-foreground block font-mono">{{ $item }}</span>
                            </label>
                            <x-ui.checkbox
                                name="permissions[]"
                                id="perm_{{ $item }}"
                                value="{{ $item }}"
                                x-bind:checked="selectedPermissions.includes('{{ $item }}')"
                                @change="toggle('{{ $item }}')" />
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>
</div>
