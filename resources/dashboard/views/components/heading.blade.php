@props([
    'title',
    'description' => null,
    'variant' => 'default',
    'noMargin' => false,
])

@php
    $defaultMargin = $noMargin
        ? ''
        : ($variant === 'small' ? 'mb-3' : ($variant === 'xsmall' ? 'mb-6' : 'mb-8'));
    $resolvedTitle = is_string($title) ? html_entity_decode($title, ENT_QUOTES, 'UTF-8') : $title;
    $resolvedDescription = is_string($description) ? html_entity_decode($description, ENT_QUOTES, 'UTF-8') : $description;
@endphp

<header {{ $attributes->merge(['class' => trim("{$defaultMargin} " . ($variant === 'default' ? 'space-y-0.5' : ''))]) }}>
    <h2 class="{{ $variant === 'xsmall' ? 'text-lg font-medium tracking-tight' : ($variant === 'small' ? 'text-2xl font-semibold tracking-tight' : 'text-3xl font-semibold tracking-tight') }}">
        {{ $resolvedTitle }}
    </h2>
    @if($resolvedDescription)
        <p class="text-muted-foreground {{ $variant === 'xsmall' ? 'text-xs' : 'text-sm' }}">
            {{ $resolvedDescription }}
        </p>
    @endif
</header>
