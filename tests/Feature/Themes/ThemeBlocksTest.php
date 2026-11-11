<?php

use App\Services\UiBlocksRegistry;
use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\Blocks\ThemeBlockLoader;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\ThemeManifest;
use Frnkln\Themes\ThemeValidator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->themesPath = storage_path('framework/testing/theme-blocks-'.uniqid());
    File::ensureDirectoryExists($this->themesPath);
});

afterEach(function () {
    File::deleteDirectory($this->themesPath);
});

/**
 * @param  array<string, mixed>  $manifest
 */
function makeBlocksTheme(string $themesPath, string $id = 'acme', array $manifest = []): string
{
    $path = $themesPath.DIRECTORY_SEPARATOR.$id;
    File::ensureDirectoryExists($path.'/blocks');
    File::put($path.'/theme.json', json_encode(array_replace(['id' => $id, 'name' => 'Acme', 'supports' => ['builder-blocks']], $manifest)));

    return $path;
}

/**
 * @param  array<string, mixed>|string  $json
 */
function makeThemeBlock(string $themePath, string $name, array|string $json, ?string $view = '<section>{{ $props[\'title\'] ?? \'\' }}</section>'): void
{
    $dir = $themePath.'/blocks/'.$name;
    File::ensureDirectoryExists($dir);
    File::put($dir.'/block.json', is_string($json) ? $json : json_encode($json));

    if ($view !== null) {
        File::put($dir.'/view.blade.php', $view);
    }
}

function validThemeBlock(array $overrides = []): array
{
    return array_replace([
        'icon' => 'Image01Icon',
        'section' => true,
        'defaultProps' => ['title' => 'Hello', 'image' => '{theme_assets}/img/a.jpg', 'items' => []],
        'fields' => [
            ['key' => 'title', 'type' => 'text'],
            ['key' => 'image', 'type' => 'image', 'label' => 'Literal label'],
            ['key' => 'items', 'type' => 'repeater', 'itemLabel' => 'name', 'fields' => [['key' => 'name'], ['key' => 'icon', 'type' => 'select', 'options' => 'icons']]],
        ],
    ], $overrides);
}

/**
 * Manager + catalog over the temporary themes folder, with `acme` active.
 *
 * @return array{0: ThemeManager, 1: ThemeBlockCatalog}
 */
function blocksThemeManager(string $themesPath): array
{
    $validator = new ThemeValidator;
    $manifest = new ThemeManifest(new Filesystem, $validator, $themesPath, $themesPath.'/manifest.php', new ThemeBlockLoader);
    $manager = new ThemeManager($manifest, $validator);
    $manager->setActiveTheme('acme');

    return [$manager, new ThemeBlockCatalog($manager)];
}

test('a valid block is normalized with a core-derived type, default labels and theme assets', function () {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'hero', validThemeBlock());

    $result = (new ThemeBlockLoader)->load($theme, 'acme');
    $block = $result['blocks']['acme/hero'];

    expect($result['errors'])->toBe([])
        ->and($block['type'])->toBe('acme/hero')
        ->and($block['label'])->toBe('acme::blocks.hero.name')
        ->and($block['defaultProps']['image'])->toBe('/vendor/themes/acme/img/a.jpg')
        ->and($block['fields'][0]['label'])->toBe('acme::blocks.fields.title')
        ->and($block['fields'][1]['label'])->toBe('Literal label')
        ->and($block['fields'][2]['fields'][0]['type'])->toBe('text');
});

test('a block manifest cannot set its type, view or category', function (string $key, mixed $value) {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'hero', validThemeBlock([$key => $value]));

    $result = (new ThemeBlockLoader)->load($theme, 'acme');

    expect($result['blocks'])->toBe([])
        ->and(implode(' ', $result['errors']['hero']))->toContain("Unknown key \"{$key}\"");
})->with([
    'type' => ['type', 'core/heading'],
    'view' => ['view', '../../../../.env'],
    'category' => ['category', 'basic'],
]);

test('invalid block schemas are rejected one by one', function (array $block, string $message) {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'broken', $block);
    makeThemeBlock($theme, 'fine', validThemeBlock());

    $result = (new ThemeBlockLoader)->load($theme, 'acme');

    expect(array_keys($result['blocks']))->toBe(['acme/fine'])
        ->and(implode(' ', $result['errors']['broken']))->toContain($message);
})->with([
    'unsupported field type' => [validThemeBlock(['fields' => [['key' => 'title', 'type' => 'script']]]), 'type must be one of'],
    'field without default' => [validThemeBlock(['fields' => [['key' => 'missing']]]), 'no matching entry in defaultProps'],
    'nested repeater' => [validThemeBlock(['fields' => [['key' => 'items', 'type' => 'repeater', 'fields' => [['key' => 'x', 'type' => 'repeater', 'fields' => [['key' => 'y']]]]]]]), 'type must be one of'],
    'icon that is not a component name' => [validThemeBlock(['icon' => '<svg onload=alert(1)>']), '"icon" must be'],
    'select without options' => [validThemeBlock(['fields' => [['key' => 'title', 'type' => 'select']]]), 'options must be a non-empty list'],
    'non-boolean section' => [validThemeBlock(['section' => 'yes']), '"section" must be a boolean'],
    'list as default props' => [validThemeBlock(['defaultProps' => ['a', 'b'], 'fields' => []]), '"defaultProps" must be an object'],
]);

