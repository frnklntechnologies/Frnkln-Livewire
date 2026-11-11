<?php

use App\Services\FrontendAssetService;
use Illuminate\Support\Facades\Blade;

test('component css files are inlined in the dashboard tailwind source', function () {
    $source = app(FrontendAssetService::class)->tailwindSource('resources/dashboard/css/app.css');

    foreach (['.app-logo-fx', '.plate-editor-wrapper', '.menu-drag-ghost', '.builder-theme-scope', '@keyframes radarPulse1'] as $marker) {
        expect($source)->toContain($marker);
    }
});

test('views do not carry the style blocks that moved to css files', function () {
    $views = [
        'components/app-logo-icon.blade.php',
        'components/ui/rich-text-editor.blade.php',
        'pages/menus/form.blade.php',
        'pages/errors/index.blade.php',
    ];

    foreach ($views as $view) {
        expect(file_get_contents(resource_path('dashboard/views/'.$view)))->not->toContain('<style');
    }
});

test('x-show elements use x-cloak instead of inline display none', function () {
    $offenders = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path(), FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! str_ends_with($file->getPathname(), '.blade.php')) {
            continue;
        }

        if (preg_match('/<[^>]*x-show=[^>]*style="display:\s*none;?"[^>]*>/s', file_get_contents($file->getPathname()))) {
            $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
        }
    }

    expect($offenders)->toBe([]);
});

test('critical css component renders the cloak rule and optionally the page background', function () {
    $plain = preg_replace("/\s+/", '', Blade::render('<x-critical-css />'));
    $withBackground = preg_replace("/\s+/", '', Blade::render('<x-critical-css page-background />'));

    expect($plain)->toContain('[x-cloak]{display:none!important;}')->not->toContain('html{background-color:oklch(1')
        ->and($withBackground)->toContain('[x-cloak]{display:none!important;}')->toContain('html.dark{background-color:oklch(0.145');
});
