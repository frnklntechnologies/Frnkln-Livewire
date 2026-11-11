<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    $user = new User([
        'id' => 1,
        'name' => 'Admin Test',
        'email' => 'admin@test.com',
        'is_active' => true,
    ]);
    $this->actingAs($user);
    Gate::before(fn () => true);
    view()->share('errors', new ViewErrorBag);
});

test('builder renderer blade component renders core blocks correctly', function () {
    $content = [
        'version' => '1.0',
        'sections' => [
            [
                'id' => 'sec_1',
                'settings' => [
                    'backgroundColor' => '#ffffff',
                    'padding' => ['top' => '80px', 'bottom' => '80px'],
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
                                        'id' => 'blk_h1',
                                        'type' => 'core/heading',
                                        'props' => [
                                            'text' => 'Construa o Futuro com Inovação',
                                            'tag' => 'h1',
                                            'align' => 'center',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_txt',
                                        'type' => 'core/text',
                                        'props' => [
                                            'content' => '<p>Plataforma modular e flexível para acelerar seus projetos.</p>',
                                            'align' => 'center',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_btn',
                                        'type' => 'core/button',
                                        'props' => [
                                            'text' => 'Fale Conosco',
                                            'url' => 'https://frnkln.com/contato',
                                            'align' => 'center',
                                            'variant' => 'primary',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_img',
                                        'type' => 'core/image',
                                        'props' => [
                                            'src' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c',
                                            'alt' => 'Equipe trabalhando',
                                            'caption' => 'Consultores em reunião executiva',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_faq',
                                        'type' => 'core/accordion',
                                        'props' => [
                                            'title' => 'Perguntas Frequentes',
                                            'items' => [
                                                ['question' => 'Como funciona?', 'answer' => 'Funciona perfeitamente integrado.'],
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_stat',
                                        'type' => 'core/stats',
                                        'props' => [
                                            'value' => '99.9',
                                            'suffix' => '%',
                                            'label' => 'SLA de Disponibilidade',
                                        ],
                                    ],
                                    [
                                        'id' => 'blk_price',
                                        'type' => 'core/pricing',
                                        'props' => [
                                            'name' => 'Plano Enterprise',
                                            'price' => 'R$ 499',
                                            'period' => 'mês',
                                            'features' => ['Suporte 24/7', 'Deploy Ilimitado'],
                                            'buttonText' => 'Contratar Agora',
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

    $html = Blade::render('<x-builder.renderer :content="$content" />', ['content' => $content]);

    expect($html)
        ->toContain('Construa o Futuro com Inovação')
        ->toContain('Plataforma modular e flexível')
        ->toContain('Fale Conosco')
        ->toContain('https://frnkln.com/contato')
        ->toContain('Equipe trabalhando')
        ->toContain('Consultores em reunião executiva')
        ->toContain('Perguntas Frequentes')
        ->toContain('Como funciona?')
        ->toContain('99.9%')
        ->toContain('SLA de Disponibilidade')
        ->toContain('Plano Enterprise')
        ->toContain('R$ 499')
        ->toContain('Suporte 24/7')
        ->toContain('Contratar Agora');
});

test('public theme page blade view integrates visual builder content when use_builder is true', function () {
    $page = [
        'title' => 'Página Personalizada do Builder',
        'use_builder' => true,
        'template' => 'default',
        'builder_content' => [
            'sections' => [
                [
                    'id' => 'sec_builder_custom',
                    'rows' => [
                        [
                            'columns' => [
                                [
                                    'width' => 12,
                                    'blocks' => [
                                        [
                                            'type' => 'core/heading',
                                            'props' => ['text' => 'Título Criado no Visual Builder', 'tag' => 'h2'],
                                        ],
                                        [
                                            'type' => 'core/cta',
                                            'props' => [
                                                'title' => 'Transforme seus Resultados',
                                                'buttonText' => 'Iniciar Teste Gratuito',
                                            ],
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

    $html = Blade::render('@include("website::page", [
        "page" => $page,
        "menuItems" => [],
        "footerMenuItems" => [],
        "theme" => ["site_title" => "Consora"],
    ])', ['page' => $page]);

    expect($html)
        ->toContain('Título Criado no Visual Builder')
        ->toContain('Transforme seus Resultados')
        ->toContain('Iniciar Teste Gratuito');
});

test('public theme index blade view renders builder content when homepage has builder content', function () {
    $page = [
        'title' => 'Home Page Visual Builder',
        'use_builder' => true,
        'builder_content' => [
            'sections' => [
                [
                    'id' => 'sec_home_custom',
                    'rows' => [
                        [
                            'columns' => [
                                [
                                    'width' => 12,
                                    'blocks' => [
                                        [
                                            'type' => 'core/heading',
                                            'props' => ['text' => 'Bem-vindo ao Novo Portal', 'tag' => 'h1'],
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

    $html = Blade::render('@include("website::index", [
        "page" => $page,
        "menuItems" => [],
        "footerMenuItems" => [],
        "theme" => ["site_title" => "Consora"],
        "posts" => [],
        "sliders" => [],
    ])', ['page' => $page]);

    expect($html)
        ->toContain('Bem-vindo ao Novo Portal')
        ->not->toContain('Empower your business');
});

test('dashboard page builder blade view renders editor interface correctly', function () {
    $page = [
        'id' => 'test-uuid-page',
        'numeric_id' => 123,
        'title' => 'Página Institucional',
        'slug' => 'institucional',
        'status' => 'published',
        'template' => 'default',
        'builder_content' => [
            'sections' => [],
        ],
    ];

    $html = Blade::render('@include("dashboard::pages.builder.index", [
        "page" => $page,
        "registeredBlocks" => [
            ["type" => "core/heading", "name" => "Título", "category" => "basic"],
            ["type" => "core/text", "name" => "Texto", "category" => "basic"],
        ],
    ])', ['page' => $page]);

    expect($html)
        ->toContain('Página Institucional')
        ->toContain('institucional')
        ->toContain('published')
        ->toContain(__('pages.builder.tabs.elements'))
        ->toContain(__('pages.builder.tabs.inspector'))
        ->toContain(__('pages.builder.tabs.settings'))
        ->toContain(__('pages.builder.navigator'));
});

test('builder contacts block renders the contacts plugin form posting to its real route', function () {
    $content = [
        'version' => '1.0',
        'sections' => [[
            'id' => 'sec_contact',
            'rows' => [[
                'id' => 'row_contact',
                'columns' => [[
                    'id' => 'col_contact',
                    'width' => 12,
                    'blocks' => [[
                        'id' => 'blk_contact',
                        'type' => 'plugin/contacts',
                        'props' => ['title' => 'Contact us', 'submitText' => 'Send it'],
                    ]],
                ]],
            ]],
        ]],
    ];

    $html = Blade::render('<x-builder.renderer :content="$content" />', ['content' => $content]);

    expect($html)
        ->toContain(route('contacts.public.submit'))
        ->toContain('name="subject"')
        ->toContain('Send it');
});
