@props([
    'content' => [],
    'sliders' => [],
    'themeMode' => 'auto',
])

@php
    $data = is_string($content) ? json_decode($content, true) : $content;
    $sections = $data['sections'] ?? [];

    $slidersCollection = collect($sliders ?? []);
    $slidersMap = [];
    foreach ($slidersCollection as $s) {
        $sArr = is_array($s) ? $s : (method_exists($s, 'toArray') ? $s->toArray() : (array) $s);
        if (!empty($sArr['key'])) {
            $slidersMap[$sArr['key']] = $sArr;
        }
        if (!empty($sArr['alias'])) {
            $slidersMap[$sArr['alias']] = $sArr;
        }
        if (!empty($sArr['id'])) {
            $slidersMap[$sArr['id']] = $sArr;
        }
    }
    $firstSlider = $slidersCollection->first();
    $blocksRegistry = app(\App\Services\UiBlocksRegistry::class);
    $firstSliderArr = $firstSlider ? (is_array($firstSlider) ? $firstSlider : (method_exists($firstSlider, 'toArray') ? $firstSlider->toArray() : (array) $firstSlider)) : null;

    // Helper to determine if a hex color is light
    $isLightColor = function ($hex) {
        if (!$hex || $hex === 'transparent') {
            return true;
        }
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return true;
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.55;
    };

    $normalizeMediaUrl = function ($url) {
        if (!$url || !is_string($url)) {
            return '';
        }
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }
        if (preg_match('#^(https?://|/|data:|blob:)#i', $trimmed)) {
            return $trimmed;
        }
        if (str_starts_with($trimmed, 'storage/')) {
            return '/' . $trimmed;
        }

        return '/storage/' . $trimmed;
    };
@endphp

