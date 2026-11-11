<?php

use Illuminate\Support\Facades\Blade;

function renderBuilderHtml(): string
{
    $page = [
        'id' => 'test-page',
        'numeric_id' => 1,
        'title' => 'Builder',
        'slug' => 'builder',
        'status' => 'published',
        'template' => 'default',
        'builder_content' => ['sections' => []],
    ];

    return Blade::render('@include("dashboard::pages.builder.index", ["page" => $page, "registeredBlocks" => []])', ['page' => $page]);
}

it('exposes elementor style editing affordances in the canvas', function () {
    $html = renderBuilderHtml();

    expect($html)
        ->toContain('duplicateSection(')
        ->toContain('openContextMenu(')
        ->toContain('runContextAction(')
        ->toContain('startColumnResize(')
        ->toContain('data-row-grid')
        ->toContain('builder-draft-dialog')
        ->toContain('Recuperar rascunho');
});

it('supports keyboard shortcuts for clipboard, duplicate and reorder', function () {
    $html = file_get_contents(resource_path('dashboard/js/components/visual-page-builder.js'));

    expect($html)
        ->toContain("key === 'c'")
        ->toContain("key === 'x'")
        ->toContain("key === 'v'")
        ->toContain("key === 'd'")
        ->toContain("e.key === 'ArrowUp'");
});

it('renders every column width from 1 to 12 on the public renderer', function () {
    $renderer = file_get_contents(resource_path('dashboard/views/components/builder/renderer.blade.php'));

    foreach (range(1, 11) as $width) {
        expect($renderer)->toContain("col-span-12 md:col-span-{$width}'");
    }
});

it('loads the builder as a lazy Alpine component instead of inline Alpine.data', function () {
    $html = renderBuilderHtml();

    expect($html)->toContain('data-alpine-lazy="visualPageBuilder"')
        ->and($html)->not->toContain("Alpine.data('visualPageBuilder'");
});

it('applies section layout and visibility settings on the public renderer', function () {
    $content = ['sections' => [[
        'id' => 'sec_layout',
        'settings' => [
            'minHeight' => '60vh',
            'verticalAlign' => 'center',
            'columnGap' => 'lg',
            'hideOn' => ['mobile', 'tablet'],
        ],
        'rows' => [['id' => 'row_1', 'columns' => [
            ['id' => 'col_1', 'width' => 5, 'blocks' => []],
            ['id' => 'col_2', 'width' => 7, 'blocks' => []],
        ]]],
    ]]];

    $html = Blade::render('<x-builder.renderer :content="$content" />', ['content' => $content]);

    expect($html)
        ->toContain('min-height: 60vh')
        ->toContain('justify-content: center')
        ->toContain('gap-10')
        ->toContain('max-md:hidden')
        ->toContain('md:max-lg:hidden')
        ->toContain('col-span-12 md:col-span-5')
        ->toContain('col-span-12 md:col-span-7');
});

it('ignores unsafe section min-height values on the public renderer', function () {
    $content = ['sections' => [[
        'id' => 'sec_unsafe',
        'settings' => ['minHeight' => '100px; background:url(javascript:alert(1))'],
        'rows' => [['id' => 'row_1', 'columns' => [['id' => 'col_1', 'width' => 12, 'blocks' => []]]]],
    ]]];

    $html = Blade::render('<x-builder.renderer :content="$content" />', ['content' => $content]);

    expect($html)->not->toContain('min-height')->not->toContain('javascript:');
});

it('exposes layout and visibility controls in the builder inspector', function () {
    $html = renderBuilderHtml();

    expect($html)
        ->toContain('toggleSectionHide(')
        ->toContain('getRowLayoutClass(')
        ->toContain(__('pages.builder.sidebar.layout_title'))
        ->toContain(__('pages.builder.sidebar.min_height'));
});
