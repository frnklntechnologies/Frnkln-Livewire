@props([
    'column',
    'row',
    'isPrimary' => false,
    'editUrl' => null,
    'hasBulkActions' => false,
])

@php
    $rowArr = is_array($row) ? $row : (array) $row;
    $colName = $column['name'];
    $rawVal = $rowArr[$colName] ?? null;
    if ($rawVal instanceof \BackedEnum) {
        $value = $rawVal->value;
    } elseif ($rawVal instanceof \UnitEnum) {
        $value = $rawVal->name;
    } else {
        $value = $rawVal;
    }

    $isArray = is_array($value) || (is_string($value) && str_starts_with(trim($value), '[') && str_ends_with(trim($value), ']') && ($decoded = json_decode($value, true)) !== null && is_array($decoded));
    $badgeList = $isArray ? (is_array($value) ? $value : $decoded) : null;

    $strVal = is_scalar($value) ? (string) $value : (is_null($value) ? '' : json_encode($value));
    $lock = $rowArr['_lock'] ?? null;
    $isLocked = !empty($lock['is_locked']);
    $isCurrent = !empty($lock['is_current_user']);
    $userName = $lock['user_name'] ?? __('common.user');
    $tooltipText = $isCurrent
        ? (__('common.you_are_editing'))
        : (__('common.user_is_editing', ['user' => $userName]));
@endphp

