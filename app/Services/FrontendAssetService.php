<?php

namespace App\Services;

use Frnkln\Support\Paths;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Build-free frontend pipeline: renders the tags that replace `@vite`.
 *
 * - JS entries are native ES modules served by FrontendAssetController from `resources/`, wired together by an
 *   import map (bare specifiers → vendored ESM files in `public/vendor/libs/js`, own modules → content-hashed URLs).
 * - CSS entries are Tailwind v4 sources inlined as `<style type="text/tailwindcss">` and compiled in the browser
 *   by the vendored Tailwind runtime. Relative `@import`s are inlined here because the runtime cannot load files.
 * - Other CSS entries (e.g. `vendor/libs/css/flatpickr.css`) are plain stylesheets from `public/`.
 */
class FrontendAssetService
{
    /** URL prefix of the route that serves JS modules from resources/. */
    public const MODULE_PREFIX = '_assets';

    /** @var array<string, string> Bare import specifier => vendored ESM file in public/vendor/libs/js. */
    public const VENDOR_MODULES = [
        'alpinejs' => 'alpine.js',
        '@alpinejs/collapse' => 'alpine-collapse.js',
        '@alpinejs/focus' => 'alpine-focus.js',
        'sortablejs' => 'sortable.js',
        '@github/webauthn-json' => 'webauthn-json.js',
        'apexcharts' => 'apexcharts.js',
        'qrcode' => 'qrcode.js',
        'flatpickr' => 'flatpickr.js',
        'dompurify' => 'dompurify.js',
        'tiptap' => 'tiptap.js',
        'codemirror' => 'codemirror.js',
    ];

    public const TAILWIND_RUNTIME = 'vendor/libs/js/tailwindcss-browser.js';

    private const HASH_CACHE_KEY = 'frontend-assets.hashes';

    /** @var array<string, string>|null Module URL path => absolute file, memoized per request. */
    private ?array $modules = null;

    /** @var array<string, string>|null Absolute file => short content hash, memoized per request. */
    private ?array $hashes = null;

    /** @var array<string, string> Absolute CSS entry => inlined Tailwind source, memoized per request. */
    private array $tailwindSources = [];

    /**
     * Render the tags for the given entries, in order. Call it once per document: the import map is emitted
     * before the first JS entry and the Tailwind runtime after the first Tailwind source.
     *
     * @param  array<int, string>|string  $entries  Paths relative to the project root, as previously given to `@vite`.
     */
    public function render(array|string $entries): HtmlString
    {
        $html = [];
        $importMapRendered = false;
        $runtimeRendered = false;

        foreach ((array) $entries as $entry) {
            if (str_ends_with($entry, '.js')) {
                if (! $importMapRendered) {
                    $html[] = $this->renderImportMap($entry);
                    $importMapRendered = true;
                }
                $html[] = $this->renderModule($entry);

                continue;
            }

            if (! str_ends_with($entry, '.css')) {
                throw new InvalidArgumentException("Unsupported frontend asset [{$entry}].");
            }

            if (! str_starts_with($entry, 'resources/')) {
                $html[] = '<link rel="stylesheet" href="'.e($this->publicUrl($entry)).'">';

                continue;
            }

            $source = $this->tailwindSource($entry);
            $html[] = '<style type="text/tailwindcss">'.str_ireplace('</style', '<\/style', $source).'</style>';

            if (! $runtimeRendered) {
                $html[] = '<script src="'.e(asset(self::TAILWIND_RUNTIME).'?v='.substr(md5($source), 0, 12)).'" data-navigate-track="reload"></script>';
                $runtimeRendered = true;
            }
        }

        return new HtmlString(implode("\n", $html));
    }

    /**
     * Tailwind source of a CSS entry with relative `@import`s inlined, comments and indentation stripped.
     */
    public function tailwindSource(string $entry): string
    {
        $file = $this->confine(base_path($entry), resource_path());

        return $this->tailwindSources[$file] ??= $this->compact($this->inlineImports($file, []));
    }

    /**
     * Import map for the area of the given entry: vendored libraries plus content-hashed URLs of own modules.
     *
     * @return array{imports: array<string, string>}
     */
    public function importMap(string $entry): array
    {
        $imports = [];
        foreach (self::VENDOR_MODULES as $specifier => $file) {
            $imports[$specifier] = $this->publicUrl('vendor/libs/js/'.$file);
        }

        foreach ($this->areaModules($entry) as $path => $file) {
            $url = url(self::MODULE_PREFIX.'/'.$path);
            $imports[$url] = $url.'?v='.$this->hash($file);
        }

        return ['imports' => $imports];
    }