test('blocks need a view file, a kebab-case folder and a valid size-limited manifest', function () {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'no-view', validThemeBlock(), view: null);
    makeThemeBlock($theme, 'Bad_Name', validThemeBlock());
    makeThemeBlock($theme, 'bad-json', '{ not json');
    makeThemeBlock($theme, 'huge', json_encode(validThemeBlock(['defaultProps' => ['title' => str_repeat('x', ThemeBlockLoader::MAX_MANIFEST_BYTES)]])));

    $result = (new ThemeBlockLoader)->load($theme, 'acme');

    expect($result['blocks'])->toBe([])
        ->and($result['errors']['no-view'][0])->toContain('Missing view.blade.php')
        ->and($result['errors']['Bad_Name'][0])->toContain('kebab-case')
        ->and($result['errors']['bad-json'][0])->toContain('not valid JSON')
        ->and($result['errors']['huge'][0])->toContain('larger than');
});

test('symlinked block folders are not followed', function () {
    $theme = makeBlocksTheme($this->themesPath);
    $outside = $this->themesPath.'/outside';
    makeThemeBlock($outside, 'evil', validThemeBlock());

    if (! @symlink($outside.'/blocks/evil', $theme.'/blocks/evil')) {
        $this->markTestSkipped('Symlinks are not available on this system.');
    }

    $result = (new ThemeBlockLoader)->load($theme, 'acme');

    expect($result['blocks'])->toBe([])
        ->and($result['errors']['evil'][0])->toContain('symlinks are not followed');
});

test('themes without the builder-blocks capability expose no blocks', function () {
    $theme = makeBlocksTheme($this->themesPath, manifest: ['supports' => []]);
    makeThemeBlock($theme, 'hero', validThemeBlock());

    [$manager, $catalog] = blocksThemeManager($this->themesPath);

    expect($manager->get('acme'))->not->toHaveKey('blocks')
        ->and($catalog->blocks('acme'))->toBe([]);
});

test('the catalog registers the active theme blocks with option sets and strict props', function () {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'hero', validThemeBlock());
    File::put($theme.'/blocks/options.json', json_encode(['icons' => [['value' => 'star', 'label' => 'Star']]]));

    [, $catalog] = blocksThemeManager($this->themesPath);
    $this->app->instance(ThemeBlockCatalog::class, $catalog);
    $catalog->register('acme');

    $registry = app(UiBlocksRegistry::class);
    $block = $registry->getBlock('acme/hero');

    expect($block['category'])->toBe('theme')
        ->and($block['view'])->toBe('acme-blocks::hero.view')
        ->and($block['fields'][2]['fields'][1]['options'])->toBe([['value' => 'star', 'label' => 'Star']]);

    $catalog->registerOptionSet('acme', 'icons', fn (): array => [['value' => 'bolt', 'label' => 'Bolt']]);
    expect($catalog->blocks('acme')[0]['fields'][2]['fields'][1]['options'])->toBe([['value' => 'bolt', 'label' => 'Bolt']]);

    File::put($theme.'/blocks/hero/view.blade.php', '{{ json_encode(array_keys($props)) }}');
    $html = html_entity_decode((string) $registry->renderViewBlock('acme/hero', ['title' => 'Hi', 'injected' => 'x']));

    expect($html)->toBe('["title","image","items"]');
});

test('a theme manifest cache written by an older core is rebuilt', function () {
    $theme = makeBlocksTheme($this->themesPath);
    makeThemeBlock($theme, 'hero', validThemeBlock());
    File::put($this->themesPath.'/manifest.php', '<?php return '.var_export(['acme' => ['id' => 'acme', 'path' => $theme, 'manifest' => ['name' => 'Acme']]], true).';');

    $this->app->detectEnvironment(fn (): string => 'production');
    [$manager] = blocksThemeManager($this->themesPath);

    expect($manager->get('acme')['blocks'])->toHaveKey('acme/hero');
});

test('theme.json supports must be a list of capability names', function () {
    $validator = new ThemeValidator;

    expect($validator->validate(['name' => 'X', 'supports' => ['builder-blocks']]))->toBe([])
        ->and($validator->validate(['name' => 'X', 'supports' => ['../evil']]))->toHaveKey('supports.0')
        ->and($validator->validate(['name' => 'X', 'supports' => 'builder-blocks']))->toHaveKey('supports');
});
