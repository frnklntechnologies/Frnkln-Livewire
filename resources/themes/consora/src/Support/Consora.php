<?php

namespace Themes\Consora\Support;

use Illuminate\Support\HtmlString;

/**
 * View helpers shared by the Consora theme layout and blocks.
 */
class Consora
{
    public const ASSETS = 'vendor/themes/consora';

    /**
     * Line icons offered in the builder (24×24, stroke = currentColor).
     *
     * @var array<string, string>
     */
    private const ICONS = [
        'badge-check' => '<path d="M12 2.5l2.4 1.7 2.9-.1.9 2.8 2.4 1.7-.9 2.8.9 2.8-2.4 1.7-.9 2.8-2.9-.1L12 21.5l-2.4-1.7-2.9.1-.9-2.8-2.4-1.7.9-2.8-.9-2.8 2.4-1.7.9-2.8 2.9.1L12 2.5z"/><path d="M8.5 12l2.3 2.3 4.7-4.6"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.2"/><path d="M12 12l7-7M16 5h3v3"/>',
        'support' => '<path d="M4 13v-1a8 8 0 0116 0v1"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19c0 1.5-1.5 2.5-4 2.5h-2"/>',
        'chart' => '<path d="M3 21h18"/><path d="M6 17v-5M11 17V8M16 17v-7M21 5l-5 4-4-3-6 5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6l8-3z"/><path d="M8.5 12l2.3 2.3 4.7-4.6"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.6 3.2-6 6.5-6s6 2.4 6.5 6"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16.5 14.2c2.6.2 4.5 2.3 5 5.3"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 12h18M10 12v2h4v-2"/>',
        'lightbulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 00-3.6 10.8c.7.6 1.1 1.3 1.1 2.2h5c0-.9.4-1.6 1.1-2.2A6 6 0 0012 3z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
        'handshake' => '<path d="M2 11l4-4 4 2 3-2 3 1 4 3"/><path d="M6 7l-4 4 6 6c.8.8 2 .8 2.8 0l5.7-5.7"/><path d="M10 9l-2.5 2.5a1.4 1.4 0 002 2L12 11l3 3"/><path d="M22 11l-4 4"/>',
        'growth' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'coins' => '<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v4c0 1.7 2.7 3 6 3s6-1.3 6-3V7"/><path d="M3 11v4c0 1.7 2.7 3 6 3 1 0 2-.1 2.8-.4"/><circle cx="17" cy="16" r="4.5"/>',
        'cloud' => '<path d="M7 18a4.5 4.5 0 01-.6-9A6 6 0 0118 9.5a4.3 4.3 0 01-.5 8.5H7z"/>',
        'code' => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
        'cog' => '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M21.5 12h-3M5.5 12h-3M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1M18.7 18.7l-2.1-2.1M7.4 7.4L5.3 5.3"/>',
        'document' => '<path d="M14 3H6.5A1.5 1.5 0 005 4.5v15A1.5 1.5 0 006.5 21h11a1.5 1.5 0 001.5-1.5V8l-5-5z"/><path d="M14 3v5h5M8.5 13h7M8.5 17h5"/>',
        'phone' => '<path d="M5 3h3.5l1.8 4.5-2.3 1.4a11 11 0 006.1 6.1l1.4-2.3L20 14.5V18a2 2 0 01-2 2A15 15 0 013 5a2 2 0 012-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/>',
        'chat' => '<path d="M20 12a8 8 0 01-11.7 7.1L3.5 20.5l1.4-4.6A8 8 0 1120 12z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"/>',
        'location' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0114 0z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3z"/>',
        'rocket' => '<path d="M5 15c-1.5 1.5-2 4.5-2 6 1.5 0 4.5-.5 6-2"/><path d="M9 15l-3-3c1-3.5 4.5-9 15-9 0 10.5-5.5 14-9 15l-3-3z"/><circle cx="15" cy="9" r="1.8"/>',
        'leaf' => '<path d="M5 20c0-9 5.5-15 16-16-1 10.5-7 16-16 16z"/><path d="M5 20l8-8"/>',
    ];

