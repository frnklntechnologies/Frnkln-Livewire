@props([
    'variant' => 'default',
    'size' => 'default',
    'type' => 'button',
    'href' => null,
    'loading' => false,
    'loadingText' => null,
    'disabled' => false,
    'class' => '',
    'asChild' => false,
    'navigate' => null,
])

@php
$baseClasses = "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive cursor-pointer";

$variants = [
    'default' => "bg-primary text-primary-foreground hover:bg-primary/90",
    'destructive' => "bg-destructive text-white hover:bg-destructive/90 focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40 dark:bg-destructive dark:hover:bg-destructive/90",
    'outline' => "border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground dark:border-input dark:bg-card dark:hover:bg-accent dark:hover:text-accent-foreground",
    'secondary' => "bg-secondary text-secondary-foreground hover:bg-secondary/80",
    'ghost' => "hover:bg-accent hover:text-accent-foreground dark:hover:bg-accent/50",
    'ghost-destructive' => "text-muted-foreground hover:bg-destructive/10 hover:text-destructive",
    'link' => "text-primary underline-offset-4 hover:underline",
    'info' => "bg-blue-600 text-white hover:bg-blue-700 focus-visible:ring-blue-500/20 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus-visible:ring-blue-500/40",
    'warning' => "bg-amber-600 text-white hover:bg-amber-700 focus-visible:ring-amber-500/20 dark:bg-amber-600 dark:hover:bg-amber-700 dark:focus-visible:ring-amber-500/40",
    'success' => "bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500/20 dark:bg-emerald-600 dark:hover:bg-emerald-700 dark:focus-visible:ring-emerald-500/40",
    'outline-info' => "border border-blue-500/30 bg-blue-500/10 text-blue-900 hover:bg-blue-500/20 dark:text-blue-200 dark:border-blue-500/40 dark:bg-blue-500/15 dark:hover:bg-blue-500/25",
    'outline-warning' => "border border-amber-500/30 bg-amber-500/10 text-amber-900 hover:bg-amber-500/20 dark:text-amber-200 dark:border-amber-500/40 dark:bg-amber-500/15 dark:hover:bg-amber-500/25",
    'outline-success' => "border border-emerald-500/30 bg-emerald-500/10 text-emerald-900 hover:bg-emerald-500/20 dark:text-emerald-200 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:hover:bg-emerald-500/25",
    'outline-destructive' => "border border-destructive/30 bg-destructive/10 text-destructive hover:bg-destructive/20 dark:border-destructive/40 dark:bg-destructive/15 dark:hover:bg-destructive/25",
];

$sizes = [
    'default' => "h-9 px-4 py-2 has-[>svg]:px-3",
    'xs' => "h-6 gap-1 rounded-md px-2 text-xs has-[>svg]:px-1.5 [&_svg:not([class*='size-'])]:size-3",
    'sm' => "h-8 rounded-md gap-1.5 px-3 has-[>svg]:px-2.5",
    'lg' => "h-10 rounded-md px-6 has-[>svg]:px-4",
    'icon' => "size-9",
    'icon-xs' => "size-6 rounded-md [&_svg:not([class*='size-'])]:size-3",
    'icon-sm' => "size-8",
    'icon-lg' => "size-10",
];

$variantClass = $variants[$variant] ?? $variants['default'];
$sizeClass = $sizes[$size] ?? $sizes['default'];
$classes = "{$baseClasses} {$variantClass} {$sizeClass} {$class}";
$isAsChild = $asChild || $attributes->has('as-child');
@endphp

@php
    $alpineLoading = $attributes->get(':loading') ?? $attributes->get('x-bind:loading');
    $cleanAttributes = $attributes->except([':loading', 'x-bind:loading']);
    if ($loadingText) {
        $cleanAttributes = $cleanAttributes->merge(['data-loading-text' => $loadingText]);
    }
@endphp

