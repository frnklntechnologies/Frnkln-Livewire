<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('backs every on-demand alpine component with a module the loader can discover', function () {
    $names = [];

    foreach (['resources/dashboard', 'resources/plugins'] as $root) {
        foreach (File::allFiles(base_path($root)) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')
                && preg_match_all('/data-alpine-lazy="([A-Za-z]+)"/', $file->getContents(), $matches)) {
                array_push($names, ...$matches[1]);
            }
        }
    }

    $names = array_values(array_unique($names));

    expect($names)->toContain('visualPageBuilder', 'kanbanBoard', 'mediaPicker', 'blueprintForm');

    $modules = array_merge(
        glob(resource_path('dashboard/js/components/*.js')) ?: [],
        glob(resource_path('plugins/*/resources/js/components/*.js')) ?: [],
    );
    $available = array_map(fn (string $path) => Str::camel(basename($path, '.js')), $modules);

    foreach ($names as $name) {
        expect($available)->toContain($name);
    }
});

it('keeps the heavy component logic out of the blade views', function () {
    $views = [
        'dashboard/views/pages/builder/index.blade.php' => "Alpine.data('visualPageBuilder'",
        'dashboard/views/pages/kanban/index.blade.php' => 'isDeletingColumn: false',
        'dashboard/views/components/ui/media-picker-modal.blade.php' => 'formatBytes',
        'plugins/blueprints/resources/views/partials/form.blade.php' => 'function blueprintForm(',
    ];

    foreach ($views as $view => $inlineMarker) {
        expect(file_get_contents(resource_path($view)))->not->toContain($inlineMarker);
    }
});
