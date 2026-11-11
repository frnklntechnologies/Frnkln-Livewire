<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Server-side HTML sanitizer for rich content (posts, pages, builder text/HTML blocks, contact messages).
 *
 * Removes scripts, event handlers, javascript: URLs, iframes/forms and anything outside an allow-list, while
 * keeping what the rich text editor produces (headings, lists, tables, links, images, alignment, colors).
 * Run it when content is saved AND when it is rendered: content already in the database predates it.
 */
class HtmlSanitizerService
{
    /** Link/image schemes allowed in URLs. */
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /** Inline styles kept on editor output (text color, highlight, alignment); everything else is dropped. */
    private const ALLOWED_STYLE_PATTERN = '/^(?:\s*(?:color|background-color|text-align)\s*:\s*[#\w\s(),.%-]+;?)+\s*$/i';

    /** Video providers the editor can embed: provider => [id pattern, embed URL prefix]. Only these produce an iframe. */
    private const VIDEO_PROVIDERS = [
        'youtube' => ['/^[A-Za-z0-9_-]{6,15}$/', 'https://www.youtube.com/embed/'],
        'vimeo' => ['/^\d{4,12}$/', 'https://player.vimeo.com/video/'],
        'dailymotion' => ['/^[a-z0-9]{4,20}$/i', 'https://www.dailymotion.com/embed/video/'],
    ];

    private ?HtmlSanitizer $sanitizer = null;

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = $this->sanitizer()->sanitize($html);

        // Reduce style attributes to the allowed subset.
        $clean = (string) preg_replace_callback(
            '/\sstyle="([^"]*)"/i',
            fn (array $match): string => preg_match(self::ALLOWED_STYLE_PATTERN, html_entity_decode($match[1])) === 1 && ! str_contains(strtolower($match[1]), 'url(')
                ? $match[0]
                : '',
            $clean,
        );

        return $this->restoreShortcodeCharacters($this->renderVideoEmbeds($clean));
    }

    /**
     * Turns the editor's inert video placeholders (div[data-video-provider][data-video-id]) into a player iframe.
     * The iframe is built here from a provider allow-list and a validated id, never copied from user input.
     */
    private function renderVideoEmbeds(string $html): string
    {
        return (string) preg_replace_callback(
            '/<div\b[^>]*\bdata-video-provider="[^"]*"[^>]*>\s*<\/div>/i',
            function (array $match): string {
                preg_match('/\bdata-video-provider="([^"]*)"/i', $match[0], $provider);
                preg_match('/\bdata-video-id="([^"]*)"/i', $match[0], $id);
                $config = self::VIDEO_PROVIDERS[strtolower($provider[1] ?? '')] ?? null;
                $videoId = $id[1] ?? '';

                if ($config === null || preg_match($config[0], $videoId) !== 1) {
                    return '';
                }

                return sprintf(
                    '<div class="video-embed my-4 aspect-video w-full overflow-hidden rounded-lg bg-black" data-video-provider="%s" data-video-id="%s"><iframe src="%s%s" class="h-full w-full border-0" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture" title="Video"></iframe></div>',
                    strtolower($provider[1]),
                    $videoId,
                    $config[1],
                    $videoId,
                );
            },
            $html,
        );
    }

    /**
     * Plain text (tags removed) for places that must never contain markup, e.g. contact messages.
     */
    public function text(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * The sanitizer writes = and quotes as numeric entities, which breaks [shortcode key="value"] parsing.
     * Restore them inside [...] shortcodes only, i.e. in text nodes, never inside an HTML tag: there the
     * entities are what keeps attribute values from being closed early.
     */
    private function restoreShortcodeCharacters(string $html): string
    {
        return (string) preg_replace_callback(
            '/\[[a-z][\w-]*(?:\s[^\]<>]*)?\]/i',
            fn (array $match): string => str_replace(['&#61;', '&#34;', '&#39;'], ['=', '"', "'"], $match[0]),
            $html,
        );
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer !== null) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('div', ['class', 'data-video-provider', 'data-video-id'])
            ->allowElement('span', ['class', 'style'])
            ->allowElement('p', ['class', 'style'])
            ->allowElement('h1', ['style'])->allowElement('h2', ['style'])->allowElement('h3', ['style'])
            ->allowElement('h4', ['style'])->allowElement('h5', ['style'])->allowElement('h6', ['style'])
            ->allowElement('mark', ['style'])
            ->allowElement('td', ['colspan', 'rowspan', 'style'])->allowElement('th', ['colspan', 'rowspan', 'style'])
            ->allowElement('a', ['href', 'target', 'rel', 'title'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'loading'])
            ->allowLinkSchemes(self::ALLOWED_SCHEMES)
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
