@props([
    'values' => [],
    'color' => 'default',
    'height' => 'h-8',
    'barWidth' => 'w-1.5',
    'gap' => 'gap-1',
])

@php
    $rawItems = is_array($values) ? array_values($values) : [];

    // Fallback to sample distribution if empty so the sparkline always has structure
    $hasRealData = ! empty($rawItems) && max(array_map(fn ($v) => (float) (is_array($v) ? ($v['count'] ?? $v['value'] ?? 0) : $v), $rawItems)) > 0;

    if (! $hasRealData) {
        $displayItems = [25, 40, 35, 65, 45, 80, 40, 70];
        $isPlaceholder = true;
    } else {
        $displayItems = $rawItems;
        if (count($displayItems) < 8) {
            $padding = array_fill(0, 8 - count($displayItems), 0);
            $displayItems = array_merge($padding, $displayItems);
        } elseif (count($displayItems) > 8) {
            $displayItems = array_slice($displayItems, -8);
        }
        $isPlaceholder = false;
    }

    $numericValues = array_map(fn ($v) => (float) (is_array($v) ? ($v['count'] ?? $v['value'] ?? 0) : $v), $displayItems);
    $maxVal = max($numericValues) ?: 1;

    $palette = match ($color) {
        'purple' => [
            'active' => 'bg-purple-500/40 hover:bg-purple-500 dark:bg-purple-400/35 dark:hover:bg-purple-400',
            'dim' => 'bg-purple-500/15 dark:bg-purple-400/10',
        ],
        'blue' => [
            'active' => 'bg-blue-500/40 hover:bg-blue-500 dark:bg-blue-400/35 dark:hover:bg-blue-400',
            'dim' => 'bg-blue-500/15 dark:bg-blue-400/10',
        ],
        'cyan' => [
            'active' => 'bg-cyan-500/40 hover:bg-cyan-500 dark:bg-cyan-400/35 dark:hover:bg-cyan-400',
            'dim' => 'bg-cyan-500/15 dark:bg-cyan-400/10',
        ],
        'emerald', 'green' => [
            'active' => 'bg-emerald-500/40 hover:bg-emerald-500 dark:bg-emerald-400/35 dark:hover:bg-emerald-400',
            'dim' => 'bg-emerald-500/15 dark:bg-emerald-400/10',
        ],
        'amber' => [
            'active' => 'bg-amber-500/40 hover:bg-amber-500 dark:bg-amber-400/35 dark:hover:bg-amber-400',
            'dim' => 'bg-amber-500/15 dark:bg-amber-400/10',
        ],
        default => [
            'active' => 'bg-muted-foreground/35 hover:bg-foreground/70 dark:bg-muted-foreground/25 dark:hover:bg-foreground/60',
            'dim' => 'bg-muted-foreground/15 dark:bg-muted-foreground/10',
        ],
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-end {$gap} {$height} shrink-0 select-none"]) }}>
    @foreach($displayItems as $val)
        @php
            $valNum = is_numeric($val) ? (float) $val : (float) ($val['count'] ?? $val['value'] ?? 0);
            $tooltip = is_array($val) ? ($val['label'] ?? '') . ($valNum > 0 ? ': ' . $valNum : '') : ($hasRealData ? (string) $valNum : '');

            if ($isPlaceholder) {
                $heightPct = (int) $val;
                $barClass = $palette['dim'];
            } else {
                $heightPct = $valNum > 0 ? max(20, min(100, (int) round(($valNum / $maxVal) * 100))) : 12;
                $barClass = $valNum > 0 ? $palette['active'] : $palette['dim'];
            }
        @endphp
        <div
            class="{{ $barWidth }} rounded-xs transition-all duration-200 {{ $barClass }}"
            style="height: {{ $heightPct }}%;"
            @if($tooltip) title="{{ $tooltip }}" @endif
        ></div>
    @endforeach
</div>

