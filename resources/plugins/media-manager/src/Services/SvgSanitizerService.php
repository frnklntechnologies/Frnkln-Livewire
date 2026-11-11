<?php

namespace Plugins\MediaManager\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class SvgSanitizerService
{
    /**
     * Tags that must be removed completely from SVG documents.
     */
    protected array $disallowedTags = [
        'script',
        'foreignobject',
        'iframe',
        'embed',
        'object',
        'applet',
        'meta',
        'link',
        'base',
        'form',
        'input',
        'button',
        'textarea',
        'select',
    ];

    /**
     * Sanitize an SVG string to remove executable scripts, event handlers, and XXE declarations.
     */
    public function sanitizeString(string $content): string
    {
        if (trim($content) === '') {
            return '';
        }

        // Pre-strip DOCTYPE / ENTITY declarations to eliminate XXE before parsing
        $cleaned = preg_replace('/<!DOCTYPE[^>]*\[.*?\]>/is', '', $content) ?? $content;
        $cleaned = preg_replace('/<!DOCTYPE[^>]*>/is', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/<!ENTITY[^>]*>/is', '', $cleaned) ?? $cleaned;

        $doc = new DOMDocument;
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput = true;

        $previousErrors = libxml_use_internal_errors(true);

        $loaded = $doc->loadXML($cleaned, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);

        if (! $loaded) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);

            // Fallback: aggressive regex strip if XML fails to parse
            return $this->fallbackRegexSanitize($cleaned);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $this->sanitizeNode($doc->documentElement);

        $sanitized = $doc->saveXML($doc->documentElement);

        if ($sanitized === false) {
            return $this->fallbackRegexSanitize($cleaned);
        }

        // Additional regex defense-in-depth on output
        return $this->fallbackRegexSanitize($sanitized);
    }

    /**
     * Recursively sanitize a DOM node and all its children and attributes.
     */
    protected function sanitizeNode(?DOMNode $node): void
    {
        if ($node === null) {
            return;
        }

        // Remove disallowed elements
        if ($node instanceof DOMElement) {
            $tagName = strtolower($node->localName ?: $node->nodeName);
            if (in_array($tagName, $this->disallowedTags, true)) {
                $node->parentNode?->removeChild($node);

                return;
            }

            // Inspect all attributes
            if ($node->hasAttributes()) {
                $attributesToRemove = [];
                foreach ($node->attributes as $attribute) {
                    $attrName = strtolower($attribute->nodeName);
                    $attrValue = $attribute->nodeValue ?? '';

                    // 1. Strip event handlers (onload, onclick, onerror, etc.)
                    if (str_starts_with($attrName, 'on') || preg_match('/^on[a-z]/i', $attrName)) {
                        $attributesToRemove[] = $attribute->nodeName;

                        continue;
                    }

                    // 2. Check URIs (href, xlink:href, src, etc.)
                    if (in_array($attrName, ['href', 'xlink:href', 'src', 'action', 'data', 'poster'], true)) {
                        if ($this->isDangerousUri($attrValue)) {
                            $attributesToRemove[] = $attribute->nodeName;

                            continue;
                        }
                    }

                    // 3. Check style attributes for malicious CSS
                    if ($attrName === 'style') {
                        if ($this->isDangerousStyle($attrValue)) {
                            $attributesToRemove[] = $attribute->nodeName;

                            continue;
                        }
                    }
                }

                foreach ($attributesToRemove as $attr) {
                    $node->removeAttribute($attr);
                }
            }
        }

        // Recursively inspect children
        if ($node->hasChildNodes()) {
            $children = iterator_to_array($node->childNodes);
            foreach ($children as $child) {
                $this->sanitizeNode($child);
            }
        }
    }

    /**
     * Check whether a URI scheme is dangerous.
     */
    protected function isDangerousUri(string $uri): bool
    {
        $decoded = rawurldecode(html_entity_decode($uri, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $cleaned = preg_replace('/[\x00-\x20\x7F\s]+/u', '', $decoded) ?? '';

        if (preg_match('/^(javascript|vbscript|data):/i', $cleaned)) {
            // Allow safe data:image/ URIs only
            if (preg_match('/^data:image\/(png|jpe?g|gif|webp);base64,/i', $cleaned)) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * Check whether CSS style content contains dangerous expressions.
     */
    protected function isDangerousStyle(string $style): bool
    {
        $decoded = html_entity_decode($style, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (bool) preg_match('/(expression\s*\(|url\s*\(\s*["\']?(javascript|vbscript|data):|-moz-binding|@import)/i', $decoded);
    }

    /**
     * Fallback aggressive regex sanitizer.
     */
    protected function fallbackRegexSanitize(string $content): string
    {
        // Strip script tags
        $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content) ?? '';
        $content = preg_replace('/<script\b[^>]*\/?>/is', '', $content) ?? '';

        // Strip foreignObject and other disallowed tags
        $content = preg_replace('/<(foreignObject|iframe|embed|object|applet|meta|link)\b[^>]*>.*?<\/\1>/is', '', $content) ?? '';
        $content = preg_replace('/<(foreignObject|iframe|embed|object|applet|meta|link)\b[^>]*\/?>/is', '', $content) ?? '';

        // Strip event handlers (including <svg/onload=... without space)
        $content = preg_replace('/[\s\/]+on[a-zA-Z0-9_\-]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', ' ', $content) ?? '';

        // Strip javascript/vbscript hrefs
        $content = preg_replace('/(href|xlink:href)\s*=\s*["\']\s*(javascript|vbscript):[^"\']*["\']/i', 'href="#"', $content) ?? '';

        return $content;
    }

    /**
     * Sanitize an SVG file in-place on the local filesystem.
     */
    public function sanitizeFile(string $filePath): bool
    {
        if (! file_exists($filePath)) {
            return false;
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            return false;
        }

        $sanitized = $this->sanitizeString($content);

        return file_put_contents($filePath, $sanitized) !== false;
    }
}
