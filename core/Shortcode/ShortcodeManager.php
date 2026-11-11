<?php

namespace Frnkln\Shortcode;

use Closure;

/**
 * Lightweight shortcode registry + parser.
 *
 * Registered callables receive `(array $attributes, ?string $inner, string $name)`
 * and return the HTML replacement. Supports:
 *
 *   [name]                             → self-closing, no attrs
 *   [name attr="val" x=1 flag]         → attrs (quoted, unquoted, boolean)
 *   [name]inner content[/name]         → enclosing (inner is the raw slice)
 *
 * Security: callers are responsible for escaping user-supplied attributes
 * when emitting HTML. The parser itself does not touch quoting inside
 * `$inner` — shortcodes may contain Markdown/HTML intentionally.
 */
class ShortcodeManager
{
    /** @var array<string, Closure> */
    protected array $handlers = [];

    public function register(string $name, Closure $handler): void
    {
        $this->handlers[$name] = $handler;
    }

    public function unregister(string $name): void
    {
        unset($this->handlers[$name]);
    }

    public function has(string $name): bool
    {
        return isset($this->handlers[$name]);
    }

    /** @return array<int, string> */
    public function names(): array
    {
        return array_keys($this->handlers);
    }

    public function compile(?string $content): string
    {
        return $this->parse($content);
    }

    public function parse(?string $content): string
    {
        if ($content === null || $content === '' || empty($this->handlers)) {
            return (string) $content;
        }

        $names = array_map('preg_quote', array_keys($this->handlers));
        $namesPattern = implode('|', $names);

        // Enclosing form first: [name ...]inner[/name]
        $content = preg_replace_callback(
            '/\[('.$namesPattern.')(\s[^\]]*)?\](.*?)\[\/\1\]/s',
            function ($m) {
                $name = $m[1];
                $attrs = $this->parseAttributes($m[2] ?? '');
                $inner = $m[3];

                return ($this->handlers[$name])($attrs, $inner, $name);
            },
            $content
        );

        // Self-closing form: [name ...] (must not be followed by matching close — already handled above)
        $content = preg_replace_callback(
            '/\[('.$namesPattern.')(\s[^\]]*)?\]/',
            function ($m) {
                $name = $m[1];
                $attrs = $this->parseAttributes($m[2] ?? '');

                return ($this->handlers[$name])($attrs, null, $name);
            },
            $content
        );

        return $content;
    }

    /**
     * Parse an attribute string like ` foo="bar" baz=1 flag` into an
     * associative array. Boolean flags (bare words) map to true.
     *
     * @return array<string, string|bool>
     */
    protected function parseAttributes(string $raw): array
    {
        $attrs = [];
        if (trim($raw) === '') {
            return $attrs;
        }

        // Match: key="value" | key='value' | key=value | key
        $pattern = '/(\w+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|(\S+)))?/';
        if (! preg_match_all($pattern, $raw, $matches, PREG_SET_ORDER)) {
            return $attrs;
        }

        foreach ($matches as $m) {
            $key = $m[1];
            if (isset($m[2]) && $m[2] !== '') {
                $attrs[$key] = $m[2];
            } elseif (isset($m[3]) && $m[3] !== '') {
                $attrs[$key] = $m[3];
            } elseif (isset($m[4]) && $m[4] !== '') {
                $attrs[$key] = $m[4];
            } else {
                $attrs[$key] = true;
            }
        }

        return $attrs;
    }
}
