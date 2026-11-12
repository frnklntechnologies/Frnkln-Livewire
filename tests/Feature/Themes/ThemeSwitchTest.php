<?php

use App\Models\Page;
use App\Models\User;
use App\Services\PageRendererService;
use App\Services\ThemeSwitchImpactService;
use App\Services\UiBlocksRegistry;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\ThemeManifest;
use Frnkln\Themes\ThemeValidator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    useTheme('landor');
    view()->share('errors', new ViewErrorBag);

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create(['email_verified_at' => now()]);
    $this->admin->assignRole('Admin');
});

/**
 * Builder content with one single-block section per type; arrays are nested as a core/columns block.
 *
 * @param  array<int, string|array<int, string>>  $types
 * @return array<string, mixed>
 */
function switchBuilderContent(array $types): array
{
    $block = fn (string $type): array => ['id' => 'blk_'.uniqid(), 'type' => $type, 'props' => []];

    $sections = [];

    foreach ($types as $type) {
        $topBlock = is_array($type)
            ? ['id' => 'blk_cols', 'type' => 'core/columns', 'props' => ['columns' => [['id' => 'c1', 'width' => 12, 'blocks' => array_map($block, $type)]]]]
            : $block($type);

        $sections[] = [
            'id' => 'sec_'.str_replace(['/', '-'], '_', is_array($type) ? 'columns' : $type).'_'.uniqid(),
            'rows' => [[
                'id' => 'row',
                'columns' => [['id' => 'col', 'width' => 12, 'blocks' => [$topBlock]]],
            ]],
        ];
    }

    return ['version' => '1.0', 'sections' => $sections];
}

function builderPage(string $title, array $types): Page
{
    return Page::create([
        'title' => $title,
        'slug' => str($title)->slug().'-'.uniqid(),
        'status' => 'published',
        'use_builder' => true,
        'builder_content' => switchBuilderContent($types),
    ]);
}

test('the impact report counts theme blocks the target theme does not ship, nested ones included', function () {
    builderPage('Home', ['landor/hero-video', 'old-theme/hero', ['old-theme/cta', 'core/text']]);
    builderPage('Contato', ['landor/contact-form', 'core/heading']);

    $response = $this->actingAs($this->admin)->getJson(route('themes.impact', 'landor'));

    $response->assertOk()
        ->assertJsonPath('blocks', 2)
        ->assertJsonPath('pages_count', 1)
        ->assertJsonPath('pages.0.title', 'Home')
        ->assertJsonPath('pages.0.blocks', 2);
});

test('switching to a theme without builder blocks reports every theme block', function () {
    $themesPath = storage_path('framework/testing/theme-switch-'.uniqid());
    File::ensureDirectoryExists($themesPath.'/plain');
    File::put($themesPath.'/plain/theme.json', json_encode(['id' => 'plain', 'name' => 'Plain']));

    builderPage('Home', ['landor/hero-video', 'landor/about', 'core/text']);

    $validator = new ThemeValidator;
    $manager = new ThemeManager(new ThemeManifest(new Filesystem, $validator, $themesPath, $themesPath.'/manifest.php'), $validator);

    $report = (new ThemeSwitchImpactService($manager))->forTheme('plain');
    File::deleteDirectory($themesPath);

    expect($report['blocks'])->toBe(2)
        ->and($report['pages_count'])->toBe(1);
});

test('only theme managers can read the impact report of an installed theme', function () {
    $this->actingAs(User::factory()->create())->getJson(route('themes.impact', 'landor'))->assertForbidden();
    $this->actingAs($this->admin)->getJson(route('themes.impact', 'missing-theme'))->assertNotFound();
});

test('blocks of an inactive theme are reported as unavailable, other blocks are not', function () {
    $registry = app(UiBlocksRegistry::class);

    expect($registry->isUnavailable('old-theme/hero'))->toBeTrue()
        ->and($registry->isUnavailable('landor/hero-video'))->toBeFalse()
        ->and($registry->isUnavailable('core/text'))->toBeFalse()
        ->and($registry->isUnavailable('plugin/unknown'))->toBeFalse();
});

test('the public renderer skips sections holding only unavailable blocks and keeps the rest', function () {
    $content = switchBuilderContent(['old-theme/hero', 'core/heading', ['old-theme/cta', 'core/text']]);
    [$orphanSection, $headingSection, $columnsSection] = array_column($content['sections'], 'id');

    $html = Blade::render('<x-builder.renderer :content="$content" />', ['content' => $content]);

    expect($html)->not->toContain($orphanSection)
        ->toContain($headingSection)
        ->toContain($columnsSection);

    $compiled = app(PageRendererService::class)->compileToHtml($content);
    expect(substr_count($compiled, '<section'))->toBe(2);
});

test('the builder receives the installed theme names to explain unavailable blocks', function () {
    $page = builderPage('Home', ['old-theme/hero']);

    $this->actingAs($this->admin)->get(route('pages.builder', $page->uuid))
        ->assertOk()
        ->assertSee('installedThemes', false)
        ->assertSee('Landor Real Estate', false)
        ->assertSee(e(__('pages.builder.unavailable.inactive_theme')), false);
});
