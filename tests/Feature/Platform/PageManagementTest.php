<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\PageRendererService;
use App\Tables\PagesTable;
use Illuminate\Support\Facades\Blade;
use Plugins\Blueprints\Models\Blueprint;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);
});

test('admin can create a page', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.create');

    $response = $this->actingAs($admin)
        ->post(route('pages.store'), [
            'title' => 'Sobre a Empresa',
            'slug' => 'sobre-a-empresa',
            'template' => 'default',
            'status' => 'published',
        ]);

    $response->assertRedirect(route('pages.index'));
    expect(Page::where('slug', 'sobre-a-empresa')->exists())->toBeTrue();
});

test('admin can create a page even if another page was soft-deleted with the same slug', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['pages.create', 'pages.delete']);

    // Soft delete a page
    $oldPage = Page::create([
        'title' => 'Contato Antigo',
        'slug' => 'contato',
        'template' => 'default',
        'status' => 'published',
    ]);
    $oldPage->delete();

    expect(Page::onlyTrashed()->where('slug', 'contato')->exists())->toBeTrue();

    // Now create a new page with the same slug
    $response = $this->actingAs($admin)
        ->post(route('pages.store'), [
            'title' => 'Contato Novo',
            'slug' => 'contato',
            'template' => 'default',
            'status' => 'published',
        ]);

    $response->assertRedirect(route('pages.index'));
    expect(Page::where('slug', 'contato')->count())->toBe(1);
    expect(Page::withTrashed()->where('slug', 'contato')->count())->toBe(2);
});

test('creating a page with an active duplicated slug returns validation error', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.create');

    Page::create([
        'title' => 'Serviços Ativos',
        'slug' => 'servicos',
        'template' => 'default',
        'status' => 'published',
    ]);

    $response = $this->actingAs($admin)
        ->post(route('pages.store'), [
            'title' => 'Outros Serviços',
            'slug' => 'servicos',
            'template' => 'default',
            'status' => 'published',
        ]);

    $response->assertSessionHasErrors('slug');
});

test('creating a page without slug auto-generates slug from title', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.create');

    $response = $this->actingAs($admin)
        ->post(route('pages.store'), [
            'title' => 'Termos e Condições de Uso',
            'slug' => '',
            'template' => 'default',
            'status' => 'published',
        ]);

    $response->assertRedirect(route('pages.index'));
    expect(Page::where('slug', 'termos-e-condicoes-de-uso')->exists())->toBeTrue();
});

test('pages table identifies blog page via is_blog_page column', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.view');

    $page = Page::create([
        'title' => 'Meu Blog',
        'slug' => 'blog',
        'template' => 'default',
        'status' => 'published',
    ]);

    Setting::setValue('blog.blog_page', (string) $page->id);

    $table = (new PagesTable(request()))->toArray();

    $pageRow = collect($table['rows'])->firstWhere('title', 'Meu Blog');

    expect($pageRow)->not->toBeNull();
    expect($pageRow['is_blog_page'])->toBeTrue();
});

test('pages index renders successfully with array filter query parameters', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('pages.view');

    Page::create([
        'title' => 'Página Teste',
        'slug' => 'pagina-teste',
        'template' => 'default',
        'status' => 'published',
    ]);

    $response = $this->actingAs($admin)->get(route('pages.index', [
        'filter' => [
            'status' => ['published'],
            'template' => ['default'],
        ],
    ]));

    $response->assertOk();
    $response->assertSee('Página Teste');
});

test('admin can view page edit form when blueprints are active for pages', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['pages.view', 'pages.edit']);

    $page = Page::create([
        'title' => 'Página com Blueprint',
        'slug' => 'pagina-com-blueprint',
        'template' => 'default',
        'status' => 'published',
    ]);

    if (class_exists(Blueprint::class)) {
        Blueprint::create([
            'title' => 'Campos Extras de Página',
            'slug' => 'campos-extras-pagina',
            'status' => 'active',
            'rules' => [
                [['param' => 'entity_type', 'operator' => '==', 'value' => 'pages']],
            ],
            'schema' => [
                'location' => 'main',
                'position' => 10,
                'style' => 'card',
                'fields' => [
                    [
                        'name' => 'subtitulo_custom',
                        'label' => 'Subtítulo Customizado',
                        'type' => 'text',
                    ],
                ],
            ],
        ]);
    }

    $response = $this->actingAs($admin)->get(route('pages.edit', $page->uuid));

    $response->assertOk();
    $response->assertSee('Página com Blueprint');
});

