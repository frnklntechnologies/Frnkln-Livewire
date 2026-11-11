@props([
    'href' => null,
    'variant' => 'default',
    'class' => '',
    'navigate' => null,
])

@php
    $classes = 'relative flex cursor-pointer select-none items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-hidden transition-colors hover:bg-accent hover:text-accent-foreground focus:bg-accent focus:text-accent-foreground '
        . ($variant === 'destructive' ? 'text-destructive focus:bg-destructive/10 ' : '')
        . $class;

    $isExternal = $href && (\Illuminate\Support\Str::startsWith($href, ['http://', 'https://', 'mailto:', 'tel:', '#'])
        && !\Illuminate\Support\Str::startsWith($href, url('/')));
    $shouldNavigate = $navigate ?? (!$isExternal);
@endphp

@if($href)
    <a href="{{ $href }}" @if($shouldNavigate) wire:navigate @endif data-slot="dropdown-menu-item" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="button" data-slot="dropdown-menu-item" {{ $attributes->merge(['class' => $classes . ' w-full text-left']) }}>
        {{ $slot }}
    </button>
@endif

