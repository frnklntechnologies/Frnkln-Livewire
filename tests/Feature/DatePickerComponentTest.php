<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    view()->share('errors', new ViewErrorBag);
});

test('date picker submits native date formats and lazy loads the picker', function () {
    $html = Blade::render('<x-ui.date-picker name="birthday" value="2000-05-17 00:00:00" />');

    expect($html)
        ->toContain('data-alpine-lazy="datePicker"')
        ->toContain('name="birthday"')
        ->toContain('value="2000-05-17"')
        ->toContain('data-date-picker="date"')
        ->not->toContain('--}}')
        ->not->toContain('two-way binding');
});

test('datetime picker normalizes database and Carbon values to the datetime-local format', function () {
    expect(Blade::render('<x-ui.date-picker name="at" type="datetime" value="2026-01-02 13:45:10" />'))
        ->toContain('value="2026-01-02T13:45"')
        ->toContain('enableTime: true');

    expect(Blade::render('<x-ui.date-picker name="at" type="datetime" :value="$at" />', ['at' => CarbonImmutable::parse('2026-03-04 08:09:00')]))
        ->toContain('value="2026-03-04T08:09"');
});

test('date picker binds two way to a parent Alpine model', function () {
    $html = Blade::render('<x-ui.date-picker name="due_date" model="taskForm.due_date" />');

    expect($html)
        ->toContain('x-model="taskForm.due_date"')
        ->toContain('x-effect="sync(taskForm.due_date)"');
});

test('dashboard and plugin admin views use the date picker instead of native date inputs', function () {
    $files = array_merge(
        File::allFiles(resource_path('dashboard/views')),
        ...array_map(fn (string $dir) => File::allFiles($dir), glob(resource_path('plugins/*/resources/views'))),
    );

    $offenders = collect($files)
        ->filter(fn ($file) => str_ends_with($file->getFilename(), '.blade.php'))
        ->filter(fn ($file) => preg_match('/type="(date|datetime-local)"/', $file->getContents()) === 1)
        ->map(fn ($file) => str_replace(resource_path(), '', $file->getPathname()))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
