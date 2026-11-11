<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\PageRendererService;
use App\Tables\PagesTable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
});

test('admin can access the visual page builder', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['pages.view', 'pages.edit']);

    $page = Page::create([
        'title' => 'Landing Page Hero',
        'slug' => 'landing-hero',
        'template' => 'full_width',
        'status' => 'published',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('pages.builder', $page));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.builder.index')
        ->assertViewHas('page')
        ->assertViewHas('registeredBlocks');
});

test('access to visual page builder redirects when disabled in settings', function () {
    Setting::setValue('general.enable_visual_builder', false);

    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['pages.view', 'pages.edit']);

    $page = Page::create([
        'title' => 'Landing Page Hero',
        'slug' => 'landing-hero-2',
        'template' => 'full_width',
        'status' => 'published',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('pages.builder', $page->uuid ?: $page->id));

    $response->assertRedirect(route('pages.edit', $page->uuid ?: $page->id));
    $response->assertSessionHas('error');

    Setting::setValue('general.enable_visual_builder', true);
});

test('admin can update page using the visual builder', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.edit');

    $page = Page::create([
        'title' => 'Empresa',
        'slug' => 'empresa',
        'template' => 'default',
        'status' => 'published',
    ]);

    $builderContent = [
        'version' => '1.0',
        'sections' => [
            [
                'id' => 'sec_1',
                'name' => 'Hero',
                'settings' => [
                    'padding' => ['top' => '80px', 'bottom' => '80px'],
                    'backgroundColor' => '#f8fafc',
                ],
                'rows' => [
                    [
                        'id' => 'row_1',
                        'layout' => '1',
                        'columns' => [
                            [
                                'id' => 'col_1',
                                'width' => 12,
                                'blocks' => [
                                    [
                                        'id' => 'blk_1',
                                        'type' => 'core/heading',
                                        'props' => [
                                            'text' => 'Inovação e Qualidade',
                                            'tag' => 'h1',
                                            'align' => 'center',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_2',
                                        'type' => 'core/button',
                                        'props' => [
                                            'text' => 'Fale Conosco',
                                            'url' => '/contato',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($admin)
        ->put(route('pages.builder.update', $page), [
            'title' => 'Nossa Empresa',
            'status' => 'published',
            'template' => 'full_width',
            'builder_content' => $builderContent,
        ]);

    $page->refresh();

    expect($page->title)->toBe('Nossa Empresa');
    expect($page->template)->toBe('full_width');
    expect($page->use_builder)->toBeTrue();
    expect($page->builder_content)->toBeArray();
    expect($page->content)->toContain('Inovação e Qualidade');
    expect($page->content)->toContain('Fale Conosco');
});

test('PageRendererService accurately compiles builder tree into html', function () {
    $service = app(PageRendererService::class);

    $content = [
        'sections' => [
            [
                'id' => 'sec_abc',
                'settings' => ['backgroundColor' => '#ffffff'],
                'rows' => [
                    [
                        'columns' => [
                            [
                                'width' => 12,
                                'blocks' => [
                                    [
                                        'type' => 'core/heading',
                                        'props' => ['text' => 'Hello World', 'tag' => 'h1'],
                                    ],
                                    [
                                        'type' => 'core/blockquote',
                                        'props' => ['quote' => 'Great vision', 'author' => 'Steve Jobs'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $html = $service->compileToHtml($content);
    expect($html)->toContain('<h1 class="builder-heading text-left font-bold mb-4">Hello World</h1>');
    expect($html)->toContain('Great vision');
    expect($html)->toContain('Steve Jobs');

    $text = $service->compileToText($content);
    expect($text)->toBe('Hello World Great vision — Steve Jobs');
});

test('admin can enable visual builder as default editor in general settings', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $admin->givePermissionTo('settings.general');

    $response = $this->actingAs($admin)
        ->put(route('settings.general.update'), [
            'timezone' => 'America/Sao_Paulo',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'enable_visual_builder' => true,
            'default_visual_builder' => true,
            'layout_style' => 'sidebar',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(filter_var(Setting::getValue('general.default_visual_builder'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
    expect(filter_var(Setting::getValue('general.enable_visual_builder'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
});

test('pages table actions prioritize builder when default_visual_builder is enabled', function () {
    Setting::setValue('general.enable_visual_builder', true);
    Setting::setValue('general.default_visual_builder', true);

    $table = new PagesTable(request());
    $actions = $table->actions();

    $actionNames = array_map(fn ($a) => $a->toArray()['name'], $actions);
    expect($actionNames[0])->toBe('builder');

    Setting::setValue('general.default_visual_builder', false);
    $tableDefaultFalse = new PagesTable(request());
    $actionsDefaultFalse = $tableDefaultFalse->actions();
    $actionNamesDefaultFalse = array_map(fn ($a) => $a->toArray()['name'], $actionsDefaultFalse);
    expect($actionNamesDefaultFalse)->toContain('builder');
    expect($actionNamesDefaultFalse)->toContain('edit');
});
