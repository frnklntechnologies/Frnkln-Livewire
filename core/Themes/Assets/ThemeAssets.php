<?php

namespace Frnkln\Themes\Assets;

use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Stylesheets and scripts of the active theme, grouped in two containers: `head` (rendered by @themeHead)
 * and `footer` (rendered by @themeFooter). Each asset has an id, optional dependencies (rendered before it,
 * in the same container) and HTML attributes such as `defer`. Relative paths point to the theme's published
 * public folder (`public/vendor/themes/{theme}`); absolute URLs and root paths are used as given.
 */
class ThemeAssets
{
    public const HEAD = 'head';

    public const FOOTER = 'footer';

    /**
     * @var array<string, array<string, array{id: string, url: string, type: string, deps: array<int, string>, attributes: array<string, mixed>}>>
     */
    protected array $containers = [self::HEAD => [], self::FOOTER => []];

    protected string $container = self::HEAD;

    public function __construct(protected string $baseUrl = '', protected ?string $version = null) {}

    /**
     * Select the container the next `add()` calls register into.
     */
    public function container(string $name): static
    {
        if (! array_key_exists($name, $this->containers)) {
            throw new InvalidArgumentException("Unknown theme asset container [{$name}].");
        }

        $this->container = $name;

        return $this;
    }

    /**
     * Register a stylesheet or script (type guessed from the extension) in the selected container.
     *
     * @param  array<int, string>  $dependencies  Ids of assets of the same container that must come first.
     * @param  array<string, mixed>  $attributes  Extra HTML attributes (`['defer' => true, 'type' => 'module']`).
     */
    public function add(string $id, string $path, array $dependencies = [], array $attributes = [], ?string $version = null): static
    {
        $type = $this->guessType($path);

        $this->containers[$this->container][$id] = [
            'id' => $id,
            'url' => $this->url($path, $version),
            'type' => $type,
            'deps' => array_values($dependencies),
            'attributes' => $attributes,
        ];

        return $this;
    }

    public function style(string $id, string $path, array $dependencies = [], array $attributes = [], ?string $version = null): static
    {
        return $this->add($id, $path, $dependencies, $attributes, $version);
    }

    public function script(string $id, string $path, array $dependencies = [], array $attributes = [], ?string $version = null): static
    {
        return $this->add($id, $path, $dependencies, $attributes, $version);
    }

    public function remove(string $id, ?string $container = null): static
    {
        foreach ($container !== null ? [$container] : array_keys($this->containers) as $name) {
            unset($this->containers[$name][$id]);
        }

        return $this;
    }

    public function has(string $id, ?string $container = null): bool
    {
        foreach ($container !== null ? [$container] : array_keys($this->containers) as $name) {
            if (isset($this->containers[$name][$id])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Public URL of a file in the theme's public folder.
     */
    public function url(string $path, ?string $version = null): string
    {
        $isExternal = (bool) preg_match('#^(https?:)?//#i', $path);
        $url = $isExternal || str_starts_with($path, '/')
            ? ($isExternal ? $path : url($path))
            : asset(trim($this->baseUrl, '/').'/'.ltrim($path, '/'));

        $version ??= $isExternal ? null : $this->version;

        return $version ? $url.(str_contains($url, '?') ? '&' : '?').'v='.rawurlencode($version) : $url;
    }

    /**
     * Assets of a container in dependency order.
     *
     * @return array<int, array{id: string, url: string, type: string, deps: array<int, string>, attributes: array<string, mixed>}>
     */
    public function ordered(string $container): array
    {
        $assets = $this->containers[$container] ?? [];
        $sorted = [];
        $visiting = [];

        $visit = function (string $id) use (&$visit, &$sorted, &$visiting, $assets): void {
            if (isset($sorted[$id]) || ! isset($assets[$id])) {
                return;
            }
            if (isset($visiting[$id])) {
                throw new InvalidArgumentException("Circular dependency between theme assets around [{$id}].");
            }

            $visiting[$id] = true;
            foreach ($assets[$id]['deps'] as $dependency) {
                $visit($dependency);
            }
            unset($visiting[$id]);

            $sorted[$id] = $assets[$id];
        };

        foreach (array_keys($assets) as $id) {
            $visit($id);
        }

        return array_values($sorted);
    }

    /**
     * HTML tags of a container: stylesheets first, then scripts, each group in dependency order.
     */
    public function render(string $container): HtmlString
    {
        $assets = $this->ordered($container);
        $styles = array_filter($assets, fn (array $asset): bool => $asset['type'] === 'css');
        $scripts = array_filter($assets, fn (array $asset): bool => $asset['type'] === 'js');

        $tags = [];
        foreach ($styles as $asset) {
            $tags[] = '<link rel="stylesheet" href="'.e($asset['url']).'"'.$this->attributes($asset['attributes']).'>';
        }
        foreach ($scripts as $asset) {
            $tags[] = '<script src="'.e($asset['url']).'"'.$this->attributes($asset['attributes']).'></script>';
        }

        return new HtmlString(implode("\n", $tags));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function attributes(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $name => $value) {
            if (is_int($name)) {
                [$name, $value] = [(string) $value, true];
            }
            if (! preg_match('/^[a-z][a-z0-9\-:]*$/i', (string) $name) || $value === false || $value === null) {
                continue;
            }

            $html .= $value === true ? ' '.$name : ' '.$name.'="'.e((string) $value).'"';
        }

        return $html;
    }

    protected function guessType(string $path): string
    {
        $extension = strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

        return $extension === 'css' ? 'css' : 'js';
    }
}