    /**
     * Social network icons, keyed by the `icon` stored in theme social links.
     *
     * @var array<string, array{0: string, 1: string}> name => [viewBox, inner svg]
     */
    private const SOCIAL = [
        'facebook' => ['0 0 24 24', '<path fill="currentColor" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21h3z"/>'],
        'instagram' => ['0 0 24 24', '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="17.3" cy="6.7" r="1.1" fill="currentColor"/>'],
        'linkedin' => ['0 0 24 24', '<path fill="currentColor" d="M5 3.5a2 2 0 110 4 2 2 0 010-4zM3.3 9h3.4v11.5H3.3V9zm5.6 0h3.3v1.6h.1c.5-.9 1.6-1.9 3.4-1.9 3.6 0 4.3 2.4 4.3 5.4v6.4h-3.4v-5.7c0-1.4 0-3.1-1.9-3.1s-2.2 1.5-2.2 3v5.8H8.9V9z"/>'],
        'youtube' => ['0 0 24 24', '<path fill="currentColor" d="M21.6 7.2a2.6 2.6 0 00-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.6 2.6 0 002.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8c.2.9.9 1.6 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.6 2.6 0 001.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15V9l5.2 3L10 15z"/>'],
        'x' => ['0 0 24 24', '<path fill="currentColor" d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z"/>'],
        'twitter' => ['0 0 24 24', '<path fill="currentColor" d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z"/>'],
        'tiktok' => ['0 0 24 24', '<path fill="currentColor" d="M16.6 3c.4 2.2 1.8 3.7 4 3.9v3.2c-1.5 0-2.8-.4-4-1.2v6.3a6.1 6.1 0 11-6.1-6.1h.6v3.2a2.9 2.9 0 102.3 2.9V3h3.2z"/>'],
        'whatsapp' => ['0 0 24 24', '<path fill="currentColor" d="M12 2.5a9.5 9.5 0 00-8.2 14.3L2.5 21.5l4.8-1.3A9.5 9.5 0 1012 2.5zm0 17.3c-1.5 0-3-.4-4.2-1.2l-.3-.2-2.8.8.8-2.8-.2-.3A7.8 7.8 0 1112 19.8zm4.3-5.8c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.4 6.4 0 01-3.2-2.8c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2s.8 2.3 1 2.4c.1.2 1.6 2.5 4 3.5 1.5.6 2 .7 2.8.6.4-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1l-.6-.3z"/>'],
        'telegram' => ['0 0 20 18', '<path fill="currentColor" d="M19.7 .2a.8.8 0 00-.8-.1L.8 7.2a1.3 1.3 0 00.2 2.4l4.7.9v5.3a1.4 1.4 0 002.5 1l2.2-2.4 3.6 3.2a1.4 1.4 0 002.3-.8L20 1a.8.8 0 00-.3-.8zM14.3 3.4L6.3 9.2l-4.5-.9 12.5-4.9zM7.1 15.8v-4.2l2.3 1.9-2.3 2.3zM15 16.6L7.6 10l10.6-7.6L15 16.6z"/>'],
    ];

    /**
     * Public URL of the theme's bundled assets.
     */
    public static function asset(string $path): string
    {
        return asset(self::ASSETS.'/'.ltrim($path, '/'));
    }