    /**
     * Lazily mounted Alpine components (data-alpine-lazy) of the dashboard and plugins.
     *
     * @return array<string, string> camelCase component name => versioned module URL
     */
    public function lazyComponents(): array
    {
        $components = [];
        foreach ($this->modules() as $path => $file) {
            if (preg_match('#^(dashboard|plugins/[^/]+)/js/components/([^/]+)\.js$#', $path, $matches)) {
                $name = (string) preg_replace_callback('/-([a-z])/', fn (array $letter): string => strtoupper($letter[1]), $matches[2]);
                $components[$name] = url(self::MODULE_PREFIX.'/'.$path).'?v='.$this->hash($file);
            }
        }

        return $components;
    }

    /**
     * Resolve a module URL path (e.g. `dashboard/js/lib/http.js`) to its file, or null when it is not a served module.
     */
    public function resolveModule(string $path): ?string
    {
        if (! preg_match('#^[A-Za-z0-9_\-./]+\.js$#', $path) || str_contains($path, '..')) {
            return null;
        }

        return $this->modules()[$path] ?? null;
    }

    /**
     * Versioned URL of a file in public/.
     */
    public function publicUrl(string $path): string
    {
        $file = $this->confine(public_path($path), public_path());

        return asset($path).'?v='.$this->hash($file);
    }

    /**
     * All servable JS modules, keyed by URL path.
     *
     * @return array<string, string>
     */
    public function modules(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $roots = ['dashboard/js' => resource_path('dashboard/js')];
        foreach (glob(Paths::plugins().'/*/resources/js', GLOB_ONLYDIR) ?: [] as $dir) {
            $roots['plugins/'.basename(dirname(dirname($dir))).'/js'] = $dir;
        }
        foreach (glob(Paths::themes().'/*/resources/js', GLOB_ONLYDIR) ?: [] as $dir) {
            $roots['themes/'.basename(dirname(dirname($dir))).'/js'] = $dir;
        }

        $modules = [];
        foreach ($roots as $prefix => $dir) {
            $realDir = realpath($dir);
            if ($realDir === false) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($realDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                $realFile = $file->getRealPath();
                if (! $file->isFile() || $file->getExtension() !== 'js' || $realFile === false || ! str_starts_with($realFile, $realDir.DIRECTORY_SEPARATOR)) {
                    continue;
                }

                $relative = str_replace('\\', '/', substr($realFile, strlen($realDir) + 1));
                $modules[$prefix.'/'.$relative] = $realFile;
            }
        }

        ksort($modules);

        return $this->modules = $modules;
    }

    private function renderImportMap(string $entry): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR;
        $html = '<script type="importmap">'.json_encode($this->importMap($entry), $flags).'</script>';

        if (str_starts_with($this->modulePath($entry), 'dashboard/')) {
            $html .= "\n".'<script type="application/json" id="lazy-components-manifest">'.json_encode((object) $this->lazyComponents(), $flags).'</script>';
        }