<div class="flex items-center gap-2 {{ ($column['align'] ?? '') === 'right' ? 'justify-end' : (($column['align'] ?? '') === 'center' ? 'justify-center' : '') }}">
    @if($isPrimary && !$hasBulkActions && $isLocked)
        <span class="inline-flex items-center text-amber-600 dark:text-amber-400 cursor-help shrink-0 animate-pulse" data-tooltip="{{ $tooltipText }}">
            <x-hugeicons-lock-key class="h-4 w-4" />
        </span>
    @endif

    <div class="min-w-0 {{ ($column['align'] ?? '') === 'right' ? 'text-right' : (($column['align'] ?? '') === 'center' ? 'text-center' : '') }}">
        @if(($colName === 'permissions_count' || $colName === 'permissions') && array_key_exists('permissions', $rowArr) && is_array($rowArr['permissions']))
            @php
                $perms = $rowArr['permissions'];
                $count = count($perms);
            @endphp
            <x-ui.hover-card align="start" width="w-80">
                <x-slot:trigger>
                    <x-ui.badge variant="secondary" class="cursor-pointer gap-1.5">
                        <span>{{ __('platform.role_management.permission_count', ['count' => $count]) ?: ($count . ' ' . __('platform.roles.fields.permissions')) }}</span>
                        <x-hugeicons-information-circle class="h-3.5 w-3.5 opacity-70" />
                    </x-ui.badge>
                </x-slot:trigger>
                <x-slot:content>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between pb-1.5 border-b border-border text-xs font-semibold text-foreground">
                            <span>{{ __('platform.role_management.enabled_permissions') }}</span>
                            <x-ui.badge variant="outline" class="font-mono">
                                {{ $count }}
                            </x-ui.badge>
                        </div>
                        @if($count > 0)
                            <ul class="text-xs list-disc list-inside max-h-48 overflow-y-auto space-y-1 text-muted-foreground">
                                @foreach($perms as $perm)
                                    <li class="font-mono text-[11px] leading-relaxed break-all">{{ is_array($perm) ? ($perm['name'] ?? json_encode($perm)) : (string) $perm }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-xs text-muted-foreground italic py-1">
                                {{ __('platform.role_management.no_permissions') }}
                            </p>
                        @endif
                    </div>
                </x-slot:content>
            </x-ui.hover-card>
        @elseif($isArray)
            @if(empty($badgeList))
                <span class="text-muted-foreground">—</span>
            @else
                <div class="flex flex-wrap gap-1 items-center {{ ($column['align'] ?? '') === 'right' ? 'justify-end' : (($column['align'] ?? '') === 'center' ? 'justify-center' : '') }}">
                    @foreach($badgeList as $badgeItem)
                        @php
                            $badgeLabel = is_array($badgeItem) ? ($badgeItem['name'] ?? $badgeItem['title'] ?? json_encode($badgeItem)) : (string) $badgeItem;
                        @endphp
                        <x-ui.badge variant="outline">
                            {{ $badgeLabel }}
                        </x-ui.badge>
                    @endforeach
                </div>
            @endif
        @elseif($value === null || $value === '')
            <span class="text-muted-foreground">—</span>
        @elseif($column['type'] === 'html')
            {!! $value !!}
        @elseif($column['type'] === 'boolean')
            {{ $value ? __('common.yes') : __('common.no') }}
        @elseif(in_array($column['type'], ['status', 'badge']))
            @php
                $options = is_array($column['options'] ?? null) ? $column['options'] : (array) ($column['options'] ?? []);
                $opt = $options[$strVal] ?? null;
                $optArr = is_array($opt) ? $opt : (array) $opt;
                $color = $optArr['color'] ?? '';
                $label = $optArr['label'] ?? $strVal;
            @endphp
            <x-ui.badge :color="$color">
                {{ $label }}
            </x-ui.badge>
        @elseif($column['type'] === 'image')
            <img src="{{ $value }}" alt="" class="h-10 w-10 rounded object-cover" />
        @elseif($column['type'] === 'date' || $column['type'] === 'datetime')
            @php
                $format = $column['type'] === 'date' ? 'd/m/Y' : 'd/m/Y H:i:s';
                $dt = rescue(fn() => \Carbon\Carbon::parse($value)->format($format), null);
            @endphp
            <span class="whitespace-nowrap">{{ $dt ?? $strVal }}</span>
        @elseif($column['type'] === 'number')
            {{ is_numeric($value) ? number_format($value) : $value }}
        @elseif($isPrimary)
            <div class="flex items-center gap-3">
                @if(array_key_exists('avatar', $rowArr))
                    <div class="h-8 w-8 rounded-full border shadow-xs shrink-0 overflow-hidden bg-muted flex items-center justify-center font-semibold text-xs text-foreground">
                        @if(!empty($rowArr['avatar']))
                            <img src="{{ $rowArr['avatar'] }}" alt="{{ $strVal }}" class="h-full w-full object-cover" />
                        @else
                            <span>{{ strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $strVal) ?: 'MB', 0, 2)) }}</span>
                        @endif
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        @if($editUrl && !$isLocked)
                            <a href="{{ $editUrl }}" wire:navigate class="font-medium text-foreground hover:underline cursor-pointer truncate">
                                {{ $strVal }}
                            </a>
                        @else
                            <span class="font-medium text-foreground truncate">{{ $strVal }}</span>
                        @endif

                        @if(!empty($rowArr['is_homepage']))
                            <x-ui.badge variant="secondary" class="shrink-0">
                                {{ __('pages.homepage_badge') }}
                            </x-ui.badge>
                        @endif
                        @if(!empty($rowArr['is_blog_page']))
                            <x-ui.badge variant="secondary" class="shrink-0">
                                {{ __('pages.blog_page_badge') }}
                            </x-ui.badge>
                        @endif
                        @if(!empty($rowArr['is_default']))
                            <x-ui.badge variant="success" class="gap-1 shrink-0">
                                <x-hugeicons-crown class="h-3 w-3" />
                                {{ __('platform.role_management.default_role') }}
                            </x-ui.badge>
                        @endif
                    </div>
                    @if($colName === 'name' && !empty($rowArr['email']))
                        <div class="text-xs text-muted-foreground truncate">{{ $rowArr['email'] }}</div>
                    @elseif(!empty($rowArr['description']) && is_string($rowArr['description']) && strlen($rowArr['description']) > 0 && strlen($rowArr['description']) < 300)
                        <div class="text-xs text-muted-foreground truncate max-w-sm mt-0.5">{{ $rowArr['description'] }}</div>
                    @endif
                </div>
            </div>
        @elseif($colName === 'key' && !empty($strVal))
            <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                <code class="text-xs bg-muted px-1.5 py-0.5 rounded font-mono">{{ $strVal }}</code>
                <x-ui.button variant="ghost" size="xs" class="text-muted-foreground hover:text-foreground"
                    type="button"
                    @click="navigator.clipboard.writeText('[slider alias=&quot;{{ addslashes($strVal) }}&quot;][/slider]'); copied = true; setTimeout(() => copied = false, 2000)"
                   
                    data-tooltip="{{ __('views.smart_table_cell.copy_shortcode') }}" aria-label="{{ __('views.smart_table_cell.copy_shortcode') }}">
                    <template x-if="copied">
                        <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-emerald-600" />
                    </template>
                    <template x-if="!copied">
                        <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                    </template>
                </x-ui.button>
            </div>
        @else
            <span>{{ $strVal }}</span>
        @endif
    </div>
</div>