@if(!empty($sections) && is_array($sections))
    <div class="builder-page-wrapper w-full">
        @foreach($sections as $sIdx => $section)
            @php
                $sectionBlocks = collect($section['rows'] ?? [])->flatMap(fn ($row) => collect($row['columns'] ?? []))->flatMap(fn ($col) => $col['blocks'] ?? []);
                $hasOnlyUnavailableBlocks = $sectionBlocks->isNotEmpty()
                    && $sectionBlocks->every(fn ($b) => $blocksRegistry->isUnavailable((string) ($b['type'] ?? '')));
                $isBareSection = count($section['rows'] ?? []) === 1
                    && count($section['rows'][0]['columns'] ?? []) === 1
                    && $sectionBlocks->isNotEmpty()
                    && $sectionBlocks->every(fn ($b) => $blocksRegistry->isSectionBlock((string) ($b['type'] ?? '')));
            @endphp

            {{-- Sections holding only blocks of an inactive theme render nothing (their data stays in the page). --}}
            @continue($hasOnlyUnavailableBlocks)

            {{-- Sections made only of theme section-blocks render the blocks bare (they bring their own markup). --}}
            @if($isBareSection)
                @foreach($sectionBlocks as $bareBlock)
                    {!! $blocksRegistry->renderViewBlock((string) $bareBlock['type'], (array) ($bareBlock['props'] ?? []), ['sliders' => $slidersCollection, 'sectionId' => $section['id'] ?? null]) !!}
                @endforeach
                @continue
            @endif

            @php
                $settings = $section['settings'] ?? [];
                $bgImg = $settings['backgroundImage'] ?? ($settings['bgImage'] ?? null);
                $explicitBg = ($settings['backgroundColor'] ?? null) !== 'transparent' ? ($settings['backgroundColor'] ?? null) : null;
                $isDark = false;
                if ($themeMode === 'dark') {
                    $isDark = !$explicitBg || !$isLightColor($explicitBg);
                } elseif ($explicitBg) {
                    $isDark = !$isLightColor($explicitBg);
                }

                $padTop = !empty($settings['padding']['top']) ? $settings['padding']['top'] : '60px';
                $padBottom = !empty($settings['padding']['bottom']) ? $settings['padding']['bottom'] : '60px';
                $padLeft = !empty($settings['padding']['left']) && $settings['padding']['left'] !== '0px' ? $settings['padding']['left'] : null;
                $padRight = !empty($settings['padding']['right']) && $settings['padding']['right'] !== '0px' ? $settings['padding']['right'] : null;

                $sectionStyles = [];
                if ($explicitBg) {
                    $sectionStyles[] = "background-color: {$explicitBg}";
                }
                if ($bgImg) {
                    $sanitizedImg = str_replace(['"', "'", ';'], '', $normalizeMediaUrl($bgImg));
                    $sectionStyles[] = "background-image: url('{$sanitizedImg}')";
                    $sectionStyles[] = "background-size: " . ($settings['backgroundSize'] ?? 'cover');
                    $sectionStyles[] = "background-position: " . ($settings['backgroundPosition'] ?? 'center');
                    $sectionStyles[] = "background-repeat: " . ($settings['backgroundRepeat'] ?? 'no-repeat');
                }
                $minHeight = isset($settings['minHeight']) && preg_match('/^\d+(\.\d+)?(px|vh|rem|em|%)$/', trim((string) $settings['minHeight']))
                    ? trim((string) $settings['minHeight'])
                    : null;
                if ($minHeight) {
                    $justify = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'flex-start'][$settings['verticalAlign'] ?? 'center'] ?? 'center';
                    $sectionStyles[] = "min-height: {$minHeight}";
                    $sectionStyles[] = 'display: flex';
                    $sectionStyles[] = 'flex-direction: column';
                    $sectionStyles[] = "justify-content: {$justify}";
                }
                $rowGapClass = ['none' => 'gap-0', 'sm' => 'gap-3', 'md' => 'gap-6', 'lg' => 'gap-10'][$settings['columnGap'] ?? 'md'] ?? 'gap-6';
                $rowAlignClass = $minHeight ? '' : (['start' => 'items-start', 'center' => 'items-center', 'end' => 'items-end', 'stretch' => 'items-stretch'][$settings['verticalAlign'] ?? ''] ?? '');
                $hideMap = ['desktop' => 'lg:hidden', 'tablet' => 'md:max-lg:hidden', 'mobile' => 'max-md:hidden'];
                $hideClasses = collect((array) ($settings['hideOn'] ?? []))
                    ->map(fn ($device) => $hideMap[$device] ?? null)
                    ->filter()
                    ->implode(' ');
                $sectionStyles[] = "padding-top: {$padTop}";
                $sectionStyles[] = "padding-bottom: {$padBottom}";
                if ($padLeft) {
                    $sectionStyles[] = "padding-left: {$padLeft}";
                }
                if ($padRight) {
                    $sectionStyles[] = "padding-right: {$padRight}";
                }

                $isFullWidth = ($settings['fullWidth'] ?? false) || (($settings['containerType'] ?? '') === 'fluid');
                $containerClass = $isFullWidth
                    ? 'w-full'
                    : (($padLeft || $padRight) ? 'max-w-[1440px] mx-auto' : 'max-w-[1440px] mx-auto px-4 lg:px-8');
                if ($minHeight) {
                    $containerClass .= ' w-full';
                }
            @endphp

            <section
                id="{{ $section['id'] ?? 'section-'.$sIdx }}"
                class="builder-section w-full relative transition-colors {{ $isDark ? 'text-white' : 'text-slate-900' }} {{ $hideClasses }}"
                style="{{ implode('; ', $sectionStyles) }}"
            >
                <div class="{{ $containerClass }}">
                    @foreach($section['rows'] ?? [] as $rIdx => $row)
                        <div class="builder-row grid grid-cols-12 {{ $rowGapClass }} {{ $rowAlignClass }} my-0">
                            @foreach($row['columns'] ?? [] as $cIdx => $col)
                                @php
                                    $w = (int) ($col['width'] ?? 12);
                                    $colSpanClass = match($w) {
                                        12 => 'col-span-12',
                                        1 => 'col-span-12 md:col-span-1',
                                        2 => 'col-span-12 md:col-span-2',
                                        3 => 'col-span-12 md:col-span-3',
                                        4 => 'col-span-12 md:col-span-4',
                                        5 => 'col-span-12 md:col-span-5',
                                        6 => 'col-span-12 md:col-span-6',
                                        7 => 'col-span-12 md:col-span-7',
                                        8 => 'col-span-12 md:col-span-8',
                                        9 => 'col-span-12 md:col-span-9',
                                        10 => 'col-span-12 md:col-span-10',
                                        11 => 'col-span-12 md:col-span-11',
                                        default => 'col-span-12',
                                    };
                                @endphp

                                <div class="builder-col {{ $colSpanClass }} flex flex-col justify-start">
                                    @foreach($col['blocks'] ?? [] as $bIdx => $block)
                                        @php
                                            $type = $block['type'] ?? '';
                                            $props = $block['props'] ?? [];
                                        @endphp

                                        @switch($type)
                                            {{-- 1. HEADING --}}
                                            @case('core/heading')
                                                @php
                                                    $tag = in_array($props['tag'] ?? 'h2', ['h1','h2','h3','h4','h5','h6'], true) ? ($props['tag'] ?? 'h2') : 'h2';
                                                    $align = match($props['align'] ?? 'left') {
                                                        'center' => 'text-center',
                                                        'right' => 'text-right',
                                                        default => 'text-left',
                                                    };
                                                    $sizeClasses = [
                                                        'h1' => 'text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight',
                                                        'h2' => 'text-3xl sm:text-4xl font-extrabold tracking-tight',
                                                        'h3' => 'text-2xl sm:text-3xl font-bold',
                                                        'h4' => 'text-xl sm:text-2xl font-bold',
                                                        'h5' => 'text-lg sm:text-xl font-semibold',
                                                        'h6' => 'text-base font-semibold uppercase tracking-wider',
                                                    ];
                                                    $textColor = !empty($props['color']) ? "color: {$props['color']};" : '';
                                                @endphp
                                                <{{ $tag }} class="my-3 {{ $align }} {{ $sizeClasses[$tag] ?? 'text-3xl font-bold' }}" style="{{ $textColor }}">
                                                    {{ $props['text'] ?? '' }}
                                                </{{ $tag }}>
                                                @break

                                            {{-- 2. TEXT --}}
                                            @case('core/text')
                                                @php
                                                    $align = match($props['align'] ?? 'left') {
                                                        'center' => 'text-center',
                                                        'right' => 'text-right',
                                                        'justify' => 'text-justify',
                                                        default => 'text-left',
                                                    };
                                                    $rawColor = (string) ($props['color'] ?? '');
                                                    $safeColor = preg_match('/^(#[0-9a-fA-F]{3,8}|(?:rgb|hsl)a?\([0-9,.\s%]+\)|[a-zA-Z]{1,20})$/', $rawColor) ? $rawColor : '';
                                                    $textColor = $safeColor !== '' ? "color: {$safeColor};" : '';
                                                @endphp
                                                <div class="my-3 prose prose-lg max-w-none {{ $align }} {{ $isDark ? 'prose-invert text-white/90' : 'text-slate-800' }}" style="{{ $textColor }}">
                                                    {!! app(\App\Services\HtmlSanitizerService::class)->sanitize((string) ($props['content'] ?? '')) !!}
                                                </div>
                                                @break

                                            {{-- 3. BUTTON --}}
                                            @case('core/button')
                                                @php
                                                    $isFull = ($props['align'] ?? '') === 'full';
                                                    $alignClass = match($props['align'] ?? 'left') {
                                                        'center' => 'justify-center',
                                                        'right' => 'justify-end',
                                                        'full' => 'w-full',
                                                        default => 'justify-start',
                                                    };
                                                    $variant = $props['variant'] ?? 'primary';
                                                    $variantClasses = match($variant) {
                                                        'secondary' => $isDark ? 'bg-white hover:bg-slate-100 text-slate-900' : 'bg-slate-900 hover:bg-slate-800 text-white',
                                                        'outline' => $isDark ? 'border-2 border-white/20 text-white hover:bg-white/10' : 'border-2 border-slate-300 text-slate-900 hover:bg-slate-100',
                                                        'ghost' => $isDark ? 'bg-transparent text-white/80 hover:bg-white/10' : 'bg-transparent text-slate-700 hover:bg-slate-100',
                                                        default => 'bg-[var(--color-brand-primary,#063A2F)] hover:opacity-95 text-white shadow-md',
                                                    };
                                                    $sizeClasses = match($props['size'] ?? 'md') {
                                                        'sm' => 'px-4 py-2 text-xs font-semibold',
                                                        'lg' => 'px-8 py-4 text-base font-bold',
                                                        default => 'px-6 py-3 text-sm font-semibold',
                                                    };
                                                    $isBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
                                                @endphp
                                                <div class="flex items-center my-4 {{ $alignClass }}">
                                                    <a
                                                        href="{{ $props['url'] ?? '#' }}"
                                                        @if($isBlank) target="_blank" rel="noopener noreferrer" @endif
                                                        class="inline-flex items-center justify-center rounded-xl transition font-medium cursor-pointer {{ $variantClasses }} {{ $sizeClasses }} {{ $isFull ? 'w-full' : '' }}"
                                                    >
                                                        {{ $props['text'] ?? 'Saiba Mais' }}
                                                    </a>
                                                </div>
                                                @break

                                            {{-- 4. IMAGE --}}
                                            @case('core/image')
                                                @if(!empty($props['src']))
                                                    @php
                                                        $aspectClass = match($props['aspectRatio'] ?? 'auto') {
                                                            '16/9', '16:9' => 'aspect-video',
                                                            '4/3', '4:3' => 'aspect-[4/3]',
                                                            '1/1', '1:1' => 'aspect-square',
                                                            '3/2', '3:2' => 'aspect-[3/2]',
                                                            '9/16', '9:16' => 'aspect-[9/16]',
                                                            default => 'aspect-auto',
                                                        };
                                                        $roundedClass = match($props['rounded'] ?? 'lg') {
                                                            'none' => 'rounded-none',
                                                            'sm' => 'rounded-sm',
                                                            'md' => 'rounded-md',
                                                            'xl' => 'rounded-xl',
                                                            '3xl' => 'rounded-3xl',
                                                            'full' => 'rounded-full',
                                                            default => 'rounded-2xl',
                                                        };
                                                        $alignClass = match($props['align'] ?? 'center') {
                                                            'left' => 'items-start text-left mr-auto',
                                                            'right' => 'items-end text-right ml-auto',
                                                            'full' => 'w-full',
                                                            default => 'items-center text-center mx-auto',
                                                        };
                                                        $isBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
                                                    @endphp
                                                    <figure class="my-4 flex flex-col {{ $alignClass }} {{ ($props['align'] ?? '') === 'full' ? 'w-full' : 'max-w-full' }}">
                                                        @if(!empty($props['url']))
                                                            <a href="{{ $props['url'] }}" @if($isBlank) target="_blank" rel="noopener noreferrer" @endif class="block w-full">
                                                        @endif
                                                        <div class="overflow-hidden w-full {{ $aspectClass }} {{ $roundedClass }} shadow-sm">
                                                            <img
                                                                src="{{ $normalizeMediaUrl($props['src']) }}"
                                                                alt="{{ $props['alt'] ?? '' }}"
                                                                class="w-full h-full object-cover {{ $roundedClass }}"
                                                                loading="lazy" />
                                                        </div>
                                                        @if(!empty($props['url']))
                                                            </a>
                                                        @endif
                                                        @if(!empty($props['caption']))
                                                            <figcaption class="text-xs mt-2 {{ $isDark ? 'text-white/60' : 'text-slate-500' }}">
                                                                {{ $props['caption'] }}
                                                            </figcaption>
                                                        @endif
                                                    </figure>
                                                @endif
                                                @break

                                            {{-- 5. NESTED COLUMNS (core/columns) --}}
                                            @case('core/columns')
                                                @php
                                                    $subColumns = is_array($props['columns'] ?? null) ? $props['columns'] : [];
                                                @endphp
                                                @if(!empty($subColumns))
                                                    <div class="builder-columns grid grid-cols-12 gap-4 my-4">
                                                        @foreach($subColumns as $subCol)
                                                            @php
                                                                $subW = (int) ($subCol['width'] ?? 6);
                                                                $subColSpan = match($subW) {
                                                                    12 => 'col-span-12',
                                                                    1 => 'col-span-12 md:col-span-1',
                                                                    2 => 'col-span-12 md:col-span-2',
                                                                    3 => 'col-span-12 md:col-span-3',
                                                                    4 => 'col-span-12 md:col-span-4',
                                                                    5 => 'col-span-12 md:col-span-5',
                                                                    6 => 'col-span-12 md:col-span-6',
                                                                    7 => 'col-span-12 md:col-span-7',
                                                                    8 => 'col-span-12 md:col-span-8',
                                                                    9 => 'col-span-12 md:col-span-9',
                                                                    10 => 'col-span-12 md:col-span-10',
                                                                    11 => 'col-span-12 md:col-span-11',
                                                                    default => 'col-span-12 md:col-span-6',
                                                                };
                                                            @endphp
                                                            <div class="builder-subcol {{ $subColSpan }} flex flex-col justify-start">
                                                                @foreach($subCol['blocks'] ?? [] as $subBlock)
                                                                    {!! app(\App\Services\PageRendererService::class)->renderBlock($subBlock) !!}
                                                                @endforeach
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @break

                                            {{-- 6. SPACER --}}
                                            @case('core/spacer')
                                                <div style="height: {{ (int) ($props['height'] ?? 40) }}px;" aria-hidden="true"></div>
                                                @break

                                            {{-- 7. DIVIDER --}}
                                            @case('core/divider')
                                                @php
                                                    $borderStyle = match($props['style'] ?? 'solid') {
                                                        'dashed' => 'border-dashed',
                                                        'dotted' => 'border-dotted',
                                                        default => 'border-solid',
                                                    };
                                                @endphp
                                                <hr class="my-6 border {{ $borderStyle }} {{ $isDark ? 'border-white/10' : 'border-slate-200' }}" />
                                                @break

                                            {{-- 8. ACCORDION --}}
                                            @case('core/accordion')
                                                @php
                                                    $items = $props['items'] ?? [];
                                                    $openFirst = ($props['defaultOpenFirst'] ?? true) !== false && ($props['openFirst'] ?? true) !== false;
                                                    $bgType = $props['bgType'] ?? 'card';
                                                    $accBgColor = $props['backgroundColor'] ?? '#ffffff';
                                                    $accTextColor = $props['textColor'] ?? '';
                                                    $accItemClass = match($bgType) {
                                                        'transparent' => $isDark ? 'border-white/15 bg-transparent' : 'border-slate-200 bg-transparent',
                                                        'solid' => 'border-black/10 shadow-xs',
                                                        default => $isDark ? 'border-white/10 bg-white/5 shadow-xs' : 'border-slate-200 bg-white shadow-xs',
                                                    };
                                                    $accItemStyle = '';
                                                    if ($bgType === 'solid' && $accBgColor) {
                                                        $accItemStyle .= "background-color: {$accBgColor};";
                                                    }
                                                    if ($accTextColor) {
                                                        $accItemStyle .= " color: {$accTextColor};";
                                                    }
                                                @endphp
                                                <div class="builder-accordion space-y-4 my-6" x-data="{ active: {{ $openFirst ? '0' : 'null' }} }">
                                                    @if(!empty($props['title']))
                                                        <h3 class="text-2xl font-bold tracking-tight mb-4 {{ $isDark ? 'text-white' : 'text-slate-900' }}" @if($accTextColor) style="color: {{ $accTextColor }};" @endif>
                                                            {{ $props['title'] }}
                                                        </h3>
                                                    @endif
                                                    <div class="space-y-3">
                                                        @foreach($items as $iIdx => $item)
                                                            <div class="rounded-2xl border transition-all duration-200 overflow-hidden {{ $accItemClass }}" @if($accItemStyle) style="{{ $accItemStyle }}" @endif>
                                                                <button
                                                                    type="button"
                                                                    class="w-full px-6 py-4 flex items-center justify-between text-left font-bold transition {{ !$accTextColor ? ($isDark ? 'text-white hover:text-white/80' : 'text-slate-900 hover:text-slate-700') : '' }}"
                                                                    @click="active = active === {{ $iIdx }} ? null : {{ $iIdx }}"
                                                                >
                                                                    <span class="text-base sm:text-lg">{{ $item['question'] ?? '' }}</span>
                                                                    <span class="ml-4 flex-shrink-0 text-xl font-mono" x-text="active === {{ $iIdx }} ? '−' : '+'"></span>
                                                                </button>
                                                                <div x-show="active === {{ $iIdx }}" x-collapse class="px-6 pb-5 pt-1 text-sm sm:text-base leading-relaxed {{ !$accTextColor ? ($isDark ? 'text-white/70' : 'text-slate-600') : 'opacity-85' }}">
                                                                    {{ $item['answer'] ?? '' }}
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @break

                                            {{-- 9. BLOCKQUOTE --}}
                                            @case('core/blockquote')
                                                @php
                                                    $align = match($props['align'] ?? 'left') {
                                                        'center' => 'text-center',
                                                        'right' => 'text-right',
                                                        default => 'text-left',
                                                    };
                                                    $variant = $props['variant'] ?? 'default';
                                                    $vClass = match($variant) {
                                                        'card' => $isDark ? 'p-6 sm:p-8 rounded-3xl bg-white/[0.03] border border-white/[0.08] shadow-sm' : 'p-6 sm:p-8 rounded-3xl bg-slate-50 border border-slate-200 shadow-sm',
                                                        'clean' => 'py-3 px-4 border-l-2 border-[var(--color-brand-primary,#063A2F)]',
                                                        default => $isDark ? 'border-l-4 border-[#B4F234] pl-5 py-3 bg-[#B4F234]/10 rounded-r-xl' : 'border-l-4 border-[var(--color-brand-primary,#063A2F)] pl-5 py-3 bg-[#063A2F]/5 rounded-r-xl',
                                                    };
                                                @endphp
                                                <blockquote class="my-6 italic {{ $vClass }} {{ $align }}">
                                                    <p class="text-base sm:text-lg font-medium leading-relaxed {{ $isDark ? 'text-white/90' : 'text-slate-800' }}">
                                                        “{{ $props['quote'] ?? 'Uma frase impactante que destaca uma mensagem especial.' }}”
                                                    </p>
                                                    @if(!empty($props['author']))
                                                        <cite class="block mt-2 font-bold not-italic text-sm text-[var(--color-brand-primary,#063A2F)] dark:text-[#B4F234]">
                                                            — {{ $props['author'] }}
                                                        </cite>
                                                    @endif
                                                </blockquote>
                                                @break

                                            {{-- 10. VIDEO --}}
                                            @case('core/video')
                                                @if(!empty($props['url']))
                                                    @php
                                                        $rawUrl = trim((string) $props['url']);
                                                        $embedUrl = null;
                                                        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/i', $rawUrl, $ytMatch)) {
                                                            $embedUrl = 'https://www.youtube.com/embed/' . $ytMatch[1];
                                                        } elseif (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/i', $rawUrl, $vimeoMatch)) {
                                                            $embedUrl = 'https://player.vimeo.com/video/' . $vimeoMatch[1];
                                                        }
                                                        $directUrl = !$embedUrl ? $normalizeMediaUrl($rawUrl) : null;
                                                    @endphp
                                                    @if($embedUrl || $directUrl)
                                                        <div class="aspect-video w-full rounded-3xl overflow-hidden shadow-lg border my-6 bg-black {{ $isDark ? 'border-white/10' : 'border-slate-200' }}">
                                                            @if($embedUrl)
                                                                <iframe src="{{ $embedUrl }}" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                                            @else
                                                                <video src="{{ $directUrl }}" @if(!empty($props['poster'])) poster="{{ $normalizeMediaUrl($props['poster']) }}" @endif controls playsinline class="w-full h-full object-cover"></video>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endif
                                                @break

                                            {{-- 11. FEATURE --}}
                                            @case('core/feature')
                                                <div class="p-8 rounded-3xl border shadow-sm hover:shadow-md transition my-4 {{ $isDark ? 'border-white/15 bg-white/5' : 'border-slate-200 bg-white' }}">
                                                    <div class="flex items-center justify-between mb-4">
                                                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-bold text-xl {{ $isDark ? 'bg-white/10 text-white' : 'bg-[#063A2F]/10 text-[#063A2F]' }}">
                                                            ★
                                                        </div>
                                                        @if(!empty($props['badge']))
                                                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#B4F234] text-[#063A2F]">
                                                                {{ $props['badge'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <h3 class="text-xl font-bold mb-2 {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                                                        {{ $props['title'] ?? 'Recurso em Destaque' }}
                                                    </h3>
                                                    <p class="text-sm leading-relaxed mb-6 {{ $isDark ? 'text-white/70' : 'text-slate-600' }}">
                                                        {{ $props['description'] ?? '' }}
                                                    </p>
                                                    @if(!empty($props['linkText']))
                                                        <a href="{{ $props['linkUrl'] ?? '#' }}" class="text-xs font-bold text-[#063A2F] dark:text-[#B4F234] hover:underline flex items-center gap-1">
                                                            {{ $props['linkText'] }} →
                                                        </a>
                                                    @endif
                                                </div>
                                                @break

                                            {{-- 12. CTA --}}
                                            @case('core/cta')
                                                @php
                                                    $ctaBg = $props['bgColor'] ?? '#0f172a';
                                                    $ctaText = $props['textColor'] ?? '#ffffff';
                                                    $ctaAlign = $props['align'] ?? 'center';
                                                    $ctaAlignClass = match($ctaAlign) {
                                                        'left' => 'items-start text-left',
                                                        'right' => 'items-end text-right',
                                                        default => 'items-center text-center',
                                                    };
                                                    $ctaBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
                                                @endphp
                                                <div
                                                    class="p-8 sm:p-14 rounded-3xl my-6 shadow-2xl relative overflow-hidden flex flex-col justify-center {{ $ctaAlignClass }}"
                                                    style="background-color: {{ $ctaBg }}; color: {{ $ctaText }};"
                                                >
                                                    <div class="relative z-10 max-w-2xl {{ $ctaAlign === 'center' ? 'mx-auto' : ($ctaAlign === 'right' ? 'ml-auto' : 'mr-auto') }}">
                                                        <h2 class="text-3xl sm:text-5xl font-black mb-4 tracking-tight">
                                                            {{ $props['title'] ?? __('client.builder_cta_title') }}
                                                        </h2>
                                                        <p class="opacity-85 text-base sm:text-lg mb-8 leading-relaxed">
                                                            {{ $props['subtitle'] ?? '' }}
                                                        </p>
                                                        <a
                                                            href="{{ $props['buttonUrl'] ?? '#' }}"
                                                            @if($ctaBlank) target="_blank" rel="noopener noreferrer" @endif
                                                            class="inline-flex px-8 py-4 rounded-2xl font-bold bg-[var(--color-brand-primary,#e11d48)] text-white shadow-lg hover:opacity-95 transition"
                                                        >
                                                            {{ $props['buttonText'] ?? 'Saiba Mais' }}
                                                        </a>
                                                    </div>
                                                </div>
                                                @break

                                            {{-- 13. STATS --}}
                                            @case('core/stats')
                                                <div class="p-8 rounded-3xl border text-center my-4 shadow-sm {{ $isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white' }}">
                                                    <div class="text-4xl sm:text-5xl font-black tracking-tight text-[var(--color-brand-primary,#063A2F)] dark:text-[#B4F234] mb-2">
                                                        {{ $props['prefix'] ?? '' }}{{ $props['value'] ?? '0' }}{{ $props['suffix'] ?? '' }}
                                                    </div>
                                                    <div class="text-base font-bold mb-1 {{ $isDark ? 'text-white' : 'text-slate-800' }}">
                                                        {{ $props['label'] ?? '' }}
                                                    </div>
                                                    @if(!empty($props['description']))
                                                        <p class="text-xs text-slate-500 dark:text-white/60">
                                                            {{ $props['description'] }}
                                                        </p>
                                                    @endif
                                                </div>
                                                @break

                                            {{-- 14. TESTIMONIAL --}}
                                            @case('core/testimonial')
                                                @php
                                                    $tItems = (isset($props['items']) && is_array($props['items']) && count($props['items']) > 0)
                                                        ? $props['items']
                                                        : [[
                                                            'quote' => $props['quote'] ?? '',
                                                            'author' => $props['author'] ?? '',
                                                            'role' => $props['role'] ?? '',
                                                            'avatar' => $props['avatar'] ?? '',
                                                            'rating' => $props['rating'] ?? 5,
                                                        ]];
                                                    $tCols = (int) ($props['columns'] ?? 1);
                                                    $tGridClass = count($tItems) === 1 || $tCols === 1
                                                        ? 'grid-cols-1'
                                                        : ($tCols === 3 ? 'grid-cols-1 md:grid-cols-3' : 'grid-cols-1 md:grid-cols-2');
                                                @endphp
                                                <div class="grid {{ $tGridClass }} gap-6 my-4">
                                                    @foreach($tItems as $tItem)
                                                        <div class="p-6 sm:p-8 rounded-3xl border shadow-sm flex flex-col justify-between {{ $isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white' }}">
                                                            <div>
                                                                <div class="text-amber-400 text-lg mb-3">
                                                                    @for($i = 0; $i < (int)($tItem['rating'] ?? 5); $i++) ★ @endfor
                                                                </div>
                                                                <p class="italic text-base sm:text-lg mb-6 leading-relaxed {{ $isDark ? 'text-white/90' : 'text-slate-700' }}">
                                                                    “{{ $tItem['quote'] ?? '' }}”
                                                                </p>
                                                            </div>
                                                            <div class="flex items-center gap-3">
                                                                @if(!empty($tItem['avatar']))
                                                                    <img src="{{ $normalizeMediaUrl($tItem['avatar']) }}" alt="{{ $tItem['author'] ?? '' }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-[#063A2F]/20 shrink-0" />
                                                                @else
                                                                    <div class="w-10 h-10 rounded-full bg-[var(--color-brand-primary,#063A2F)]/15 text-[var(--color-brand-primary,#063A2F)] font-bold flex items-center justify-center text-sm shrink-0">
                                                                        {{ mb_substr((string) ($tItem['author'] ?? 'C'), 0, 1) }}
                                                                    </div>
                                                                @endif
                                                                <div>
                                                                    <div class="font-bold text-sm {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                                                                        {{ $tItem['author'] ?? '' }}
                                                                    </div>
                                                                    <div class="text-xs text-slate-500 dark:text-white/60">
                                                                        {{ $tItem['role'] ?? '' }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                @break

                                            {{-- 15. PRICING --}}
                                            @case('core/pricing')
                                                @php
                                                    $isFeatured = ($props['isFeatured'] ?? true) !== false;
                                                    $pricingBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
                                                    $pricingFeatures = is_array($props['features'] ?? null) ? $props['features'] : [];
                                                @endphp
                                                <div class="p-8 rounded-3xl border my-4 transition relative {{ $isFeatured ? 'border-[var(--color-brand-primary,#063A2F)] bg-white ring-2 ring-[var(--color-brand-primary,#063A2F)]/20 shadow-xl' : ($isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm') }}">
                                                    @if(!empty($props['badge']))
                                                        <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#B4F234] text-[#063A2F] shadow-sm">
                                                            {{ $props['badge'] }}
                                                        </div>
                                                    @endif
                                                    <h3 class="text-xl font-bold mb-2 {{ $isDark && !$isFeatured ? 'text-white' : 'text-slate-900' }}">
                                                        {{ $props['name'] ?? ($props['title'] ?? 'Plano') }}
                                                    </h3>
                                                    <div class="text-4xl font-black text-[var(--color-brand-primary,#063A2F)] dark:text-[#B4F234] mb-2">
                                                        {{ $props['price'] ?? '0' }}
                                                        <span class="text-xs font-normal text-slate-500 dark:text-white/60">{{ $props['period'] ?? __('client.builder_per_month') }}</span>
                                                    </div>
                                                    <p class="text-xs text-slate-500 dark:text-white/60 mb-6">
                                                        {{ $props['description'] ?? '' }}
                                                    </p>
                                                    <ul class="space-y-2.5 mb-8">
                                                        @foreach($pricingFeatures as $feat)
                                                            <li class="flex items-center gap-2 text-sm {{ $isDark && !$isFeatured ? 'text-white/80' : 'text-slate-700' }}">
                                                                <span class="text-emerald-500 font-bold">✓</span>
                                                                <span>{{ $feat }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                    <a
                                                        href="{{ $props['buttonUrl'] ?? '#' }}"
                                                        @if($pricingBlank) target="_blank" rel="noopener noreferrer" @endif
                                                        class="block w-full py-3.5 text-center font-bold text-sm rounded-xl transition {{ $isFeatured ? 'bg-[var(--color-brand-primary,#063A2F)] text-white hover:opacity-95' : 'bg-slate-100 dark:bg-white/10 text-slate-900 dark:text-white hover:bg-slate-200' }}"
                                                    >
                                                        {{ $props['buttonText'] ?? __('client.builder_get_started') }}
                                                    </a>
                                                </div>
                                                @break

                                            {{-- 16. GALLERY --}}
                                            @case('core/gallery')
                                                @php
                                                    $cols = (int) ($props['columns'] ?? 3);
                                                    $gridClass = match($cols) {
                                                        4 => 'grid-cols-2 md:grid-cols-4',
                                                        2 => 'grid-cols-1 md:grid-cols-2',
                                                        default => 'grid-cols-1 md:grid-cols-3',
                                                    };
                                                @endphp
                                                <div class="grid {{ $gridClass }} gap-4 my-4">
                                                    @foreach($props['images'] ?? [] as $imgItem)
                                                        @php
                                                            $imgUrl = is_array($imgItem) ? ($imgItem['src'] ?? '') : (string) $imgItem;
                                                            $imgAlt = is_array($imgItem) ? ($imgItem['alt'] ?? '') : '';
                                                        @endphp
                                                        @if($imgUrl !== '')
                                                            <div class="aspect-[4/3] rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shadow-xs">
                                                                <img src="{{ $normalizeMediaUrl($imgUrl) }}" alt="{{ $imgAlt }}" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300" loading="lazy" />
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                                @break

                                            {{-- 17. ALERT --}}
                                            @case('core/alert')
                                                <div class="p-4 rounded-2xl border border-blue-200 bg-blue-50 text-blue-900 my-4">
                                                    @if(!empty($props['title']))
                                                        <strong class="block font-bold mb-1">{{ $props['title'] }}</strong>
                                                    @endif
                                                    <p class="text-sm">{{ $props['message'] ?? '' }}</p>
                                                </div>
                                                @break

                                            {{-- 18. HTML --}}
                                            @case('core/html')
                                                <div class="my-4">
                                                    {!! app(\App\Services\HtmlSanitizerService::class)->sanitize((string) ($props['code'] ?? ($props['html'] ?? ''))) !!}
                                                </div>
                                                @break

                                            {{-- 19. PLUGIN SLIDER --}}
                                            @case('plugin/slider')
                                                @php
                                                    $alias = $props['alias'] ?? ($props['slider_id'] ?? null);
                                                    $sliderData = ($alias && isset($slidersMap[$alias])) ? $slidersMap[$alias] : $firstSliderArr;
                                                    $items = $sliderData['items'] ?? ($props['items'] ?? []);

                                                    $sliderHeight = $props['height'] ?? 'auto';
                                                    $sliderHeightClass = match($sliderHeight) {
                                                        'screen', '100vh' => 'h-screen min-h-[550px]',
                                                        '75vh' => 'h-[75vh] min-h-[480px]',
                                                        '50vh' => 'h-[50vh] min-h-[380px]',
                                                        '380px' => 'h-[380px]',
                                                        'custom' => '',
                                                        default => 'min-h-[420px] sm:min-h-[520px]',
                                                    };
                                                    $sliderHeightStyle = ($sliderHeight === 'custom' && !empty($props['customHeight']))
                                                        ? 'height: ' . $props['customHeight'] . ';'
                                                        : '';
                                                    $sliderAlign = $props['align'] ?? 'left';
                                                    $sliderAlignClass = match($sliderAlign) {
                                                        'center' => 'items-center text-center mx-auto',
                                                        'right' => 'items-end text-right ml-auto',
                                                        default => 'items-start text-left mr-auto',
                                                    };
                                                    $containedText = ($props['containedText'] ?? true) !== false;
                                                @endphp
                                                @if(!empty($items))
                                                    <div
                                                        class="builder-slider relative overflow-hidden shadow-xl w-full bg-slate-950 text-white {{ $sliderHeightClass }}"
                                                        @if($sliderHeightStyle) style="{{ $sliderHeightStyle }}" @endif
                                                        x-data="{ current: 0, total: {{ count($items) }} }"
                                                    >
                                                        @foreach($items as $sItemIdx => $sItem)
                                                            <div x-show="current === {{ $sItemIdx }}" class="relative w-full h-full min-h-[inherit] flex flex-col justify-between">
                                                                @if(!empty($sItem['image']))
                                                                    <div
                                                                        class="absolute inset-0 bg-cover bg-center"
                                                                        style="background-image: url('{{ $normalizeMediaUrl($sItem['image']) }}');"
                                                                    >
                                                                        <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-black/30"></div>
                                                                    </div>
                                                                @endif
                                                                <div class="relative z-10 w-full my-auto {{ $containedText ? 'max-w-[1440px] mx-auto px-4 lg:px-8 py-12 sm:py-20' : 'p-8 sm:p-16' }}">
                                                                    <div class="max-w-3xl flex flex-col {{ $sliderAlignClass }}">
                                                                        <h3 class="text-3xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight mb-4 drop-shadow-md">
                                                                            {{ $sItem['title'] ?? '' }}
                                                                        </h3>
                                                                        @if(!empty($sItem['description']))
                                                                            <p class="text-sm sm:text-lg lg:text-xl text-slate-200 mb-6 max-w-2xl leading-relaxed">
                                                                                {{ $sItem['description'] }}
                                                                            </p>
                                                                        @endif
                                                                        @php
                                                                            $slideLink = $sItem['url'] ?? ($sItem['link'] ?? null);
                                                                        @endphp
                                                                        @if(!empty($slideLink))
                                                                            <a href="{{ $slideLink }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl font-bold text-xs sm:text-sm bg-rose-600 hover:bg-rose-700 text-white shadow-xl transition">
                                                                                <span>{{ $sItem['button_text'] ?? 'Saiba Mais' }}</span>
                                                                                <span>→</span>
                                                                            </a>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                        @if(count($items) > 1)
                                                            <button type="button" @click="current = (current - 1 + total) % total" class="absolute left-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/40 hover:bg-black/70 text-white border border-white/20 flex items-center justify-center font-bold shadow-lg cursor-pointer">←</button>
                                                            <button type="button" @click="current = (current + 1) % total" class="absolute right-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-black/40 hover:bg-black/70 text-white border border-white/20 flex items-center justify-center font-bold shadow-lg cursor-pointer">→</button>
                                                        @endif
                                                    </div>
                                                @endif
                                                @break

                                            {{-- 20. PLUGIN BLOG & BLOG POSTS --}}
                                            @case('plugin/blog')
                                            @case('plugin/blog-posts')
                                                @php
                                                    $bLimit = max(1, min((int) ($props['limit'] ?? 3), 12));
                                                    $bCategory = $props['category'] ?? null;
                                                    $bType = $props['type'] ?? 'latest';
                                                    $bCols = (int) ($props['columns'] ?? 3);
                                                    $bGridClass = match($bCols) {
                                                        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                                                        2 => 'grid-cols-1 md:grid-cols-2',
                                                        default => 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
                                                    };
                                                    $postsList = [];
                                                    if (class_exists(\Plugins\Blog\Models\Post::class)) {
                                                        $q = \Plugins\Blog\Models\Post::query()
                                                            ->with(['categories', 'author'])
                                                            ->where('status', 'published');
                                                        if ($bType === 'featured') {
                                                            $q->where('is_featured', true);
                                                        }
                                                        if (!empty($bCategory)) {
                                                            $q->whereHas('categories', fn($cq) => $cq->where('blog_categories.id', $bCategory)->orWhere('blog_categories.slug', $bCategory));
                                                        }
                                                        $postsList = $q->latest()->take($bLimit)->get();
                                                    }
                                                @endphp
                                                <div class="w-full my-6 font-sans">
                                                    <div class="flex items-center justify-between border-b-2 {{ $isDark ? 'border-white/20' : 'border-slate-900' }} pb-2.5 mb-6">
                                                        <div class="flex items-center gap-3">
                                                            <h2 class="text-xl md:text-2xl font-extrabold tracking-tight {{ $isDark ? 'text-white' : 'text-slate-900' }}">
                                                                {{ $props['title'] ?? __('client.builder_latest_news') }}
                                                            </h2>
                                                            @if(!empty($props['subtitle']))
                                                                <span class="hidden sm:inline-block text-xs font-medium {{ $isDark ? 'text-white/60 border-white/20' : 'text-slate-500 border-slate-300' }} border-l pl-3">
                                                                    {{ $props['subtitle'] }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        @if(($props['showViewAll'] ?? true) !== false)
                                                            <a href="{{ $props['viewAllUrl'] ?? '/blog' }}" class="text-xs font-bold {{ $isDark ? 'text-white/80 hover:text-white' : 'text-slate-600 hover:text-rose-600' }} uppercase tracking-wider">
                                                                {{ $props['viewAllText'] ?? 'Ver Tudo' }} →
                                                            </a>
                                                        @endif
                                                    </div>

                                                    @if(count($postsList) > 0)
                                                        <div class="grid {{ $bGridClass }} gap-6">
                                                            @foreach($postsList as $postItem)
                                                                <article class="group flex flex-col justify-between rounded-2xl border {{ $isDark ? 'border-white/10 bg-white/5' : 'border-slate-200/80 bg-white' }} hover:shadow-lg transition duration-300 overflow-hidden">
                                                                    @if(($props['showImage'] ?? true) !== false && !empty($postItem->image))
                                                                        <a href="{{ url($postItem->slug) }}" class="aspect-[16/10] w-full overflow-hidden bg-slate-100 relative block">
                                                                            <img src="{{ $normalizeMediaUrl($postItem->image) }}" alt="{{ $postItem->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy" />
                                                                        </a>
                                                                    @endif
                                                                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                                                                        <div class="space-y-2">
                                                                            <h3 class="font-bold text-base {{ $isDark ? 'text-white' : 'text-slate-900' }} group-hover:text-rose-600 transition line-clamp-2 leading-snug">
                                                                                <a href="{{ url($postItem->slug) }}">{{ $postItem->name }}</a>
                                                                            </h3>
                                                                            @if(($props['showExcerpt'] ?? true) !== false && !empty($postItem->description))
                                                                                <p class="{{ $isDark ? 'text-white/70' : 'text-slate-600' }} text-xs line-clamp-2 leading-relaxed">
                                                                                    {{ $postItem->description }}
                                                                                </p>
                                                                            @endif
                                                                        </div>
                                                                        <div class="pt-3 border-t {{ $isDark ? 'border-white/10 text-white/60' : 'border-slate-100 text-slate-500' }} flex items-center justify-between text-xs">
                                                                            <span>{{ $postItem->author?->name ?? __('client.builder_newsroom') }}</span>
                                                                            <span>{{ $postItem->created_at?->format('d M, Y') }}</span>
                                                                        </div>
                                                                    </div>
                                                                </article>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                @break

                                            {{-- 21. PLUGIN BLOG FEATURED --}}
                                            @case('plugin/blog-featured')
                                                @php
                                                    $featPost = null;
                                                    if (class_exists(\Plugins\Blog\Models\Post::class)) {
                                                        $featQ = \Plugins\Blog\Models\Post::query()->where('status', 'published');
                                                        if (!empty($props['postId'])) {
                                                            $featPost = (clone $featQ)->where('id', $props['postId'])->first();
                                                        }
                                                        if (!$featPost) {
                                                            $featPost = $featQ->latest()->first();
                                                        }
                                                    }
                                                    $fTitle = !empty($props['title']) ? $props['title'] : ($featPost?->name ?? 'Artigo em Destaque');
                                                    $fExcerpt = !empty($props['excerpt']) ? $props['excerpt'] : ($featPost?->description ?? '');
                                                    $fImage = !empty($props['image']) ? $props['image'] : ($featPost?->image ?? '');
                                                    $fUrl = !empty($props['buttonUrl']) ? $props['buttonUrl'] : ($featPost ? url($featPost->slug) : '/blog');
                                                @endphp
                                                <div class="w-full my-6 font-sans">
                                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center rounded-3xl border {{ $isDark ? 'border-white/10 bg-white/5' : 'border-slate-200/80 bg-white' }} p-6 sm:p-8 shadow-lg">
                                                        <div class="lg:col-span-6 space-y-4">
                                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-rose-50 text-rose-600 border border-rose-200">
                                                                {{ $props['badgeText'] ?? 'Destaque Editorial' }}
                                                            </span>
                                                            <h2 class="text-3xl sm:text-4xl font-black {{ $isDark ? 'text-white' : 'text-slate-900' }} tracking-tight leading-tight">
                                                                {{ $fTitle }}
                                                            </h2>
                                                            @if($fExcerpt)
                                                                <p class="{{ $isDark ? 'text-white/75' : 'text-slate-600' }} text-sm sm:text-base leading-relaxed">
                                                                    {{ $fExcerpt }}
                                                                </p>
                                                            @endif
                                                            <div class="pt-2">
                                                                <a href="{{ $fUrl }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm bg-rose-600 hover:bg-rose-700 text-white shadow-md transition">
                                                                    <span>{{ $props['buttonText'] ?? 'Ler Artigo Completo' }}</span>
                                                                    <span>→</span>
                                                                </a>
                                                            </div>
                                                        </div>
                                                        <div class="lg:col-span-6">
                                                            @if($fImage)
                                                                <div class="aspect-[16/10] rounded-2xl overflow-hidden bg-slate-100 shadow-md">
                                                                    <img src="{{ $normalizeMediaUrl($fImage) }}" alt="{{ $fTitle }}" class="w-full h-full object-cover" loading="lazy" />
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                                @break

                                            {{-- 22. PLUGIN BLOG CATEGORIES --}}
                                            @case('plugin/blog-categories')
                                                @php
                                                    $catLimit = max(1, min((int) ($props['limit'] ?? 6), 12));
                                                    $catItems = [];
                                                    if (class_exists(\Plugins\Blog\Models\Category::class)) {
                                                        $catItems = \Plugins\Blog\Models\Category::query()
                                                            ->where('status', 'published')
                                                            ->withCount('posts')
                                                            ->take($catLimit)
                                                            ->get();
                                                    }
                                                @endphp
                                                <div class="w-full my-6 font-sans">
                                                    <div class="flex items-center justify-between border-b-2 {{ $isDark ? 'border-white/20' : 'border-slate-900' }} pb-2.5 mb-6">
                                                        <h2 class="text-xl md:text-2xl font-extrabold {{ $isDark ? 'text-white' : 'text-slate-900' }} tracking-tight">
                                                            {{ $props['title'] ?? 'Explore por Categorias' }}
                                                        </h2>
                                                    </div>
                                                    @if(count($catItems) > 0)
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                                            @foreach($catItems as $catItem)
                                                                <a href="{{ url('blog?category=' . $catItem->slug) }}" class="p-5 rounded-2xl border {{ $isDark ? 'border-white/10 bg-white/5 hover:border-rose-500/50' : 'border-slate-200/80 bg-white hover:border-rose-500/50' }} shadow-2xs space-y-3 block transition">
                                                                    <div class="flex items-center justify-between">
                                                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">
                                                                            {{ __('client.builder_category_posts', ['count' => $catItem->posts_count ?? 0]) }}
                                                                        </span>
                                                                    </div>
                                                                    <h4 class="font-bold text-base {{ $isDark ? 'text-white' : 'text-slate-900' }}">{{ $catItem->name }}</h4>
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                                @break

                                            {{-- 23. PLUGIN CONTACTS --}}
                                            @case('plugin/contacts')
                                                <div class="py-8 px-4 max-w-4xl mx-auto font-sans">
                                                    <div class="text-center mb-8">
                                                        <h2 class="text-3xl font-extrabold tracking-tight {{ $isDark ? 'text-white' : 'text-slate-900' }} mb-2">
                                                            {{ $props['title'] ?? __('client.builder_contact_title') }}
                                                        </h2>
                                                        <p class="text-base {{ $isDark ? 'text-white/70' : 'text-slate-600' }}">
                                                            {{ $props['subtitle'] ?? __('client.builder_contact_subtitle') }}
                                                        </p>
                                                    </div>
                                                    @if(view()->exists('contacts::shortcodes.contact-form'))
                                                        @include('contacts::shortcodes.contact-form', ['submitText' => $props['submitText'] ?? null])
                                                    @else
                                                        <form action="{{ \Illuminate\Support\Facades\Route::has('contacts.public.submit') ? route('contacts.public.submit') : '#' }}" method="POST" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 rounded-2xl p-6 sm:p-8 shadow-sm space-y-4">
                                                            @csrf
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                                <div class="space-y-1">
                                                                    <label class="text-xs font-semibold text-slate-900 dark:text-white">{{ __('views.shared.name') }}</label>
                                                                    <input type="text" name="name" required placeholder="{{ __('views.shared.your_full_name') }}" class="w-full px-3 py-2 border border-slate-300 dark:border-white/15 rounded-lg text-sm bg-transparent" />
                                                                </div>
                                                                <div class="space-y-1">
                                                                    <label class="text-xs font-semibold text-slate-900 dark:text-white">{{ __('views.shared.email') }}</label>
                                                                    <input type="email" name="email" required placeholder="{{ __('client.builder_contact_email_placeholder') }}" class="w-full px-3 py-2 border border-slate-300 dark:border-white/15 rounded-lg text-sm bg-transparent" />
                                                                </div>
                                                            </div>
                                                            <div class="space-y-1">
                                                                <label class="text-xs font-semibold text-slate-900 dark:text-white">{{ __('client.builder_contact_subject') }}</label>
                                                                <input type="text" name="subject" required class="w-full px-3 py-2 border border-slate-300 dark:border-white/15 rounded-lg text-sm bg-transparent" />
                                                            </div>
                                                            <div class="space-y-1">
                                                                <label class="text-xs font-semibold text-slate-900 dark:text-white">{{ __('views.shared.message') }}</label>
                                                                <textarea name="content" required rows="4" placeholder="{{ __('views.shared.write_your_message') }}" class="w-full px-3 py-2 border border-slate-300 dark:border-white/15 rounded-lg text-sm bg-transparent"></textarea>
                                                            </div>
                                                            <div class="flex justify-end">
                                                                <button type="submit" class="px-6 py-2.5 bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-semibold text-sm rounded-lg">
                                                                    {{ $props['submitText'] ?? __('client.builder_contact_submit') }}
                                                                </button>
                                                            </div>
                                                        </form>
                                                    @endif
                                                </div>
                                                @break

                                            {{-- 24. PLUGIN FAQ --}}
                                            @case('plugin/faq')
                                                @php
                                                    $faqCat = $props['category'] ?? null;
                                                    $faqLimit = !empty($props['limit']) ? (int) $props['limit'] : 10;
                                                    $faqOpenFirst = !empty($props['openFirst']) || !empty($props['defaultOpenFirst']);
                                                    $faqItems = [];
                                                    if (class_exists(\Plugins\Faq\Models\FaqItem::class)) {
                                                        $faqQ = \Plugins\Faq\Models\FaqItem::query()->where('status', 'published')->orderBy('order');
                                                        if (!empty($faqCat)) {
                                                            $faqQ->whereHas('category', fn($q) => $q->where('slug', $faqCat)->orWhere('id', $faqCat));
                                                        }
                                                        $faqItems = $faqQ->take($faqLimit)->get()->toArray();
                                                    }
                                                    if (empty($faqItems)) {
                                                        $faqItems = $props['items'] ?? [];
                                                    }
                                                @endphp
                                                @if(!empty($faqItems))
                                                    <x-faq::faq-accordion
                                                        :items="$faqItems"
                                                        :title="$props['title'] ?? null"
                                                        :open-first="$faqOpenFirst"
                                                        :is-dark="$isDark"
                                                    />
                                                @endif
                                                @break

                                            {{-- DEFAULT --}}
                                            @default
                                                @php
                                                    $registeredHtml = $blocksRegistry->renderViewBlock((string) $type, (array) $props, ['sliders' => $slidersCollection]);
                                                @endphp
                                                @if($registeredHtml !== null)
                                                    {!! $registeredHtml !!}
                                                @elseif(!empty($props['content']))
                                                    <div class="my-3">{!! app(\App\Services\HtmlSanitizerService::class)->sanitize((string) $props['content']) !!}</div>
                                                @endif
                                        @endswitch
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endif
