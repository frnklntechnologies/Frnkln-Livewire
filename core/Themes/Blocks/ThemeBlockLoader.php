<?php

namespace Frnkln\Themes\Blocks;

use JsonException;

/**
 * Reads the Visual Builder blocks a theme ships in `resources/themes/{theme}/blocks`:
 *
 *   blocks/
 *   ├── options.json          optional named option sets for select fields ({ "icons": [...] })
 *   └── {block-name}/
 *       ├── block.json        metadata, default props and inspector fields (data only, see ThemeBlockSchema)
 *       └── view.blade.php    rendered with `$props` on the public site and in the builder preview
 *
 * Only direct, real (non-symlinked) children of the blocks directory are read, every file is confined to it
 * with realpath(), manifests are size-limited and each invalid block is skipped on its own with its errors.
 * Runs when the theme manifest is (re)built, never per request.
 */
class ThemeBlockLoader
{
    public const DIRECTORY = 'blocks';

    public const MANIFEST_FILE = 'block.json';

    public const VIEW_FILE = 'view.blade.php';

    public const OPTIONS_FILE = 'options.json';

    public const MAX_BLOCKS = 200;

    public const MAX_MANIFEST_BYTES = 262144;

    /**
     * @return array{
     *     blocks: array<string, array<string, mixed>>,
     *     options: array<string, array<int, array{value: string, label: string}>>,
     *     errors: array<string, array<int, string>>
     * }
     */
    public function load(string $themePath, string $themeId): array
    {
        $result = ['blocks' => [], 'options' => [], 'errors' => []];

        $blocksPath = rtrim($themePath, '/\\').DIRECTORY_SEPARATOR.self::DIRECTORY;
        if (! is_dir($blocksPath) || is_link($blocksPath)) {
            return $result;
        }

        $root = realpath($blocksPath);
        if ($root === false) {
            return $result;
        }

        $optionsFile = $root.DIRECTORY_SEPARATOR.self::OPTIONS_FILE;
        if (file_exists($optionsFile)) {
            $data = $this->readJson($optionsFile, $root, $error);
            if ($data === null) {
                $result['errors'][self::OPTIONS_FILE] = [$error];
            } else {
                $sets = ThemeBlockSchema::normalizeOptionSets($data);
                $result['options'] = $sets['options'];
                if ($sets['errors'] !== []) {
                    $result['errors'][self::OPTIONS_FILE] = $sets['errors'];
                }
            }
        }

        $entries = scandir($root) ?: [];
        sort($entries);

        foreach ($entries as $entry) {
            $path = $root.DIRECTORY_SEPARATOR.$entry;
            if ($entry === '.' || $entry === '..' || ! is_dir($path)) {
                continue;
            }

            if (count($result['blocks']) >= self::MAX_BLOCKS) {
                $result['errors'][$entry] = ['The theme declares more than '.self::MAX_BLOCKS.' blocks; the rest were ignored.'];

                break;
            }

            $errors = $this->loadBlock($path, $entry, $root, $themeId, $block);
            if ($errors !== []) {
                $result['errors'][$entry] = $errors;

                continue;
            }

            $result['blocks'][$block['type']] = $block;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $block
     * @return array<int, string>
     */
    private function loadBlock(string $path, string $name, string $root, string $themeId, ?array &$block): array
    {
        $block = null;

        if (! preg_match(ThemeBlockSchema::NAME_PATTERN, $name)) {
            return ["Block directory \"{$name}\" must be a lowercase kebab-case name."];
        }

        if (is_link($path) || ! $this->isConfined($path, $root)) {
            return ['Block directories must be real directories inside the theme blocks folder (symlinks are not followed).'];
        }

        $viewFile = $path.DIRECTORY_SEPARATOR.self::VIEW_FILE;
        if (! is_file($viewFile) || is_link($viewFile) || ! $this->isConfined($viewFile, $root)) {
            return ['Missing '.self::VIEW_FILE.'.'];
        }

        $data = $this->readJson($path.DIRECTORY_SEPARATOR.self::MANIFEST_FILE, $root, $error);
        if ($data === null) {
            return [$error];
        }

        $normalized = ThemeBlockSchema::normalize($data, $themeId, $name);
        $block = $normalized['block'];

        return $normalized['errors'];
    }

    /**
     * @param-out string $error
     *
     * @return array<mixed>|null
     */
    private function readJson(string $file, string $root, ?string &$error): ?array
    {
        $error = '';
        $basename = basename($file);

        if (! is_file($file) || is_link($file) || ! $this->isConfined($file, $root)) {
            $error = "Missing {$basename}.";

            return null;
        }

        if (filesize($file) > self::MAX_MANIFEST_BYTES) {
            $error = "{$basename} is larger than ".self::MAX_MANIFEST_BYTES.' bytes.';

            return null;
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $error = "{$basename} is not valid JSON: {$e->getMessage()}.";

            return null;
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            $error = "{$basename} must contain a JSON object.";

            return null;
        }

        return $data;
    }

    private function isConfined(string $path, string $root): bool
    {
        $real = realpath($path);

        return $real !== false && str_starts_with($real, $root.DIRECTORY_SEPARATOR);
    }
}
