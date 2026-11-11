@props([
    'name' => null,
    'showName' => true,
    'class' => '',
])

@php
    $adminTitle = ($name ?? null) ?: \Frnkln\Support\Helpers::adminTitle('Frnkln Technologies');
@endphp

<div class="flex items-center {{ $class }}">
    <div class="flex aspect-square size-6 shrink-0 items-center justify-center rounded-sm">
        <x-app-logo-icon class="size-7 fill-current text-current" />
    </div>
    @if($showName)
        <div class="hidden md:flex text-md ml-2 flex-1 text-left whitespace-nowrap transition-opacity duration-150 group-data-[collapsible=icon]:opacity-0 group-data-[collapsible=icon]:pointer-events-none">
            <span class="mb-0 truncate font-semibold leading-tight text-current">
                {{ $adminTitle }}
            </span>
        </div>
    @endif
</div>
