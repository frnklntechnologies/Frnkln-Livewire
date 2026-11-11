@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'action' => null,
    'actions' => null,
    'wrapInHeader' => true,
    'class' => '',
    'headerClass' => '',
])

@php
    $resolvedAction = $action ?? $actions;
    $resolvedTitle = is_string($title) ? html_entity_decode($title, ENT_QUOTES, 'UTF-8') : $title;
    $resolvedDescription = is_string($description) ? html_entity_decode($description, ENT_QUOTES, 'UTF-8') : $description;
@endphp

@if($wrapInHeader)
    <x-ui.card-header :class="$headerClass">
        <div class="flex items-center justify-between w-full {{ $class }}">
            <div class="flex items-center gap-3">
                @if($icon)
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        @if(is_string($icon))
                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($icon)" class="h-5 w-5" />
                        @else
                            {{ $icon }}
                        @endif
                    </div>
                @endif
                <div>
                    <x-ui.card-title class="text-base font-semibold">
                        {{ $resolvedTitle ?? $slot }}
                    </x-ui.card-title>
                    @if($resolvedDescription)
                        <x-ui.card-description class="mt-0.5 text-xs">
                            {{ $resolvedDescription }}
                        </x-ui.card-description>
                    @endif
                </div>
            </div>

            @if($resolvedAction)
                <div class="shrink-0 flex items-center gap-2">
                    {{ $resolvedAction }}
                </div>
            @endif
        </div>
    </x-ui.card-header>
@else
    <div class="flex items-center justify-between w-full {{ $class }}">
        <div class="flex items-center gap-3">
            @if($icon)
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    @if(is_string($icon))
                        <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($icon)" class="h-5 w-5" />
                    @else
                        {{ $icon }}
                    @endif
                </div>
            @endif
            <div>
                <x-ui.card-title class="text-base font-semibold">
                    {{ $resolvedTitle ?? $slot }}
                </x-ui.card-title>
                @if($resolvedDescription)
                    <x-ui.card-description class="mt-0.5 text-xs">
                        {{ $resolvedDescription }}
                    </x-ui.card-description>
                @endif
            </div>
        </div>

        @if($resolvedAction)
            <div class="shrink-0 flex items-center gap-2">
                {{ $resolvedAction }}
            </div>
        @endif
    </div>
@endif