test('visual page builder renders with full React-parity layout and saves builder content', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo(['pages.view', 'pages.edit']);

    $page = Page::create([
        'title' => 'Landing Page Visual',
        'slug' => 'landing-page-visual',
        'status' => 'published',
        'template' => 'default',
    ]);

    $response = $this->actingAs($admin)->get(route('pages.builder', $page->uuid));

    $response->assertOk();
    $response->assertSee('Visual Builder');
    $response->assertSee('Landing Page Visual');
    $response->assertSee('visualPageBuilder');

    $saveResponse = $this->actingAs($admin)->putJson(route('pages.builder.update', $page->uuid), [
        'title' => 'Landing Page Visual Atualizada',
        'status' => 'published',
        'template' => 'full_width',
        'builder_content' => [
            'version' => '1.0',
            'settings' => ['custom_css' => '', 'page_background' => '#ffffff'],
            'sections' => [
                [
                    'id' => 'sec_test1',
                    'name' => 'Seção Hero',
                    'settings' => [
                        'backgroundColor' => 'transparent',
                        'padding' => ['top' => '60px', 'bottom' => '60px', 'left' => '0px', 'right' => '0px'],
                        'fullWidth' => false,
                        'containerType' => 'container',
                    ],
                    'rows' => [
                        [
                            'id' => 'row_test1',
                            'columns' => [
                                [
                                    'id' => 'col_test1',
                                    'width' => 12,
                                    'blocks' => [
                                        [
                                            'id' => 'blk_test1',
                                            'type' => 'core/heading',
                                            'props' => ['text' => 'Título de Teste', 'tag' => 'h1', 'align' => 'center'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $saveResponse->assertOk();
    $saveResponse->assertJsonPath('success', true);

    $page->refresh();
    expect($page->title)->toBe('Landing Page Visual Atualizada');
    expect($page->template)->toBe('full_width');
    expect($page->use_builder)->toBeTrue();
    expect($page->builder_content['sections'])->toHaveCount(1);
});

test('page renderer service and public builder renderer support nested columns, gallery objects, multi-testimonials, and sanitized html', function () {
    $builderContent = [
        'version' => '1.0',
        'settings' => ['custom_css' => '', 'page_background' => '#ffffff'],
        'sections' => [
            [
                'id' => 'sec_complex',
                'name' => 'Seção Completa',
                'settings' => [
                    'backgroundColor' => '#0f172a',
                    'padding' => ['top' => '80px', 'bottom' => '80px', 'left' => '20px', 'right' => '20px'],
                    'fullWidth' => true,
                    'containerType' => 'fluid',
                ],
                'rows' => [
                    [
                        'id' => 'row_1',
                        'columns' => [
                            [
                                'id' => 'col_1',
                                'width' => 12,
                                'blocks' => [
                                    [
                                        'id' => 'blk_cols',
                                        'type' => 'core/columns',
                                        'props' => [
                                            'columns' => [
                                                [
                                                    'id' => 'subcol_1',
                                                    'width' => 6,
                                                    'blocks' => [
                                                        [
                                                            'id' => 'blk_btn',
                                                            'type' => 'core/button',
                                                            'props' => ['text' => 'Botão Interno', 'url' => '/contato', 'target' => '_self'],
                                                        ],
                                                    ],
                                                ],
                                                [
                                                    'id' => 'subcol_2',
                                                    'width' => 6,
                                                    'blocks' => [
                                                        [
                                                            'id' => 'blk_text',
                                                            'type' => 'core/text',
                                                            'props' => ['content' => '<p onclick="evil()">Texto Seguro</p><script>alert(1)</script>'],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_gallery',
                                        'type' => 'core/gallery',
                                        'props' => [
                                            'columns' => 3,
                                            'images' => [
                                                '/storage/media/photo1.jpg',
                                                ['src' => '/storage/media/photo2.jpg', 'alt' => 'Foto Objeto'],
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_testimonials',
                                        'type' => 'core/testimonial',
                                        'props' => [
                                            'columns' => 2,
                                            'items' => [
                                                ['quote' => 'Depoimento Um', 'author' => 'Autor 1', 'role' => 'CEO', 'rating' => 5],
                                                ['quote' => 'Depoimento Dois', 'author' => 'Autor 2', 'role' => 'CTO', 'rating' => 5],
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_video',
                                        'type' => 'core/video',
                                        'props' => ['url' => 'https://youtu.be/dQw4w9WgXcQ'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $service = app(PageRendererService::class);
    $compiledHtml = $service->compileToHtml($builderContent);

    expect($compiledHtml)
        ->toContain('Botão Interno')
        ->not->toContain('target="_blank"')
        ->toContain('Texto Seguro')
        ->not->toContain('<script>')
        ->not->toContain('onclick=')
        ->toContain('/storage/media/photo1.jpg')
        ->toContain('/storage/media/photo2.jpg')
        ->toContain('Foto Objeto')
        ->toContain('Depoimento Um')
        ->toContain('Depoimento Dois')
        ->toContain('https://www.youtube.com/embed/dQw4w9WgXcQ');

    $renderedComponent = Blade::render(
        '<x-builder.renderer :content="$content" :sliders="$sliders" theme-mode="light" />',
        [
            'content' => $builderContent,
            'sliders' => [
                [
                    'key' => 'home-hero',
                    'name' => 'Home Hero',
                    'items' => [
                        ['title' => 'Slide Teste', 'description' => 'Desc', 'image' => '/storage/slide.jpg'],
                    ],
                ],
            ],
        ]
    );

    expect($renderedComponent)
        ->toContain('Botão Interno')
        ->toContain('/storage/media/photo2.jpg')
        ->toContain('Depoimento Um')
        ->toContain('Depoimento Dois')
        ->toContain('https://www.youtube.com/embed/dQw4w9WgXcQ');
});
