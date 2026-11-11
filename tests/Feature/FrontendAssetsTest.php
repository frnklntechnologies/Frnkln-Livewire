<?php

use App\Services\FrontendAssetService;
use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->assets = app(FrontendAssetService::class);
});

test('dashboard entries render the import map, lazy components, module and tailwind runtime', function () {
    $html = $this->assets->render(['resources/dashboard/css/app.css', 'resources/dashboard/js/app.js'])->toHtml();

    expect($html)
        ->toContain('<style type="text/tailwindcss">')
        ->toContain(asset(FrontendAssetService::TAILWIND_RUNTIME).'?v=')
        ->toContain('<script type="importmap">')
        ->toContain('<script type="application/json" id="lazy-components-manifest">')
        ->toContain('<link rel="modulepreload" href="'.url('_assets/dashboard/js/lib/http.js').'?v=')
        ->toMatch('#<script type="module" src="'.preg_quote(url('_assets/dashboard/js/app.js'), '#').'\?v=[0-9a-f]{12}" data-navigate-track="reload"></script>#')
        ->not->toContain('/build/');

    expect(substr_count($html, '<script type="importmap">'))->toBe(1)
        ->and(substr_count($html, FrontendAssetService::TAILWIND_RUNTIME))->toBe(1);
});

test('import map maps every vendored library and versions own modules', function () {
    $imports = $this->assets->importMap('resources/dashboard/js/app.js')['imports'];

    foreach (FrontendAssetService::VENDOR_MODULES as $specifier => $file) {
        expect($imports[$specifier])->toStartWith(asset('vendor/libs/js/'.$file).'?v=')
            ->and(public_path('vendor/libs/js/'.$file))->toBeFile();
    }

    $httpModule = url('_assets/dashboard/js/lib/http.js');
    expect($imports[$httpModule])->toMatch('#^'.preg_quote($httpModule, '#').'\?v=[0-9a-f]{12}$#')
        ->and($imports)->not->toHaveKey(url('_assets/themes/consora/js/app.js'));
});

test('theme entries only expose the theme modules and no dashboard manifest', function () {
    $html = $this->assets->render(['resources/themes/consora/resources/js/app.js'])->toHtml();
    $imports = $this->assets->importMap('resources/themes/consora/resources/js/app.js')['imports'];

    expect($html)->not->toContain('lazy-components-manifest')
        ->and(array_keys($imports))->each->not->toContain('/_assets/dashboard/')
        ->and($imports)->toHaveKey(url('_assets/themes/consora/js/app.js'));
});

test('lazy components are discovered in the dashboard and in plugins', function () {
    $components = $this->assets->lazyComponents();

    expect($components)->toHaveKeys(['kanbanBoard', 'mediaPicker', 'visualPageBuilder', 'blueprintForm'])
        ->and($components['blueprintForm'])->toStartWith(url('_assets/plugins/blueprints/js/components/blueprint-form.js').'?v=');
});

test('tailwind source inlines the vendored css and leaves no imports for the browser runtime', function () {
    $source = $this->assets->tailwindSource('resources/dashboard/css/app.css');

    expect($source)
        ->toStartWith("@layer theme, base, components, utilities;\n@import 'tailwindcss' theme(static);\n")
        ->and(substr_count($source, '@import'))->toBe(1)
        ->and($source)
        ->not->toContain('@plugin')
        ->not->toContain('/*')
        ->toContain('@utility prose {')
        ->toContain('@custom-variant prose-headings')
        ->toContain('@utility scrollbar-hide')
        ->toContain('--animate-in:')
        ->toContain('@utility fade-in{')
        ->toContain('@custom-variant dark');
});

test('every import of the own modules resolves to a vendored library or an existing module', function () {
    $modules = $this->assets->modules();

    foreach ($modules as $path => $file) {
        preg_match_all('/(?:^\s*(?:import|export)\s+(?:[\w*{}\s,$]+?\s+from\s+)?|import\()\s*[\'"]([^\'"]+)[\'"]/m', file_get_contents($file), $matches);

        foreach ($matches[1] as $specifier) {
            if (str_starts_with($specifier, '.')) {
                expect($specifier)->toEndWith('.js')
                    ->and(realpath(dirname($file).'/'.$specifier))->toBeIn(array_values($modules));
            } else {
                expect(FrontendAssetService::VENDOR_MODULES)->toHaveKey($specifier);
            }
        }
    }
});

test('module route serves javascript and caches versioned urls immutably', function () {
    $response = $this->get('/_assets/dashboard/js/lib/http.js?v=abc');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('immutable')
        ->and($response->getFile()->getRealPath())->toBe(realpath(resource_path('dashboard/js/lib/http.js')));

    expect($this->get('/_assets/themes/consora/js/app.js')->headers->get('Cache-Control'))->toContain('no-cache');
});

test('module route refuses traversal and files that are not modules', function (string $path) {
    $this->get('/_assets/'.$path)->assertNotFound();
})->with([
    'parent traversal' => 'dashboard/js/../../../.env.js',
    'encoded traversal' => 'dashboard/js/%2e%2e/%2e%2e/css/app.js',
    'missing module' => 'dashboard/js/lib/missing.js',
    'outside the js roots' => 'plugins/blueprints/src/BlueprintsPlugin.js',
    'non javascript' => 'dashboard/css/app.css',
]);

test('dev command runs the web server and queue worker together', function () {
    Process::fake();

    $this->artisan('frnkln:dev')->assertSuccessful();

    Process::assertRan(fn ($process) => $process->command === [PHP_BINARY, 'artisan', 'serve']);
    Process::assertRan(fn ($process) => $process->command === [PHP_BINARY, 'artisan', 'queue:listen', '--tries=1']);
});

test('dashboard layouts load livewire deferred before the module bundle', function () {
    $html = $this->get('/'.Helpers::adminPrefix().'/login')->assertOk()->getContent();

    $livewire = strpos($html, 'data-update-uri');
    $module = strpos($html, '<script type="module"');

    expect($livewire)->not->toBeFalse()
        ->and($module)->not->toBeFalse()
        ->and($livewire)->toBeLessThan($module)
        ->and($html)->toMatch('/<script src="[^"]+livewire[^"]*"[^>]*\sdefer="true"/')
        ->toContain('<script type="importmap">')
        ->not->toContain('/build/assets/');
});

test('dashboard css thickens the default icon stroke through one variable', function () {
    $source = app(FrontendAssetService::class)->tailwindSource('resources/dashboard/css/app.css');

    expect($source)
        ->toMatch('/--icon-stroke-width: \d+(\.\d+)?;/')
        ->toContain("svg [stroke-width='1.5']")
        ->toContain('stroke-width: var(--icon-stroke-width);');
});