        return $html;
    }

    private function renderModule(string $entry): string
    {
        $path = $this->modulePath($entry);
        $url = url(self::MODULE_PREFIX.'/'.$path);
        $imports = $this->importMap($entry)['imports'];

        $html = [];
        foreach ($this->staticImports($this->modules()[$path], $path) as $dependency) {
            $html[] = '<link rel="modulepreload" href="'.e($imports[$dependency] ?? $dependency).'">';
        }

        // The entry query string carries a hash of every module of its area, so Livewire's navigate
        // (data-navigate-track) reloads the page whenever any of them changes, as it did with Vite's hashed bundles.
        $version = substr(md5(implode('|', array_map(fn (string $file): string => $this->hash($file), $this->areaModules($entry)))), 0, 12);
        $html[] = '<script type="module" src="'.e($url.'?v='.$version).'" data-navigate-track="reload"></script>';

        return implode("\n", $html);
    }

    /**
     * Static import graph of a module (for modulepreload), as import map keys: own modules as unversioned URLs,
     * vendored libraries as bare specifiers. Dynamic `import()`s are left lazy.
     *
     * @param  array<string, true>  $seen
     * @return array<int, string>
     */
    private function staticImports(string $file, string $path, array &$seen = []): array
    {
        $code = (string) file_get_contents($file);
        preg_match_all('/^\s*(?:import|export)\s+(?:[\w*{}\s,$]+?\s+from\s+)?[\'"]([^\'"]+)[\'"]/m', $code, $matches);

        $dependencies = [];
        foreach ($matches[1] as $specifier) {
            if (isset(self::VENDOR_MODULES[$specifier])) {
                $key = $specifier;
                $childPath = null;
            } elseif (str_starts_with($specifier, '.')) {
                $childPath = $this->normalizeUrlPath(dirname($path).'/'.$specifier);
                $key = url(self::MODULE_PREFIX.'/'.$childPath);
            } else {
                continue;
            }

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $dependencies[] = $key;

            if ($childPath !== null && isset($this->modules()[$childPath])) {
                array_push($dependencies, ...$this->staticImports($this->modules()[$childPath], $childPath, $seen));
            }
        }

        return $dependencies;
    }

    /**
     * Modules of the entry's area: dashboard and plugins for dashboard entries, the theme's own for theme entries.
     *
     * @return array<string, string>
     */
    private function areaModules(string $entry): array
    {
        $path = $this->modulePath($entry);
        $area = str_starts_with($path, 'themes/')
            ? fn (string $module): bool => str_starts_with($module, implode('/', array_slice(explode('/', $path), 0, 3)).'/')
            : fn (string $module): bool => ! str_starts_with($module, 'themes/');

        return array_filter($this->modules(), $area, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Map an entry path (relative to the project root) to its module URL path.
     */
    private function modulePath(string $entry): string
    {
        $file = realpath(base_path($entry));
        $path = $file === false ? false : array_search($file, $this->modules(), true);

        if ($path === false) {
            throw new InvalidArgumentException("Unable to locate JS module [{$entry}].");
        }

        return $path;
    }

    /**
     * Inline relative `@import`s recursively; package imports (`tailwindcss`) are left for the runtime.
     *
     * @param  array<string, true>  $stack
     */
    private function inlineImports(string $file, array $stack): string
    {
        if (isset($stack[$file])) {
            throw new InvalidArgumentException("Circular CSS @import of [{$file}].");
        }
        $stack[$file] = true;

        return (string) preg_replace_callback(
            '/@import\s+[\'"](\.{1,2}\/[^\'"]+)[\'"]\s*;/',
            fn (array $matches): string => $this->inlineImports($this->confine(dirname($file).'/'.$matches[1], resource_path()), $stack),
            (string) file_get_contents($file),
        );
    }

    /**
     * Strip comments, indentation and blank lines; the Tailwind compiler does not need them.
     *
     * A source with `@import`s starts with Tailwind's own layer order statement: Chrome's preload scanner ignores the
     * style's type and would request `@import 'tailwindcss'` as a URL, but it stops looking for imports after any
     * other rule. Sources without imports get `@import "tailwindcss"` prepended in memory by the runtime.
     */
    private function compact(string $css): string
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
        $source = implode("\n", array_filter(array_map('trim', preg_split('/\R/', $css) ?: []), fn (string $line): bool => $line !== ''));

        return str_contains($source, '@import') ? "@layer theme, base, components, utilities;\n".$source : $source;
    }

    private function normalizeUrlPath(string $path): string
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    /**
     * Short content hash of a module or public file.
     *
     * Hashes of every module and vendored file are computed together and cached under one key; the cache is
     * reused while the size and modification time of every file stay the same (a single stat per file per request).
     */
    private function hash(string $file): string
    {
        if ($this->hashes === null) {
            $files = array_values($this->modules());
            $vendorFiles = [...glob(public_path('vendor/libs/js/*.js')) ?: [], ...glob(public_path('vendor/libs/css/*.css')) ?: []];
            foreach ($vendorFiles as $vendorFile) {
                $files[] = (string) realpath($vendorFile);
            }

            $fingerprint = md5(implode('|', array_map(fn (string $path): string => $path.':'.filesize($path).':'.filemtime($path), $files)));
            $cached = Cache::get(self::HASH_CACHE_KEY);

            if (! is_array($cached) || ($cached['fingerprint'] ?? null) !== $fingerprint) {
                $hashes = [];
                foreach ($files as $path) {
                    $hashes[$path] = substr((string) md5_file($path), 0, 12);
                }
                $cached = ['fingerprint' => $fingerprint, 'hashes' => $hashes];
                Cache::forever(self::HASH_CACHE_KEY, $cached);
            }

            $this->hashes = $cached['hashes'];
        }

        return $this->hashes[$file] ??= substr((string) md5_file($file), 0, 12);
    }

    /**
     * Resolve a path and ensure it is an existing file inside the given root.
     */
    private function confine(string $path, string $root): string
    {
        $realRoot = realpath($root);
        $realPath = realpath($path);

        if ($realRoot === false || $realPath === false || ! is_file($realPath) || ! str_starts_with($realPath, $realRoot.DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException("Frontend asset [{$path}] is missing or outside [{$root}].");
        }

        return $realPath;
    }
}