    /**
     * Normalize a media value coming from the builder (absolute URL, root-relative path, storage path or bundled path).
     */
    public static function media(mixed $value, ?string $fallback = null): string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value === '') {
            return $fallback !== null ? self::media($fallback) : '';
        }

        if (preg_match('#^(https?:)?//|^data:image/#i', $value)) {
            return $value;
        }

        if (str_starts_with($value, '/')) {
            return url($value);
        }

        if (str_starts_with($value, 'vendor/') || str_starts_with($value, 'storage/')) {
            return asset($value);
        }

        return asset('storage/'.ltrim($value, '/'));
    }

    /**
     * `background-image` declaration for a media value, with characters that could break out of `url()` encoded.
     */
    public static function backgroundStyle(mixed $value, ?string $fallback = null): string
    {
        $url = self::media($value, $fallback);

        if ($url === '') {
            return '';
        }

        $safe = strtr($url, ['"' => '%22', "'" => '%27', '(' => '%28', ')' => '%29', '\\' => '%5C', ' ' => '%20', "\n" => '', "\r" => '']);

        return "background-image: url('{$safe}');";
    }

    /**
     * Escaped multi-line text where each line break becomes a `<br>` (hidden on small screens when a class is given).
     */
    public static function lines(mixed $text, string $breakClass = ''): HtmlString
    {
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $text)) ?: [];
        $escaped = array_map(fn (string $line): string => e(trim($line)), array_filter($lines, fn ($line) => trim($line) !== ''));
        $break = $breakClass !== '' ? '<br class="'.e($breakClass).'">' : '<br>';

        return new HtmlString(implode(' '.$break.' ', $escaped));
    }

    /**
     * Non-empty trimmed lines of a textarea value.
     *
     * @return array<int, string>
     */
    public static function list(mixed $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []), fn (string $line): bool => $line !== ''));
    }

    /**
     * Safe link target: internal paths, anchors and http(s)/mailto/tel URLs only.
     */
    public static function url(mixed $value, string $fallback = '#'): string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $value)) {
            return $fallback;
        }

        if (preg_match('#^(https?://|mailto:|tel:|\#)#i', $value)) {
            return $value;
        }

        return url('/'.ltrim($value, '/'));
    }

    /**
     * `tel:` link for a phone number as typed by the editor.
     */
    public static function tel(mixed $phone): string
    {
        return 'tel:'.preg_replace('/[^\d+]/', '', (string) $phone);
    }

    /**
     * Repeater items of a block prop as a list of arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [], 'is_array'));
    }

    /**
     * Inline SVG line icon from the theme's icon set (falls back to a check badge).
     */
    public static function icon(mixed $name, int $size = 26): HtmlString
    {
        $paths = self::ICONS[is_string($name) ? $name : ''] ?? self::ICONS['badge-check'];

        return new HtmlString('<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>');
    }

    /**
     * Inline SVG for a social network (empty when the network is unknown).
     */
    public static function social(mixed $network, int $size = 18): HtmlString
    {
        $key = strtolower(trim((string) $network));
        if (! isset(self::SOCIAL[$key])) {
            return new HtmlString('');
        }

        [$viewBox, $paths] = self::SOCIAL[$key];

        return new HtmlString('<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="'.$viewBox.'" aria-hidden="true">'.$paths.'</svg>');
    }

    /**
     * Options for the builder icon select.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function iconOptions(): array
    {
        return array_map(
            fn (string $icon): array => ['value' => $icon, 'label' => ucfirst(str_replace('-', ' ', $icon))],
            array_keys(self::ICONS),
        );
    }

    /**
     * Social links saved in the theme settings, limited to the networks the theme can draw.
     *
     * @param  array<string, mixed>  $theme
     * @return array<int, array{name: string, icon: string, url: string}>
     */
    public static function socialLinks(array $theme): array
    {
        $links = $theme['social_links'] ?? [];
        $links = is_array($links) ? $links : (json_decode((string) $links, true) ?: []);

        return array_values(array_filter(array_map(fn ($link): array => [
            'name' => (string) ($link['name'] ?? ''),
            'icon' => strtolower((string) ($link['icon'] ?? $link['name'] ?? '')),
            'url' => self::url($link['url'] ?? ''),
        ], array_filter($links, 'is_array')), fn (array $link): bool => $link['url'] !== '#' && isset(self::SOCIAL[$link['icon']])));
    }

    /**
     * Menu tree from the theme context, normalized for the templates (title, url, target, children).
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array{title: string, url: string, target: string|null, children: array<int, mixed>}>
     */
    public static function menu(array $items): array
    {
        return array_values(array_map(fn ($item): array => [
            'title' => (string) ($item['title'] ?? ''),
            'url' => self::url($item['url'] ?? '#'),
            'target' => ($item['target'] ?? '_self') === '_blank' ? '_blank' : null,
            'children' => self::menu(is_array($item['children'] ?? null) ? $item['children'] : []),
        ], array_filter($items, 'is_array')));
    }

    /**
     * The template's animated button label (two sliding arrow icons around the text).
     */
    public static function buttonInner(string $text): HtmlString
    {
        return new HtmlString('<span class="d-flex align-items-center justify-content-center"><span class="btn-text">'.e($text).'</span><i class="btn-icon"></i><i class="btn-icon"></i></span>');
    }
}
