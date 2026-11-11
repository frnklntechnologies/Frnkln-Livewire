<?php

use App\Services\IconService;

test('render returns the hugeicons svg with size styles', function () {
    $svg = IconService::render('home', 20, 1.75, 'class="x"');

    expect($svg)->toStartWith('<svg')
        ->toContain('width: 20px; height: 20px;')
        ->toContain('class="x"');
});

test('render falls back to the folder icon for unknown names', function () {
    $folder = IconService::render('folder-01');

    expect(IconService::render('definitely-not-an-icon-xyz'))->toBe($folder);
});

test('every icon named in table classes resolves to a real hugeicon', function () {
    $files = array_merge(glob(app_path('Tables/*.php')), glob(resource_path('plugins/*/src/Tables/*.php')));
    $unresolved = [];

    foreach ($files as $file) {
        preg_match_all("/->icon\('([^']+)'\)/", file_get_contents($file), $matches);

        foreach ($matches[1] as $name) {
            $resolved = IconService::toHugeIcon($name, '__missing__');
            if (! is_file(base_path("vendor/afatmustafa/blade-hugeicons/resources/svg/{$resolved}.svg"))) {
                $unresolved[] = basename($file).": {$name}";
            }
        }
    }

    expect($unresolved)->toBe([]);
});
