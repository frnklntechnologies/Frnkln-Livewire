@props([
    'variant' => 'default',
    'class' => '',
])

@php
$baseClasses = "relative w-full rounded-xl border px-4 py-3 text-sm grid grid-cols-1 has-[>svg]:grid-cols-[calc(var(--spacing)*4)_1fr] has-[>svg]:gap-x-3 gap-y-1 items-start [&>svg]:size-4 [&>svg]:translate-y-0.5";

$variants = [
    'default' => "border-border/70 bg-muted/30 text-foreground [&>svg]:text-primary *:data-[slot=alert-description]:text-muted-foreground",
    'info' => "border-blue-500/25 bg-blue-500/10 text-blue-950 dark:text-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 [&>svg]:text-blue-600 dark:[&>svg]:text-blue-400 *:data-[slot=alert-description]:text-blue-900/85 dark:*:data-[slot=alert-description]:text-blue-200/85",
    'warning' => "border-amber-500/30 bg-amber-500/10 text-amber-950 dark:text-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 [&>svg]:text-amber-600 dark:[&>svg]:text-amber-400 *:data-[slot=alert-description]:text-amber-900/85 dark:*:data-[slot=alert-description]:text-amber-200/85",
    'success' => "border-emerald-500/25 bg-emerald-500/10 text-emerald-950 dark:text-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 [&>svg]:text-emerald-600 dark:[&>svg]:text-emerald-400 *:data-[slot=alert-description]:text-emerald-900/85 dark:*:data-[slot=alert-description]:text-emerald-200/85",
    'error' => "border-red-500/25 bg-red-500/10 text-red-950 dark:text-red-100 dark:border-red-500/30 dark:bg-red-500/10 [&>svg]:text-red-600 dark:[&>svg]:text-red-400 *:data-[slot=alert-description]:text-red-900/85 dark:*:data-[slot=alert-description]:text-red-200/85",
    'destructive' => "border-red-600/35 bg-red-600/10 text-red-950 dark:text-red-100 dark:border-red-500/40 dark:bg-red-500/15 [&>svg]:text-red-700 dark:[&>svg]:text-red-400 *:data-[slot=alert-description]:text-red-900/90 dark:*:data-[slot=alert-description]:text-red-200/90",
    'danger' => "border-orange-500/30 bg-orange-500/10 text-orange-950 dark:text-orange-100 dark:border-orange-500/35 dark:bg-orange-500/10 [&>svg]:text-orange-600 dark:[&>svg]:text-orange-400 *:data-[slot=alert-description]:text-orange-900/90 dark:*:data-[slot=alert-description]:text-orange-200/85",
    'muted' => "border-border/60 bg-muted/40 text-foreground [&>svg]:text-muted-foreground *:data-[slot=alert-description]:text-muted-foreground",
];

$variantClass = $variants[$variant] ?? $variants['default'];
@endphp

<div role="alert" data-slot="alert" {{ $attributes->merge(['class' => "{$baseClasses} {$variantClass} {$class}"]) }}>
    {{ $slot }}
</div>