@if($isAsChild)
    @php
        $renderedSlot = trim((string) $slot);
        $cleanAttributes = $attributes->except(['as-child', 'asChild', ':loading', 'x-bind:loading']);
    @endphp
    @if(preg_match('/^<([a-zA-Z0-9]+)\b([^>]*)>(.*)<\/\1>$/s', $renderedSlot, $matches))
        @php
            $tag = $matches[1];
            $innerAttrs = $matches[2];
            $innerContent = $matches[3];
            if (preg_match('/class="([^"]*)"/', $innerAttrs, $cm)) {
                $merged = trim($classes . ' ' . $cm[1]);
                $finalAttrs = preg_replace('/class="[^"]*"/', 'class="' . e($merged) . '"', $innerAttrs);
            } elseif (preg_match("/class='([^']*)'/", $innerAttrs, $cm)) {
                $merged = trim($classes . ' ' . $cm[1]);
                $finalAttrs = preg_replace("/class='[^']*'/", 'class="' . e($merged) . '"', $innerAttrs);
            } else {
                $finalAttrs = $innerAttrs . ' class="' . e($classes) . '"';
            }

            if (strtolower($tag) === 'a' && !str_contains($innerAttrs, 'wire:navigate') && !str_contains($innerAttrs, 'target=') && !str_contains($innerAttrs, 'download')) {
                if (preg_match('/href=["\']([^"\']*)["\']/', $innerAttrs, $hm)) {
                    $targetHref = $hm[1];
                    $isExt = \Illuminate\Support\Str::startsWith($targetHref, ['http://', 'https://', 'mailto:', 'tel:', '#']);
                    if (!$isExt || \Illuminate\Support\Str::startsWith($targetHref, url('/'))) {
                        $finalAttrs .= ' wire:navigate';
                    }
                }
            }
        @endphp
        <{!! $tag !!}{!! $finalAttrs !!} data-slot="button" data-variant="{{ $variant }}" data-size="{{ $size }}" {!! $cleanAttributes->toHtml() !!}>{!! $innerContent !!}</{!! $tag !!}>
    @else
        <div data-slot="button" data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $cleanAttributes->merge(['class' => $classes]) }}>
            {!! $renderedSlot !!}
        </div>
    @endif
@elseif($href)
    @php
        $isExternal = \Illuminate\Support\Str::startsWith($href, ['http://', 'https://', 'mailto:', 'tel:', '#'])
            || $attributes->has('target')
            || $attributes->has('download');
        $shouldNavigate = $navigate ?? (!$isExternal);
    @endphp
    <a href="{{ $href }}" @if($shouldNavigate) wire:navigate @endif data-slot="button" data-variant="{{ $variant }}" data-size="{{ $size }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($loading)
            <x-hugeicons-loading-03 class="size-4 mr-2 animate-spin" />
            {{ $loadingText ?? $slot }}
        @else
            {{ $slot }}
        @endif
    </a>
@else
    @if($alpineLoading)
        <button
            type="{{ $type }}"
            data-slot="button"
            data-variant="{{ $variant }}"
            data-size="{{ $size }}"
            :disabled="Boolean({{ $alpineLoading }}) || {{ $disabled ? 'true' : 'false' }}"
            {{ $cleanAttributes->merge(['class' => $classes]) }}
        >
            <span x-show="{{ $alpineLoading }}" x-cloak class="inline-flex items-center justify-center">
                <x-hugeicons-loading-03 class="size-4 mr-2 animate-spin" />
                <span>{{ $loadingText ?: __('common.loading') }}</span>
            </span>
            <span x-show="!({{ $alpineLoading }})" class="inline-flex items-center justify-center">
                {{ $slot }}
            </span>
        </button>
    @else
        <button type="{{ $type }}" data-slot="button" data-variant="{{ $variant }}" data-size="{{ $size }}" {{ ($disabled || $loading) ? 'disabled' : '' }} {{ $cleanAttributes->merge(['class' => $classes]) }}>
            @if($loading)
                <x-hugeicons-loading-03 class="size-4 mr-2 animate-spin" />
                {{ $loadingText ?? $slot }}
            @else
                {{ $slot }}
            @endif
        </button>
    @endif
@endif
