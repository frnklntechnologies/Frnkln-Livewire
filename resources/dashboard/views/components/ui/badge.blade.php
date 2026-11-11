{{--
    The one badge model of the dashboard. Look and size live in css/components/badge.css; callers only pick a tone:

        <x-ui.badge variant="success">Ativo</x-ui.badge>
        <x-ui.badge x-bind:data-variant="enabled ? 'success' : 'neutral'" x-text="..."></x-ui.badge>

    Tones: neutral (default), primary, success, warning, danger, info, purple.
    Aliases kept for existing code: default → primary; secondary, outline, ghost, muted → neutral; destructive, error → danger.
    `color` (used only when no `variant` is given) accepts the legacy color strings of SmartTable status options ("text-green-600",
    "bg-amber-500/10 text-amber-600 …") and maps them to a tone.
    Size, padding, radius, font and color classes passed in `class` are ignored on purpose, so every badge
    looks the same; layout classes (margins, gap, shrink, truncate, cursor, font-mono…) are kept.
--}}
@props([
    'variant' => null,
    'color' => null,
    'as' => 'span',
    'class' => '',
])

@php
    $aliases = [
        'default' => 'primary',
        'secondary' => 'neutral',
        'outline' => 'neutral',
        'ghost' => 'neutral',
        'link' => 'neutral',
        'muted' => 'neutral',
        'destructive' => 'danger',
        'error' => 'danger',
        'unread' => 'notification',
    ];
    $tones = ['neutral', 'primary', 'success', 'warning', 'danger', 'info', 'purple', 'notification'];

    $tone = $aliases[$variant ?? 'neutral'] ?? ($variant ?? 'neutral');
    $tone = in_array($tone, $tones, true) ? $tone : 'neutral';

    // Legacy color strings (SmartTable status options, old ad-hoc classes) carry the intended tone in the hue name.
    $hueTones = [
        'success' => ['green', 'emerald', 'lime', 'teal'],
        'warning' => ['yellow', 'amber', 'orange'],
        'danger' => ['red', 'rose', 'pink', 'destructive'],
        'info' => ['blue', 'sky', 'cyan', 'indigo'],
        'purple' => ['purple', 'violet', 'fuchsia'],
        'primary' => ['primary'],
        'neutral' => ['gray', 'slate', 'zinc', 'neutral', 'stone', 'muted'],
    ];
    // An explicit variant always wins; otherwise `color` (or, for old markup, color classes) decides.
    $colorSource = $variant !== null ? '' : trim($color ?? $class);
    if ($colorSource !== '') {
        foreach ($hueTones as $hueTone => $hues) {
            if (preg_match('/(?:^|\s|:)(?:text|bg|border)-(?:'.implode('|', $hues).')(?:-|\/|\s|$)/', $colorSource)) {
                $tone = $hueTone;
                break;
            }
        }
    }

    // Drop everything that would change the shared look; keep layout helpers.
    $stylePattern = '/^(?:[a-z-]+:)*(?:text-\S+|p[xytrbl]?-\S+|h-\S+|min-h-\S+|min-w-\S+|rounded\S*|font-(?:thin|light|normal|medium|semibold|bold|extrabold|black)|bg-\S+|border\S*|shadow\S*|ring\S*|uppercase|lowercase|tracking-\S+|leading-\S+|w-fit|inline-flex|flex|items-\S+|justify-\S+|whitespace-\S+|overflow-\S+|backdrop-\S+)$/';
    $layoutClasses = collect(preg_split('/\s+/', trim($class)) ?: [])
        ->filter(fn (string $token): bool => $token !== '' && ! preg_match($stylePattern, $token))
        ->implode(' ');

    $tag = in_array($as, ['span', 'a', 'button', 'div'], true) ? $as : 'span';
@endphp

<{{ $tag }} data-slot="badge" data-variant="{{ $tone }}" {{ $attributes->merge(['class' => $layoutClasses]) }}>{{ $slot }}</{{ $tag }}>
